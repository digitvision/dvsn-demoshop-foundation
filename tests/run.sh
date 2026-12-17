#!/bin/bash
# runs the test suite of the plugin in throwaway containers, never in a shop of its own: the plugin rebuilds the shop it
# is installed in.
#
# usage: tests/run.sh [unit|phpstan|integration|e2e|all|shop]   (default all; shop only builds the shop and leaves it running)
#   unit, phpstan   php:8.4-cli with the shopware folder around the plugin mounted read-only (vendor with phpunit,
#                   phpstan and the shopware rules)
#   integration     a shop from the demo image demoshop-env:6.7 with this folder mounted read-only into custom/plugins,
#                   the plugin installed, tests/E2E/seed.php run like a fixture, then phpunit inside the shop
#   e2e             the same shop, then node --test with playwright and chrome for testing from this machine
# the shop container is named foundation-test and removed at the end unless KEEP=1.
set -eu
PLUGIN=$(cd "$(dirname "$0")/.." && pwd)
SHOPWARE=$(cd "$PLUGIN/../../.." && pwd)
MODE=${1:-all}
NAME=foundation-test
PORT=${PORT:-8980}
URL=http://$NAME.localhost:$PORT
IMAGE=${IMAGE:-demoshop-env:6.7}
INSIDE=/var/www/html/custom/plugins/DvsnDemoshopFoundation

php_container() {
    docker run --rm --cpus 1 --memory 1500m --memory-swap 1500m --pids-limit 64 \
        -v "$SHOPWARE:/app:ro" -w /app/custom/plugins/DvsnDemoshopFoundation php:8.4-cli "$@"
}

unit() {
    php_container php -d memory_limit=1G /app/vendor/bin/phpunit -c phpunit.xml.dist
}

phpstan() {
    php_container php -d memory_limit=1200M /app/vendor/bin/phpstan analyse -c phpstan.neon --no-progress
}

# a command in the shop with the secret of the shop: a console run outside of bin/console does not load .env.local,
# and the cart needs the secret for its tokens
in_shop() {
    docker exec "$NAME" sh -c 'export APP_SECRET="$(grep "^APP_SECRET=" /var/www/html/.env.local | cut -d= -f2- | tr -d "\"")"; '"$1"
}

shop_start() {
    docker rm -f -v "$NAME" >/dev/null 2>&1 || true
    docker run -d --name "$NAME" -p 127.0.0.1:$PORT:8000 --memory 3g --memory-swap 3g --cpus 3 --pids-limit 1024 \
        -e APP_URL="$URL" -v "$PLUGIN:$INSIDE:ro" "$IMAGE" >/dev/null
    until docker logs "$NAME" 2>&1 | grep -q "supervisord started"; do
        [ "$(docker inspect -f '{{.State.Running}}' "$NAME")" = true ] || { docker logs "$NAME" | tail -30; exit 1; }
        sleep 2
    done
    # one flow is off before the installation, the installation leaves it off (InstallTest); the security plugin of
    # shopware is active in the live demo shops, so the locks of its pages and routes are tested against it
    docker exec "$NAME" mariadb -uroot -proot shopware -e "UPDATE flow SET active = 0 ORDER BY name LIMIT 1"
    docker exec "$NAME" sh -c 'cd /var/www/html \
        && php bin/console plugin:refresh -q \
        && php bin/console plugin:install --activate DvsnDemoshopFoundation \
        && php bin/console plugin:install --activate SwagPlatformSecurity \
        && php bin/console cache:clear -q'
    in_shop "php -derror_reporting=E_ALL $INSIDE/tests/E2E/seed.php"
    # the plugin writes https into the domains it adds; the shop in the container answers on http
    docker exec "$NAME" mariadb -uroot -proot shopware -e "UPDATE sales_channel_domain SET url = REPLACE(url, 'https://', 'http://')"
    docker exec "$NAME" sh -c 'cd /var/www/html && php bin/console cache:clear -q'
    echo "shop: $URL"
}

shop_stop() {
    [ "${KEEP:-0}" = 1 ] || docker rm -f -v "$NAME" >/dev/null 2>&1 || true
}

integration() {
    docker exec "$NAME" sh -c 'cd /var/www/html && composer require --dev -n -q --no-scripts --no-plugins phpunit/phpunit:12.5.37 >/dev/null 2>&1'
    in_shop "cd $INSIDE && SHOP_URL=http://localhost:8000 SHOP_HOST=$NAME.localhost:$PORT php -d display_errors=stderr -d memory_limit=2G /var/www/html/vendor/bin/phpunit -c phpunit.integration.xml.dist"
}

e2e() {
    [ -d "$PLUGIN/tests/E2E/node_modules" ] || (cd "$PLUGIN/tests/E2E" && npm ci --silent)
    (cd "$PLUGIN/tests/E2E" && SHOP_URL="$URL" node --test --test-concurrency=1 ./*.test.mjs)
}

case "$MODE" in
    unit) unit ;;
    phpstan) phpstan ;;
    integration) trap shop_stop EXIT; shop_start; integration ;;
    e2e) trap shop_stop EXIT; shop_start; e2e ;;
    all) unit; phpstan; trap shop_stop EXIT; shop_start; integration; e2e ;;
    shop) shop_start ;;
    *) echo "unknown mode $MODE"; exit 2 ;;
esac
