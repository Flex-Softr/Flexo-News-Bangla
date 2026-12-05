#!/usr/bin/env bash
#
# Builds a ready-to-upload ZIP for cPanel hosting WITHOUT needing Composer or
# SSH on the server:   ./scripts/build-release.sh
#
# Result: dist/news-portal-<version>.zip  (contains vendor/ in production mode,
# no tests, no .git, no .env). Upload it with cPanel File Manager and extract.
#
set -euo pipefail

cd "$(dirname "$0")/.."
VERSION="${1:-$(git describe --tags --always 2>/dev/null || date +%Y%m%d-%H%M)}"
OUT="dist/news-portal-${VERSION}.zip"
WORK="$(mktemp -d)"

echo "▶ Copying project to a clean folder..."
mkdir -p dist "$WORK/app"
tar --exclude='.git' --exclude='.github' --exclude='dist' --exclude='node_modules' \
    --exclude='vendor' --exclude='tests' --exclude='.env' --exclude='.env.*' \
    --exclude='storage/logs/*' --exclude='storage/framework/testing' --exclude='storage/framework/cache/data/*' \
    --exclude='storage/framework/sessions/*' --exclude='storage/framework/views/*' \
    --exclude='database/database.sqlite' --exclude='storage/app/installed' --exclude='public/uploads/*' \
    --exclude='CLAUDE.md' --exclude='AGENTS.md' --exclude='phpunit.xml' \
    --exclude='.editorconfig' --exclude='.gitattributes' --exclude='CHANGELOG.md' \
    -cf - . | tar -xf - -C "$WORK/app"

echo "$VERSION" > "$WORK/app/VERSION"

# keep the .env template and the protective uploads rules
cp .env.example "$WORK/app/.env.example"
mkdir -p "$WORK/app/public/uploads"
cp public/uploads/.htaccess "$WORK/app/public/uploads/.htaccess"

echo "▶ Installing production dependencies (no dev packages, optimised autoloader)..."
(cd "$WORK/app" && composer audit --no-interaction >/dev/null 2>&1 || echo '⚠ composer audit found a known vulnerability: run composer audit and update before selling') 
(cd "$WORK/app" && composer install --no-dev --optimize-autoloader --no-interaction --no-progress --prefer-dist)

echo "▶ Creating empty runtime folders..."
mkdir -p "$WORK/app/storage/framework/"{cache/data,sessions,views} "$WORK/app/storage/logs" "$WORK/app/bootstrap/cache"

echo "▶ Zipping..."
# Version-control folders inside vendor/ are useless on a server and can add
# hundreds of MB (happens when Composer falls back to "source" installs).
# Always write a FRESH archive (zip would otherwise append to an old file).
ROOT="$PWD"
(cd "$WORK/app" && zip -qr "$WORK/release.zip" . -x '*.DS_Store' -x '*/.git/*' -x '*/.github/*')
mv -f "$WORK/release.zip" "$ROOT/$OUT"

rm -rf "$WORK"
echo "✔ Done: $OUT ($(du -h "$OUT" | cut -f1))"
