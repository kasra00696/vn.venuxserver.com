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
    case "$1" in
        .htaccess|index.php|index.html|robots.txt|sitemap.xml|setup.php|config/database.php|config/core_config.php) return 0 ;;
        assets/*|controllers/*|core/*|cron/*|modules/*|views/*)
            case "/$1/" in
                *'/../'*|*'/./'*|*'//'*|*'/.env'*|*'.local.php/'*|*'/database_credentials.php/'*|*'/installed.lock/'*) return 1 ;;
            esac
            return 0 ;;
    esac
    return 1
}

manifest=$(mktemp "$state/manifest.XXXXXX")
trap 'rm -f -- "$manifest"' EXIT
git ls-files -z -- .htaccess index.php index.html robots.txt sitemap.xml setup.php \
    assets/ controllers/ core/ cron/ modules/ views/ config/database.php config/core_config.php \
    | while IFS= read -r -d '' path; do
        if ! allowed "$path" || [[ ! -f "$path" || -L "$path" ]]; then
            printf 'Unexpected release file: %s\n' "$path" >&2
            exit 1
        fi
        printf '%s\0' "$path"
    done > "$manifest"
[[ -s "$manifest" ]]

VNSERVER_CONFIG_DIR="${VNSERVER_CONFIG_DIR:-$dest/config}" "${VNSERVER_PHP_BIN:-php}" cron/migrate.php
rsync -r --from0 --files-from="$manifest" -- ./ "$dest/"

if [[ -f "$state/manifest" ]]; then
    declare -A current=()
    while IFS= read -r -d '' path; do current["$path"]=1; done < "$manifest"
    while IFS= read -r -d '' path; do
        if allowed "$path" && [[ -z "${current[$path]+present}" ]]; then
            rm -f -- "$dest/$path"
        fi
    done < "$state/manifest"
fi

mv -f -- "$manifest" "$state/manifest"
