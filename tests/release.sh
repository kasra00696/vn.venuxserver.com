#!/bin/bash
# Exercise cPanel publication against a disposable directory and a stub migration.
set -euo pipefail
cd "$(dirname "$0")/.."
root=$(mktemp -d)
trap 'rm -rf -- "$root"' EXIT
export VNSERVER_DEPLOY_STATE="$root/state"
mkdir -p "$root/site/config" "$root/site/views/landing" "$root/bin"
printf 'private marker' > "$root/site/config/database_credentials.php"
printf 'previous release' > "$root/site/index.php"
printf 'retired page' > "$root/site/index.html"
printf 'retired checkout template' > "$root/site/views/landing/checkout.php"
dest=$(realpath -e -- "$root/site")
state="$VNSERVER_DEPLOY_STATE/$(printf '%s' "$dest" | sha256sum | cut -d ' ' -f 1)"
mkdir -p "$state"
printf '%s\0' index.php index.html views/landing/checkout.php > "$state/manifest"
export VNSERVER_PHP_BIN="$root/bin/php-test"
printf '#!/bin/bash\nexit 0\n' > "$VNSERVER_PHP_BIN"
chmod +x "$VNSERVER_PHP_BIN"
# Force the post-copy verification to fail.
printf '#!/bin/bash\nexit 1\n' > "$root/bin/cmp"
chmod +x "$root/bin/cmp"
if PATH="$root/bin:$PATH" bash deploy/release.sh "$root/site" 2>"$root/error"; then exit 1; fi
grep -q 'Restoring managed files' "$root/error" || { cat "$root/error"; exit 1; }
[[ $(cat "$root/site/index.php") == 'previous release' && ! -f "$root/site/core/Database.php" ]]
[[ $(cat "$root/site/index.html") == 'retired page' ]]
[[ -f "$root/site/views/landing/checkout.php" ]]
bash deploy/release.sh "$root/site"
cmp index.php "$root/site/index.php"
[[ $(cat "$root/site/config/database_credentials.php") == 'private marker' ]]
[[ ! -e "$root/site/tests" && -f "$root/site/assets/venux-controls.css" ]]
[[ ! -e "$root/site/index.html" && -f "$root/site/routes/public.php" ]]
[[ ! -e "$root/site/views/landing/checkout.php" && -f "$root/site/views/client/checkout.php" ]]
[[ -f "$root/site/views/landing/minecraft.php" && ! -e "$root/site/views/configure/minecraft.php" ]]
[[ -f "$root/site/database/schema.sql" && -f "$root/site/catalog/plans.json" ]]
echo 'PASS publication, rollback and config isolation'
