#!/bin/bash
set -euo pipefail
cd "$(dirname "$0")/.."
php_bin=${1:-php}
port=${2:?Disposable MariaDB port required}
project=$PWD
root=$(mktemp -d)
trap 'rm -rf -- "$root"' EXIT

# Test a clean installation independently of the providers in this checkout.
git ls-files -z -- core controllers routes database views catalog assets tests config/database.php config/core_config.php |
    tar -cf - --null -T - | tar -xf - -C "$root"
cd "$root"
"$php_bin" tests/custom-build.php
"$php_bin" tests/billing.php "$port" empty
mkdir -p modules/sample
cp tests/fixtures/SampleModule.php modules/sample/
echo '{"slug":"sample-cloud","label":"Sample cloud","default":true}' > modules/sample/module.json
echo 'Sample retry fields' > modules/sample/review_fields.php
"$php_bin" tests/custom-build.php
"$php_bin" tests/billing.php "$port" replacement

# Exercise each installed module alongside the replacement, without its peers.
for manifest in "$project"/modules/*/module.json; do
    [[ -f "$manifest" ]] || continue
    provider=$(basename "$(dirname "$manifest")")
    case_dir=$(mktemp -d "$root/case.XXXXXX")
    cp -R core controllers routes database views catalog assets tests config modules "$case_dir/"
    (cd "$project" && git ls-files -z -- "modules/$provider" | tar -cf - --null -T -) |
        tar -xf - -C "$case_dir"
    "$php_bin" "$case_dir/tests/billing.php" "$port"
done
