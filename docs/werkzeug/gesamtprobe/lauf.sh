#!/bin/bash
# runs one demo shop fixture like the nightly build, but with the foundation from a mounted folder instead of the
# package feed, and records what the run left: exit, duration, pages, table counts, routes, flows, plugin versions.
#
# usage: lauf.sh <service> <foundation folder> <label> [port]
#   <service>            service of the compose.yml in demoshop-setup, e.g. dvsnbundle
#   <foundation folder>  absolute path of the plugin folder that is mounted read-only into custom/plugins
#   <label>              name of the run, the results go to <folder of this script>/<label>/<service>/ (not in git)
# the shop starts with its real demo shop address (in-app plan and licence depend on it) and gets localhost after the
# run. the container is named foundation-fx-<first part of the label>-<service> and is removed at the end, so runs of
# two labels can go side by side.
set -u
SERVICE=$1
FOUNDATION=$2
LABEL=$3
PORT=${4:-8900}
HERE=$(cd "$(dirname "$0")" && pwd)
SETUP=$HOME/digitvision/Plugins/demoshop-setup
NAME=foundation-fx-${LABEL%%-*}-$SERVICE
OUT=$HERE/$LABEL/$SERVICE
RAW=$OUT/raw
IMAGE=${IMAGE:-demoshop-env:6.7}
rm -rf "$OUT"
mkdir -p "$RAW"

# environment, fixture, caddyfile, volumes, tmpfs and command of the service from the compose.yml; the foundation is
# taken out of EXTENSIONS, it comes from the mounted folder
eval "$(python3 -I - "$SETUP/compose.yml" "$SERVICE" <<'EOF'
import json, os, re, shlex, sys
text = open(sys.argv[1]).read()
match = re.search(r'^  ' + re.escape(sys.argv[2]) + r':\n(.*?)(?=^  \S|\Z)', text, re.S | re.M)
if not match:
    print('echo "service missing in compose.yml"; exit 2')
    sys.exit()
block = match.group(1)
env = re.search(r'environment:\n(.*?)(?=^\s{4}\S)', block, re.S | re.M).group(1)
args = []
for line in env.splitlines():
    key, _, value = line.strip().partition(':')
    if not key:
        continue
    value = value.strip().strip('"')
    if key == 'APP_URL':
        print('REAL_URL=' + shlex.quote(value))
        continue
    if key == 'EXTENSIONS':
        value = ' '.join(part for part in value.split() if part != 'dvsn/demoshop-foundation')
    args += ['-e', key + '=' + value]
fixture = re.search(r'\./([\w.-]+-fixture\.php):/var/www/html/fixture\.php', block)
caddyfile = re.search(r'\./([\w./-]+/Caddyfile):/etc/caddy/Caddyfile', block)
extra = []
for source, target in re.findall(r'^\s+- "\./([^":]+):([^"]+)"', block, re.M):
    if target.startswith(('/var/www/html/fixture.php', '/etc/caddy/Caddyfile')):
        continue
    extra += ['-v', os.path.join(os.path.dirname(sys.argv[1]), source) + ':' + target]
tmpfs = re.search(r'^    tmpfs:\n((?:\s+- .*\n)+)', block, re.M)
for line in (tmpfs.group(1).splitlines() if tmpfs else []):
    extra += ['--tmpfs', line.strip()[2:].strip().strip('"')]
command = re.search(r'^    command: (\[.*\])$', block, re.M)
print('EXTRAARGS=(' + ' '.join(shlex.quote(a) for a in extra) + ')')
print('CMDARGS=(' + ' '.join(shlex.quote(a) for a in (json.loads(command.group(1)) if command else [])) + ')')
print('ENVARGS=(' + ' '.join(shlex.quote(a) for a in args) + ')')
print('FIXTURE=' + shlex.quote(fixture.group(1) if fixture else ''))
print('CADDYFILE=' + shlex.quote(caddyfile.group(1) if caddyfile else ''))
EOF
)"
[ -f "$SETUP/$FIXTURE" ] || { echo "$SERVICE: fixture missing"; exit 2; }

# the caddyfile also listens on the local port, so the shop reaches itself under its local address
if [ -n "$CADDYFILE" ]; then
    cp "$SETUP/$CADDYFILE" "$RAW/Caddyfile"
else
    docker run --rm --cpus 1 --memory 256m --pids-limit 64 --entrypoint cat "$IMAGE" /etc/caddy/Caddyfile > "$RAW/Caddyfile"
fi
sed -i '' "1s/^:8000\$/:8000, :$PORT/" "$RAW/Caddyfile"

