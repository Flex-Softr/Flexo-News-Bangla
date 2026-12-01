#!/usr/bin/env bash
#
# Server-side deploy, run by cPanel "Git Version Control" (.cpanel.yml) after every deploy.
#   $1 = the live site folder (where the website runs)
# It copies the code in, installs PHP packages, updates the database and clears caches.
# Never touches: .env, uploads, storage (logs/sessions), so the live site's data stays safe.
#
set -euo pipefail
SITE="${1:?usage: deploy.sh /home/USER/site-folder}"
SRC="$(cd "$(dirname "$0")/.." && pwd)"

PHP="${PHP_BIN:-/opt/cpanel/ea-php83/root/usr/bin/php}"
[ -x "$PHP" ] || PHP="$(command -v php)"
COMPOSER="${COMPOSER_BIN:-$(command -v composer || echo /opt/cpanel/composer/bin/composer)}"

echo "▶ Copying code to $SITE"
# (rsync is not installed on many cPanel servers, so tar is used; it only adds/overwrites, never deletes)
tar -C "$SRC" \
  --exclude='./.git' --exclude='./.github' --exclude='./tests' --exclude='./dist' \
  --exclude='./.env' --exclude='./storage' --exclude='./public/uploads' --exclude='./vendor' \
  --exclude='./bootstrap/cache' -cf - . | tar -C "$SITE" -xf -

mkdir -p "$SITE/storage/app/public" "$SITE/storage/framework/"{cache/data,sessions,views} "$SITE/storage/logs" "$SITE/bootstrap/cache" "$SITE/public/uploads"
cd "$SITE"

echo "▶ Installing PHP packages"
"$PHP" "$COMPOSER" install --no-dev --optimize-autoloader --no-interaction --no-progress

echo "▶ Updating database"
"$PHP" artisan migrate --force

echo "▶ Clearing caches"
"$PHP" artisan view:clear || true
"$PHP" artisan cache:clear || true
"$PHP" artisan config:clear || true
echo "✔ Deploy finished"
