#!/usr/bin/env bash
#
# Roda no servidor, chamado por .github/workflows/deploy.yml. Prepara a versão nova em
# releases/, e só então troca o link `current`. Se o site não responder, volta à anterior.
# O que o servidor precisa ter antes está em docs/deploy.md.

set -euo pipefail
umask 002

TARGET_DIR="${DEPLOY_TARGET_DIR:-}"
RELEASE_ID="${RELEASE_ID:-}"
PHP_VERSION="${PHP_VERSION:-8.3}"
SEED="${SEED:-false}"
KEEP_RELEASES=5

fail() {
  echo "ERRO: $*" >&2
  exit 1
}

# O script apaga pastas: só aceita nomes simples, dentro de /var/www/html.
[[ "$TARGET_DIR" =~ ^/var/www/html/[a-z0-9-]+$ ]] || fail "Pasta de deploy inválida: '$TARGET_DIR'."
[[ "$RELEASE_ID" =~ ^[0-9]+-[0-9]+-[a-f0-9]{40}$ ]] || fail "Identificador de versão inválido: '$RELEASE_ID'."
[[ "$PHP_VERSION" =~ ^[0-9]+\.[0-9]+$ ]] || fail "Versão do PHP inválida: '$PHP_VERSION'."

SITE="$(basename "$TARGET_DIR")"
PHP_BIN="/usr/bin/php$PHP_VERSION"
INCOMING_DIR="$TARGET_DIR/.incoming/$RELEASE_ID"
RELEASES_DIR="$TARGET_DIR/releases"
RELEASE_DIR="$RELEASES_DIR/$RELEASE_ID"
CURRENT_LINK="$TARGET_DIR/current"
SHARED_ENV="$TARGET_DIR/shared/.env"
SHARED_STORAGE="$TARGET_DIR/shared/storage"

[ -x "$PHP_BIN" ] || fail "PHP não encontrado em $PHP_BIN."
[ -f "$INCOMING_DIR/release.tar.gz" ] || fail "Pacote não encontrado em $INCOMING_DIR."
[ -f "$SHARED_ENV" ] || fail "Falta o arquivo $SHARED_ENV."
[ -d "$SHARED_STORAGE" ] || fail "Falta a pasta $SHARED_STORAGE."

env_value() {
  sed -n "s/^$1=//p" "$SHARED_ENV" | tail -n 1 | tr -d "\"'\r"
}

[ "$(env_value APP_ENV)" = production ] || fail "APP_ENV precisa ser production em $SHARED_ENV."
[ "$(env_value APP_DEBUG)" = false ] || fail "APP_DEBUG precisa ser false em $SHARED_ENV."
[ -n "$(env_value APP_KEY)" ] || fail "Falta APP_KEY em $SHARED_ENV."
APP_URL="$(env_value APP_URL)"
[[ "$APP_URL" =~ ^https?://[A-Za-z0-9.-]+$ ]] || fail "APP_URL precisa ser o endereço do site, sem barra no fim."

# O bucket é dividido com outros sites: sem a pasta própria, os arquivos se misturariam.
case "$(env_value MEDIA_DISK)" in
  '' | spaces | s3) [ -n "$(env_value MEDIA_PREFIX)" ] || fail "Falta MEDIA_PREFIX, a pasta deste site no Spaces, em $SHARED_ENV." ;;
esac

# Como www-data, para o site, a fila e o deploy gravarem com o mesmo dono.
artisan() {
  (cd "$1" && sudo -n -u www-data "$PHP_BIN" artisan "${@:2}")
}

activate() {
  ln -sfn "$1" "$TARGET_DIR/.current-new" &&
    mv -Tf "$TARGET_DIR/.current-new" "$CURRENT_LINK" &&
    sudo -n systemctl reload "php$PHP_VERSION-fpm"
}

restart_worker() {
  sudo -n supervisorctl restart "$SITE-worker:*" || echo "AVISO: o worker $SITE-worker não foi reiniciado."
}

# Pelo próprio servidor, sem depender do DNS.
site_responds() {
  local host="${APP_URL#*://}"

  curl -fsS -o /dev/null --max-time 15 --retry 4 --retry-delay 2 --retry-all-errors \
    --resolve "$host:80:127.0.0.1" --resolve "$host:443:127.0.0.1" "$APP_URL/"
}

PREVIOUS="$(readlink -f "$CURRENT_LINK" 2>/dev/null || true)"
[ -d "$PREVIOUS" ] || PREVIOUS=""

# Ao terminar, descarta a versão nova se não foi ela que ficou no ar.
cleanup() {
  rm -rf "$INCOMING_DIR"
  [ "$(readlink -f "$CURRENT_LINK" 2>/dev/null)" = "$RELEASE_DIR" ] || rm -rf "$RELEASE_DIR"
}
trap cleanup EXIT

echo "Preparando a versão $RELEASE_ID"
mkdir -p "$RELEASE_DIR"
tar -xzf "$INCOMING_DIR/release.tar.gz" -C "$RELEASE_DIR"

for file in artisan public/build/manifest.json vendor/autoload.php; do
  [ -f "$RELEASE_DIR/$file" ] || fail "Falta $file no pacote."
done

ln -sfn "$SHARED_STORAGE" "$RELEASE_DIR/storage"
ln -sfn "$SHARED_ENV" "$RELEASE_DIR/.env"
ln -sfn "$SHARED_STORAGE/app/public" "$RELEASE_DIR/public/storage"
mkdir -p "$RELEASE_DIR/bootstrap/cache"
chgrp -R www-data "$RELEASE_DIR"
chmod -R g+rX "$RELEASE_DIR"
chmod g+w "$RELEASE_DIR/bootstrap/cache"

sudo -n -u www-data mkdir -p "$SHARED_STORAGE"/app/public "$SHARED_STORAGE"/framework/{cache/data,sessions,views} "$SHARED_STORAGE"/logs

artisan "$RELEASE_DIR" config:cache
artisan "$RELEASE_DIR" route:cache
artisan "$RELEASE_DIR" event:cache
artisan "$RELEASE_DIR" view:cache
artisan "$RELEASE_DIR" migrate --force
[ "$SEED" != true ] || artisan "$RELEASE_DIR" db:seed --force

if ! activate "$RELEASE_DIR" || ! site_responds; then
  if [ -n "$PREVIOUS" ]; then
    activate "$PREVIOUS" || echo "AVISO: recarregue o php$PHP_VERSION-fpm no servidor."
    restart_worker
    fail "O site não respondeu em $APP_URL. A versão anterior voltou ao ar; as mudanças no banco ficaram."
  fi

  echo "AVISO: $APP_URL ainda não responde. No primeiro deploy é o esperado: siga com o Apache e o HTTPS em docs/deploy.md."
fi

restart_worker

# Guarda as últimas versões e nunca apaga a que está no ar.
find "$RELEASES_DIR" -mindepth 1 -maxdepth 1 -type d -printf '%T@ %p\n' | sort -rn | tail -n +$((KEEP_RELEASES + 1)) | cut -d' ' -f2- |
  while read -r old; do
    [ "$old" = "$RELEASE_DIR" ] || rm -rf "$old"
  done

echo "Deploy concluído: $RELEASE_ID"