docker rm -f -v "$NAME" >/dev/null 2>&1 || true
START=$(date +%s)
LOCAL_URL=http://$NAME.localhost:$PORT
docker run -d --name "$NAME" -p 127.0.0.1:$PORT:8000 --memory "${MEMORY:-3g}" --memory-swap "${MEMORY:-3g}" \
    --cpus "${CPUS:-3}" --pids-limit 1024 \
    -e APP_URL="$REAL_URL" "${ENVARGS[@]}" \
    -v "$SETUP/$FIXTURE:/var/www/html/fixture.php:ro" -v "$RAW/Caddyfile:/etc/caddy/Caddyfile:ro" \
    -v "$FOUNDATION:/var/www/html/custom/plugins/DvsnDemoshopFoundation:ro" \
    ${EXTRAARGS[@]+"${EXTRAARGS[@]}"} "$IMAGE" ${CMDARGS[@]+"${CMDARGS[@]}"} >/dev/null

STATUS=running
until docker logs "$NAME" 2>&1 | grep -q "supervisord started"; do
    if [ "$(docker inspect -f '{{.State.Running}}' "$NAME" 2>/dev/null)" != true ]; then
        STATUS="aborted exit $(docker inspect -f '{{.State.ExitCode}}' "$NAME")"
        break
    fi
    if [ $(( $(date +%s) - START )) -gt "${TIMEOUT:-1800}" ]; then
        STATUS=timeout
        break
    fi
    sleep 3
done
DURATION=$(( $(date +%s) - START ))
docker logs "$NAME" > "$RAW/container.log" 2>&1

if [ "$STATUS" = running ]; then
    docker exec "$NAME" mariadb -uroot -proot shopware -e "UPDATE sales_channel_domain SET url = REPLACE(url, '$REAL_URL', '$LOCAL_URL')"
    docker exec "$NAME" sh -c 'cd /var/www/html && php bin/console cache:clear -q'
    for page in / /en /impressum /datenschutz /imprint /privacy-policy /en/imprint /en/privacy-policy /checkout/cart /en/checkout/cart; do
        file=$(echo "$page" | sed 's#^/$#start#; s#^/##; s#/#_#g')
        code=$(curl -s -o "$RAW/$file.html" -w '%{http_code}' --max-time 120 "$LOCAL_URL$page")
        echo "$page $code" >> "$RAW/pages.txt"
    done
    docker exec "$NAME" mariadb -uroot -proot -N shopware -e "SELECT CONCAT('SELECT ''', table_name, ''' AS t, COUNT(*) AS c FROM \`', table_name, '\`') FROM information_schema.tables WHERE table_schema = 'shopware' AND table_type = 'BASE TABLE' ORDER BY table_name" \
        | paste -sd '\n' - | sed '$!s/$/ UNION ALL/' > "$RAW/counts.sql"
    docker exec -i "$NAME" mariadb -uroot -proot -N shopware < "$RAW/counts.sql" > "$RAW/counts.tsv"
    docker exec "$NAME" sh -c 'cd /var/www/html && php bin/console debug:router --format=json' > "$RAW/routes.json" 2>/dev/null
    docker exec "$NAME" mariadb -uroot -proot -N shopware -e "SELECT name, version FROM plugin WHERE installed_at IS NOT NULL ORDER BY name" > "$RAW/plugins.tsv"
    docker exec "$NAME" mariadb -uroot -proot -N shopware -e "SELECT event_name, active FROM flow ORDER BY event_name, name" > "$RAW/flows.tsv"
    docker exec "$NAME" mariadb -uroot -proot -N shopware -e "SELECT l.label FROM order_line_item l WHERE l.type = 'product' ORDER BY l.label LIMIT 20" > "$RAW/line-items.tsv"
fi
# KLICKEN=1 clicks through storefront and administration of the shop (klicken.mjs), KEEP=1 leaves the shop running
if [ "$STATUS" = running ] && [ "${KLICKEN:-0}" = 1 ]; then
    node "$HERE/klicken.mjs" "$LOCAL_URL" "$OUT/klick" > "$RAW/klicken.log" 2>&1 || echo "klicken.mjs exit $?" >> "$RAW/klicken.log"
fi
if [ "${KEEP:-0}" != 1 ]; then
    docker rm -f -v "$NAME" >/dev/null 2>&1
fi
python3 -I "$HERE/auswerten.py" "$OUT" "$STATUS" "$DURATION"
echo "$SERVICE: $STATUS after $DURATION s"
