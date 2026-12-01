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
export COMPOSER_HOME="${COMPOSER_HOME:-$HOME/.composer}"
mkdir -p "$COMPOSER_HOME"
COMPOSER=""
for c in "${COMPOSER_BIN:-}" "$(command -v composer || true)" /opt/cpanel/composer/bin/composer /usr/local/bin/composer "$HOME/composer.phar"; do
  [ -n "$c" ] && [ -f "$c" ] && COMPOSER="$c" && break
done
if [ -z "$COMPOSER" ]; then
  echo "▶ Composer not found, downloading it once to $HOME/composer.phar"
  curl -fsSL https://getcomposer.org/download/latest-stable/composer.phar -o "$HOME/composer.phar" 2>&1 \
    || "$PHP" -r "copy('https://getcomposer.org/download/latest-stable/composer.phar', getenv('HOME').'/composer.phar');" 2>&1 || true
  [ -s "$HOME/composer.phar" ] && COMPOSER="$HOME/composer.phar"
fi

# cPanel's PHP-version choice (MultiPHP Manager) lives as a block inside public/.htaccess.
# The copy below overwrites that file, so remember the block and put it back afterwards.
HT="$SITE/public/.htaccess"
PHP_BLOCK=""
if [ -f "$HT" ]; then
  PHP_BLOCK=$(sed -n '/# php -- BEGIN cPanel-generated handler/,/# php -- END cPanel-generated handler/p' "$HT")
fi

echo "▶ Copying code to $SITE"
# (rsync is not installed on many cPanel servers, so tar is used; it only adds/overwrites, never deletes)
tar -C "$SRC" \
  --exclude='./.git' --exclude='./.github' --exclude='./tests' --exclude='./dist' \
  --exclude='./.env' --exclude='./storage' --exclude='./public/uploads' --exclude='./vendor' \
  --exclude='./bootstrap/cache' -cf - . | tar -C "$SITE" -xf -

if [ -n "$PHP_BLOCK" ] && ! grep -q 'BEGIN cPanel-generated handler' "$HT"; then
  printf '\n%s\n' "$PHP_BLOCK" >> "$HT"
  echo "✔ Kept the PHP version setting in public/.htaccess"
fi

mkdir -p "$SITE/storage/app/public" "$SITE/storage/framework/"{cache/data,sessions,views} "$SITE/storage/logs" "$SITE/bootstrap/cache" "$SITE/public/uploads"
cd "$SITE"

echo "▶ Installing PHP packages"
if [ -n "$COMPOSER" ]; then
  "$PHP" "$COMPOSER" install --no-dev --optimize-autoloader --no-interaction --no-progress
else
  echo "⚠ Composer unavailable: keeping the existing vendor/ folder (fine unless composer.lock changed)"
fi

echo "▶ Updating database"
"$PHP" artisan migrate --force

echo "▶ Clearing caches"
"$PHP" artisan view:clear || true
"$PHP" artisan cache:clear || true
"$PHP" artisan config:clear || true
# route / event / compiled caches (a stale route cache makes new pages fail with "Route [..] not defined")
"$PHP" artisan route:clear || true
"$PHP" artisan event:clear || true
"$PHP" artisan clear-compiled || true
echo "▶ Fixing folder permissions (web server must be able to pass through the site folder)"
chmod 711 "$SITE" 2>/dev/null || true
chmod -R go+rX "$SITE/public" 2>/dev/null || true

echo "✔ Deploy finished"
