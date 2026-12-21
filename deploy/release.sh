#!/bin/bash
set -euo pipefail
umask 077

cd -- "$(dirname -- "${BASH_SOURCE[0]}")/.."
dest=$(realpath -e -- "${1:?Deployment directory required}")
[[ -d "$dest" && "$dest" != / ]]
state="${VNSERVER_DEPLOY_STATE:-$HOME/.venuxserver-deploy}/$(printf '%s' "$dest" | sha256sum | cut -d ' ' -f 1)"
mkdir -p -- "$state"
exec 9>"$state/lock"
flock -w 30 9

allowed() {
    # Keep retired paths allowed here so earlier manifests can be cleaned up.
    case "$1" in
        .htaccess|index.php|index.html|robots.txt|sitemap.xml|setup.php|config/database.php|config/core_config.php) return 0 ;;
        assets/*|catalog/*|controllers/*|core/*|cron/*|database/*|modules/*|routes/*|views/*)
            case "/$1/" in
                *'/../'*|*'/./'*|*'//'*|*'/.env'*|*'.local.php/'*|*'/database_credentials.php/'*|*'/installed.lock/'*) return 1 ;;
            esac
            return 0 ;;
    esac
    return 1
}

manifest=$(mktemp "$state/manifest.XXXXXX")
trap 'rm -f -- "$manifest"' EXIT
git ls-files -z -- .htaccess index.php setup.php \
    assets/ catalog/ controllers/ core/ cron/ database/ modules/ routes/ views/ config/database.php config/core_config.php \
    | while IFS= read -r -d '' path; do
        if ! allowed "$path" || [[ ! -f "$path" || -L "$path" ]]; then
            printf 'Unexpected release file: %s\n' "$path" >&2
            exit 1
        fi
        printf '%s\0' "$path"
    done > "$manifest"
[[ -s "$manifest" ]]

php_bin=${VNSERVER_PHP_BIN:-php}
command -v rsync >/dev/null
command -v "$php_bin" >/dev/null
[[ "$dest" != "$PWD" ]]
snapshot=$(mktemp -d "$state/backup.XXXXXX")
mkdir "$snapshot/files"
declare -A current=()
while IFS= read -r -d '' path; do
    current["$path"]=1
    if [[ "$path" == *.php ]]; then "$php_bin" -l "$path" >/dev/null; fi
done < "$manifest"

# Save only managed files. Never mirror the site's uploads or private configuration.
previous="$state/manifest"
if [[ ! -f "$previous" ]]; then previous=/dev/null; fi
cat "$manifest" "$previous" | sort -zu > "$snapshot/paths"
: > "$snapshot/existing"
while IFS= read -r -d '' path; do
    allowed "$path" || exit 1
    [[ $(realpath -m -- "$dest/$path") == "$dest/$path" ]] || exit 1
    if [[ -f "$dest/$path" ]]; then printf '%s\0' "$path" >> "$snapshot/existing"; fi
done < "$snapshot/paths"
rsync -rtp --from0 --files-from="$snapshot/existing" -- "$dest/" "$snapshot/files/"

rollback() {
    local rc=$?
    trap - EXIT
    if (( rc != 0 )); then
        printf 'Release failed. Restoring managed files from %s\n' "$snapshot" >&2
        while IFS= read -r -d '' path; do
            if [[ ! -f "$snapshot/files/$path" ]]; then rm -f -- "$dest/$path"; fi
        done < "$snapshot/paths"
        rsync -rtp --ignore-times --from0 --files-from="$snapshot/existing" -- "$snapshot/files/" "$dest/"
    fi
    rm -f -- "$manifest"
    exit "$rc"
}

# Migrations are additive. Keep the previous application usable on a failed publish.
if [[ -f modules/pterodactyl/PterodactylModule.php ]]; then
    bash deploy/pterodactyl-ui.sh "$state" "$dest/assets"
fi
if [[ -f modules/virtualizor/VirtualizorModule.php ]]; then
    "$php_bin" deploy/virtualizor-ui.php "$state" "$dest/assets"
fi
VNSERVER_CONFIG_DIR="${VNSERVER_CONFIG_DIR:-$dest/config}" "$php_bin" cron/migrate.php
trap rollback EXIT
(umask 022 && rsync -r --delay-updates --from0 --files-from="$manifest" -- ./ "$dest/")
while IFS= read -r -d '' path; do
    if [[ -z "${current[$path]+present}" ]]; then rm -f -- "$dest/$path"; fi
done < "$previous"
while IFS= read -r -d '' path; do
    cmp -s -- "$path" "$dest/$path" || exit 1
done < "$manifest"
mv -f -- "$manifest" "$state/manifest"
trap - EXIT
# Only prune snapshots created under this deployment's private state directory.
find "$state" -mindepth 1 -maxdepth 1 -type d -name 'backup.??????' -mtime +7 -exec rm -rf -- {} +
