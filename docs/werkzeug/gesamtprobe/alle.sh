#!/bin/bash
# runs lauf.sh for every service of the compose.yml that has a fixture, PARALLEL at a time (default 2, each 3 CPUs, 3 GB)
# usage: alle.sh <foundation folder> <label> [service ...]   (PORT_BASE=9000 for a second run side by side)
# progress: <label>/lauf.log, one line per finished service; services with a result are left out
set -u
HERE=$(cd "$(dirname "$0")" && pwd)
FOUNDATION=$1
LABEL=$2
shift 2
PARALLEL=${PARALLEL:-2}
SETUP=$HOME/digitvision/Plugins/demoshop-setup
if [ $# -gt 0 ]; then
    SERVICES="$*"
else
    SERVICES=$(python3 -I -c "
import re, sys
text = open(sys.argv[1]).read()
for name, block in re.findall(r'^  (\w+):\n(.*?)(?=^  \S|\Z)', text, re.S | re.M):
    if '-fixture.php:/var/www/html/fixture.php' in block:
        print(name)
" "$SETUP/compose.yml")
fi
mkdir -p "$HERE/$LABEL"
PORT_BASE=${PORT_BASE:-8900}
LIST=$(i=0; for service in $SERVICES; do i=$((i + 1)); echo "$service $((PORT_BASE + i))"; done)
echo "$(date '+%H:%M') start: $(echo "$LIST" | wc -l | tr -d ' ') services, $PARALLEL at a time" >> "$HERE/$LABEL/lauf.log"

part() {
    echo "$LIST" | awk -v k="$1" -v n="$PARALLEL" 'NR % n == k' | while read -r service port; do
        # a service with a result is not run again, so a stopped run goes on where it stopped
        [ -f "$HERE/$LABEL/$service/summary.json" ] && continue
        "$HERE/lauf.sh" "$service" "$FOUNDATION" "$LABEL" "$port" 2>&1 | tail -1 | while read -r line; do echo "$(date '+%H:%M') $line"; done >> "$HERE/$LABEL/lauf.log"
    done
}

for k in $(seq 0 $((PARALLEL - 1))); do
    part "$k" &
done
wait
echo "$(date '+%H:%M') done" >> "$HERE/$LABEL/lauf.log"
