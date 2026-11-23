#!/usr/bin/env bash
#
# Update an EXISTING installation on a server where you have SSH / cPanel Terminal.
# Run it from the project folder on the server:   bash scripts/deploy-ssh.sh
#
# What it does (each step explained in docs/03-updating-and-migrations.md):
#   1. maintenance mode ON  -> visitors see a friendly "updating" page
#   2. git pull             -> new code
#   3. composer install     -> new/updated PHP packages (production only)
#   4. migrate --force      -> database changes (NEVER deletes data by itself)
#   5. optimize             -> caches config/routes/views for speed
#   6. portal:flush         -> throws away old cached HTML
#   7. maintenance mode OFF
#
set -euo pipefail
cd "$(dirname "$0")/.."

PHP="${PHP_BIN:-php}"            # on cPanel it may be e.g. /opt/cpanel/ea-php83/root/usr/bin/php
COMPOSER="${COMPOSER_BIN:-composer}"

trap '$PHP artisan up || true' EXIT   # never leave the site in maintenance mode if something fails

$PHP artisan down --retry=60 || true

git pull --ff-only
$COMPOSER install --no-dev --optimize-autoloader --no-interaction
$PHP artisan migrate --force
$PHP artisan optimize
$PHP artisan portal:flush
$PHP artisan portal:doctor || true

echo "✔ Deploy finished."
