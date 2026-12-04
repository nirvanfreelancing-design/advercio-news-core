#!/usr/bin/env bash
# Build the production ZIP: build/advercio-news-core.zip with root folder advercio-news-core/.
# Includes production Composer dependencies (Plugin Update Checker) and excludes
# everything listed in .distignore (tests, dev tooling, dev vendor/).
set -euo pipefail

SLUG="advercio-news-core"
ROOT="$(cd "$(dirname "${BASH_SOURCE[0]}")/.." && pwd)"
BUILD="$ROOT/build"
STAGE="$BUILD/$SLUG"

cd "$ROOT"
VERSION="$(grep -m1 -E '^\s*\*\s*Version:' "$SLUG.php" | awk '{print $NF}')"
echo "Building $SLUG $VERSION"

rm -rf "$BUILD"
mkdir -p "$STAGE"

# Copy sources, honouring .distignore (patterns match any path component).
grep -v -E '^\s*(#|$)' "$ROOT/.distignore" > "$BUILD/.exclude"
tar -C "$ROOT" --exclude-from="$BUILD/.exclude" -cf - . | tar -C "$STAGE" -xf -
rm -f "$BUILD/.exclude"

# Install production dependencies only, from the committed lock file.
cp "$ROOT/composer.json" "$ROOT/composer.lock" "$STAGE/"
( cd "$STAGE" && composer install --no-dev --optimize-autoloader --classmap-authoritative --no-interaction --no-progress --quiet )
rm -f "$STAGE/composer.json" "$STAGE/composer.lock"

# Strip development files shipped inside the library.
PUC="$STAGE/vendor/yahnis-elsts/plugin-update-checker"
rm -rf "$PUC/examples" "$PUC/.github" "$PUC/phpcs.xml" 2>/dev/null || true

# Sanity checks.
test -f "$STAGE/$SLUG.php" || { echo "Main plugin file missing" >&2; exit 1; }
test -f "$STAGE/vendor/autoload.php" || { echo "vendor/autoload.php missing" >&2; exit 1; }
for forbidden in tests phpunit.xml.dist phpcs.xml.dist .github vendor/phpunit vendor/squizlabs vendor/brain; do
	if [ -e "$STAGE/$forbidden" ]; then
		echo "Development file leaked into package: $forbidden" >&2
		exit 1
	fi
done

( cd "$BUILD" && zip -qr "$SLUG.zip" "$SLUG" )
echo "Created $BUILD/$SLUG.zip"
unzip -l "$BUILD/$SLUG.zip" | tail -1
