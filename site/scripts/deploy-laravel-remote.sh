#!/usr/bin/env bash

set -euo pipefail

EXPECTED_TARGET="/var/www/html/solztt"
TARGET_DIR="${DEPLOY_TARGET_DIR:-}"
RELEASE_ID="${RELEASE_ID:-}"
ARTIFACT_PATH="${ARTIFACT_PATH:-}"
PHP_BIN="${PHP_BIN:-/usr/bin/php}"

fail() {
  echo "ERROR: $*" >&2
  exit 1
}

validate_exact_target() {
  [ -n "$TARGET_DIR" ] || fail "DEPLOY_TARGET_DIR is required."
  [ "$TARGET_DIR" = "$EXPECTED_TARGET" ] || fail "Refusing deploy outside $EXPECTED_TARGET."
}

validate_child_path() {
  local path="$1"

  case "$path" in
    "$TARGET_DIR"/*) ;;
    *)
      fail "Path '$path' is outside the allowed deploy directory."
      ;;
  esac
}

validate_exact_target
[ -n "$RELEASE_ID" ] || fail "RELEASE_ID is required."
[ -n "$ARTIFACT_PATH" ] || fail "ARTIFACT_PATH is required."
[ -x "$PHP_BIN" ] || fail "PHP binary not executable at $PHP_BIN."

validate_child_path "$ARTIFACT_PATH"

INCOMING_DIR="$TARGET_DIR/.incoming/$RELEASE_ID"
RELEASES_DIR="$TARGET_DIR/releases"
RELEASE_DIR="$RELEASES_DIR/$RELEASE_ID"
CURRENT_LINK="$TARGET_DIR/current"
SHARED_DIR="$TARGET_DIR/shared"
SHARED_ENV="$SHARED_DIR/.env"
SHARED_STORAGE="$SHARED_DIR/storage"

validate_child_path "$INCOMING_DIR"
validate_child_path "$RELEASES_DIR"
validate_child_path "$RELEASE_DIR"
validate_child_path "$CURRENT_LINK"
validate_child_path "$SHARED_DIR"
validate_child_path "$SHARED_ENV"
validate_child_path "$SHARED_STORAGE"

[ -f "$ARTIFACT_PATH" ] || fail "Artifact not found at $ARTIFACT_PATH."
[ -d "$TARGET_DIR" ] || fail "Target directory does not exist: $TARGET_DIR."
[ -f "$SHARED_ENV" ] || fail "Shared .env file is missing at $SHARED_ENV."

mkdir -p "$RELEASES_DIR"
mkdir -p "$SHARED_STORAGE/app/public"
mkdir -p "$SHARED_STORAGE/framework/cache"
mkdir -p "$SHARED_STORAGE/framework/sessions"
mkdir -p "$SHARED_STORAGE/framework/views"
mkdir -p "$SHARED_STORAGE/logs"
mkdir -p "$INCOMING_DIR"

if [ -e "$RELEASE_DIR" ]; then
  rm -rf "$RELEASE_DIR"
fi

mkdir -p "$RELEASE_DIR"
tar -xzf "$ARTIFACT_PATH" -C "$RELEASE_DIR"

[ -f "$RELEASE_DIR/artisan" ] || fail "Missing artisan in extracted artifact."
[ -f "$RELEASE_DIR/public/build/manifest.json" ] || fail "Missing Vite manifest in extracted artifact."
[ -f "$RELEASE_DIR/vendor/autoload.php" ] || fail "Missing vendor/autoload.php in extracted artifact."

rm -rf "$RELEASE_DIR/storage"
ln -sfn "$SHARED_STORAGE" "$RELEASE_DIR/storage"
ln -sfn "$SHARED_ENV" "$RELEASE_DIR/.env"
ln -sfn "$RELEASE_DIR/storage/app/public" "$RELEASE_DIR/public/storage"

mkdir -p "$RELEASE_DIR/bootstrap/cache"
chmod -R ug+rwx "$RELEASE_DIR/bootstrap/cache"

# The shared storage can already contain runtime files created by the webserver
# user (for example session/view cache files owned by www-data). Touch only the
# directories we rely on for deploy-time writes and ignore chmod failures on
# pre-existing runtime files.
chmod ug+rwx "$RELEASE_DIR/storage" || true
find "$RELEASE_DIR/storage/app" -type d -exec chmod ug+rwx {} \; 2>/dev/null || true
find "$RELEASE_DIR/storage/framework" -type d -exec chmod ug+rwx {} \; 2>/dev/null || true
find "$RELEASE_DIR/storage/logs" -type d -exec chmod ug+rwx {} \; 2>/dev/null || true

cd "$RELEASE_DIR"

"$PHP_BIN" artisan optimize:clear
"$PHP_BIN" artisan migrate --force
"$PHP_BIN" artisan config:cache
"$PHP_BIN" artisan route:cache
"$PHP_BIN" artisan view:cache
"$PHP_BIN" artisan event:cache || true
"$PHP_BIN" artisan queue:restart || true

ln -sfn "$RELEASE_DIR" "$CURRENT_LINK"
sudo systemctl reload php8.2-fpm

echo "Deploy completed successfully to $TARGET_DIR using release $RELEASE_ID."