#!/bin/sh
# builds the administration of the plugin alone, with the node modules of sw67 in a throwaway container, and copies
# the result into src/Resources/public/administration; nothing is installed in sw67
set -eu
PLUGIN=$(cd "$(dirname "$0")/../.." && pwd)
S=$(mktemp -d "${TMPDIR:-/tmp}/demoshop-foundation-admin.XXXXXX")
mkdir -p "$S/var" "$S/custom/plugins"
cat > "$S/var/plugins.json" <<'JSON'
{
    "DvsnDemoshopFoundation": {
        "basePath": "custom/plugins/DvsnDemoshopFoundation/src/",
        "views": ["Resources/views"],
        "technicalName": "dvsn-demoshop-foundation",
        "isTheme": false,
        "administration": {
            "path": "Resources/app/administration/src",
            "entryFilePath": "Resources/app/administration/src/main.js",
            "webpack": null
        }
    }
}
JSON
rsync -a --delete --exclude .git --exclude node_modules --exclude docs --exclude tests "$PLUGIN/" "$S/custom/plugins/DvsnDemoshopFoundation/"
docker run --rm --memory 3g --memory-swap 3g --cpus 3 --pids-limit 1024 \
    -v sw67_project_mutagen:/sw:ro -v "$S":/proj -e PROJECT_ROOT=/proj -e VITE_MODE=production \
    -e SHOPWARE_ADMIN_BUILD_ONLY_EXTENSIONS=1 -e SHOPWARE_ADMIN_SKIP_SOURCEMAP_GENERATION=1 --entrypoint "" \
    ddev/ddev-webserver:v1.25.3-sw67-built sh -c 'cp -a /sw/html/vendor/shopware/administration/Resources/app/administration /tmp/admin && cd /tmp/admin && ./node_modules/.bin/ts-node -T build/plugins.vite.ts' 2>&1 | tail -6
rsync -a --delete "$S/custom/plugins/DvsnDemoshopFoundation/src/Resources/public/administration/" "$PLUGIN/src/Resources/public/administration/"
rm -rf "$S"
cd "$PLUGIN" && git status --short src/Resources/public
