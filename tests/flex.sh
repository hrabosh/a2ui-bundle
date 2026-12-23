#!/bin/sh
# Install both recipes in a disposable consumer with a real Flex plugin.
set -eu
root="$(cd "$(dirname "$0")/.." && pwd)"
work="$(mktemp -d)"
port="${FLEX_TEST_PORT:-19735}"
php -S "127.0.0.1:$port" -t "$root/recipes" > "$work/server.log" 2>&1 &
pid=$!
trap 'kill "$pid" 2>/dev/null || true; rm -rf "$work"' EXIT
sleep 1
kill -0 "$pid"
# Only this temporary consumer connects to the local HTTP fixture.

cd "$work"
mkdir core ux
cp "$root/composer.json" core/composer.json
# A package stub keeps this check independent of the sibling repository.
cat > ux/composer.json <<'JSON'
{"name":"hrabosh/a2ui-ux","type":"symfony-bundle","extra":{"branch-alias":{"dev-main":"0.1.x-dev"}}}
JSON
cat > composer.json <<JSON
{
    "name": "example/flex-check",
    "require": {"symfony/flex": "^2.12", "hrabosh/a2ui-bundle": "dev-main", "hrabosh/a2ui-ux": "dev-main"},
    "repositories": [
        {"type":"path","url":"core","options":{"versions":{"hrabosh/a2ui-bundle":"dev-main"}}},
        {"type":"path","url":"ux","options":{"versions":{"hrabosh/a2ui-ux":"dev-main"}}}
    ],
    "config": {"secure-http":false,"allow-plugins":{"symfony/flex":true}},
    "extra": {"symfony":{"endpoint":["http://127.0.0.1:$port/index.json"]}}
}
JSON
composer update --no-interaction --no-progress --no-audit
grep -Fq 'HraboshA2uiBundle::class' config/bundles.php
grep -Fq 'HraboshA2uiUxBundle::class' config/bundles.php
grep -q 'max_components: 128' config/packages/hrabosh_a2ui.yaml
grep -q 'data_url: /api/a2ui/data' config/packages/hrabosh_a2ui_ux.yaml
echo "Both Symfony Flex recipes installed."
