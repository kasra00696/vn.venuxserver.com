#!/bin/bash
# Publish only the pinned upstream browser bundle and MIT notice.
set -euo pipefail
cache=$1
assets=$2
dest=$assets/pterodactyl-1.15.3-v1
[[ ! -f "$dest/bundle.51b72ac3.js" ]] || exit 0
archive=$cache/panel-1.15.3.tar.gz
verify() {
    [[ -f "$archive" ]] && [[ $(sha256sum "$archive" | cut -d ' ' -f1) == 0d15913f352ff66c050a81487c2c4cf9790a23dba12fd64cc9d3fec4ded68935 ]]
}
if ! verify; then
    curl -fsSL --retry 2 --max-time 100 https://github.com/pterodactyl/panel/releases/download/v1.15.3/panel.tar.gz -o "$archive"
    verify || exit 1
fi
umask 022
stage=$(mktemp -d "$cache/ptero.XXXXXXXX")
trap 'rm -rf -- "$stage"' EXIT
tar -xzf "$archive" -C "$stage" public/assets LICENSE.md
mv "$stage/LICENSE.md" "$stage/public/assets/LICENSE.txt"
# Hash history works inside an opaque sandbox without touching the parent router.
bundle="$stage/public/assets/bundle.51b72ac3.js"
sed -i 's/n(7023)\.zR)({basename:"\/"})/n(7023).TM)({})/;s|i.p="/assets/"|i.p="/assets/pterodactyl-1.15.3-v1/"|' "$bundle"
grep -qF 'n(7023).TM)({})' "$bundle"
grep -qF 'i.p="/assets/pterodactyl-1.15.3-v1/"' "$bundle"
# Opaque frames cannot fetch same-site fonts without CORS. Keep the font local.
font=$(base64 -w0 "$stage/public/assets/b33a81b76947ac354369.woff2")
printf 's|n.p+"b33a81b76947ac354369.woff2"|"data:font/woff2;base64,%s"|g\n' "$font" > "$stage/font.sed"
sed -i -f "$stage/font.sed" "$bundle"
chmod -R u=rwX,go=rX "$stage/public/assets"
mv "$stage/public/assets" "$dest"
