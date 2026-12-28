#!/usr/bin/env bash
#
# Roda no servidor, chamado por .github/workflows/deploy.yml. Carrega a imagem nova, roda as
# migrations, testa a versão nova ao lado da atual e só então troca os containers. Se o site não
# responder depois da troca, volta à imagem anterior.
# O que o servidor precisa ter antes está em docs/deploy.md.

set -euo pipefail

TARGET_DIR="${DEPLOY_TARGET_DIR:-}"
RELEASE_ID="${RELEASE_ID:-}"
SEED="${SEED:-false}"
KEEP_IMAGES=3

fail() {
  echo "ERRO: $*" >&2
  exit 1
}

# O script apaga pastas e imagens: só aceita nomes simples, dentro de /opt.
[[ "$TARGET_DIR" =~ ^/opt/[a-z0-9][a-z0-9-]*$ ]] || fail "Pasta de deploy inválida: '$TARGET_DIR'."
[[ "$RELEASE_ID" =~ ^[0-9]+-[0-9]+-[a-f0-9]{40}$ ]] || fail "Identificador de versão inválido: '$RELEASE_ID'."

SITE="$(basename "$TARGET_DIR")"
INCOMING_DIR="$TARGET_DIR/.incoming/$RELEASE_ID"
NEW_TAG="${RELEASE_ID##*-}"
CANDIDATE="$SITE-candidate"

image_id() {
  docker image inspect -f '{{.Id}}' "$SITE:$1" 2> /dev/null || true
}

cleanup() {
  rm -rf "$INCOMING_DIR"
  docker rm -f "$CANDIDATE" > /dev/null 2>&1 || true
  # Uma versão que falhou não fica guardada, para não tomar o lugar de uma boa.
  [ "$(image_id "$NEW_TAG")" = "$(image_id current)" ] || docker image rm "$SITE:$NEW_TAG" > /dev/null 2>&1 || true
}
trap cleanup EXIT

cd "$TARGET_DIR"
[ -f .env ] || fail "Falta o arquivo $TARGET_DIR/.env."
[ -f "$INCOMING_DIR/image.tar.gz" ] || fail "Imagem não encontrada em $INCOMING_DIR."
[ -f "$INCOMING_DIR/compose.yml" ] || fail "compose.yml não encontrado em $INCOMING_DIR."

env_value() {
  sed -n "s/^$1=//p" .env | tail -n 1 | tr -d "\"'\r"
}

# Confere o .env inteiro e mostra todos os problemas juntos, sem os valores.
problems=()
problem() {
  problems+=("$1")
}

[ "$(env_value APP_ENV)" = production ] || problem "APP_ENV precisa ser production."
[ "$(env_value APP_DEBUG)" = false ] || problem "APP_DEBUG precisa ser false."
[ -n "$(env_value APP_KEY)" ] || problem "Falta APP_KEY."
APP_URL="$(env_value APP_URL)"
[[ "$APP_URL" =~ ^https?://[A-Za-z0-9.-]+$ ]] || problem "APP_URL precisa ser o endereço do site, com https:// e sem barra no fim."
APP_HOST="${APP_URL#*://}"
APP_PORT="$(env_value APP_PORT)"
APP_PORT="${APP_PORT:-8080}"

[ -n "$(env_value DB_DATABASE)" ] || problem "Falta DB_DATABASE."
case "$(env_value DB_USERNAME)" in
  '' | root) problem "DB_USERNAME precisa estar preenchido e não pode ser root." ;;
esac
# O MySQL só lê a senha ao criar o banco, e o Compose trata alguns símbolos de outro jeito.
[[ "$(env_value DB_PASSWORD)" =~ ^[A-Za-z0-9]{16,}$ ]] || problem "DB_PASSWORD precisa ter 16 ou mais letras e números, sem símbolos."

[ "$(env_value QUEUE_CONNECTION)" = database ] || problem "QUEUE_CONNECTION precisa ser database."

# O bucket é dividido com outros sites: sem a pasta própria, os arquivos se misturariam.
case "$(env_value MEDIA_DISK)" in
  '' | spaces) ;;
  *) problem "MEDIA_DISK precisa ser spaces; nos outros discos, as fotos não abrem no site." ;;
esac
for name in MEDIA_PREFIX DO_SPACE_KEY DO_SPACE_SECRET DO_SPACE_REGION DO_SPACE_BUCKET DO_SPACE_ENDPOINT DO_SPACE_URL; do
  [ -n "$(env_value "$name")" ] || problem "Falta $name."
done

# As contas só são criadas uma vez; depois as senhas iniciais podem sair do .env.
if [ "$SEED" = true ] && [ -z "$(image_id current)" ]; then
  for name in SUPER_ADMIN_PASSWORD ADMIN_PASSWORD; do
    [[ "$(env_value "$name")" =~ ^.{12,}$ ]] || problem "$name precisa ter 12 ou mais caracteres para criar a conta."
  done
fi

if [ "${#problems[@]}" -gt 0 ]; then
  printf '  - %s\n' "${problems[@]}" >&2
  fail "Corrija o que está acima em $TARGET_DIR/.env e rode o deploy de novo."
fi

# Sem ler a entrada padrão, para não engolir o resto do script.
compose() {
  docker compose "$@" < /dev/null
}

# Liga a versão nova ao lado da atual, sem receber visitas, e confere se ela abre a página inicial.
candidate_responds() {
  docker rm -f "$CANDIDATE" > /dev/null 2>&1 || true
  IMAGE_TAG="$NEW_TAG" compose run -d -T --name "$CANDIDATE" web > /dev/null || return 1

  for _ in $(seq 20); do
    sleep 1
    if docker exec "$CANDIDATE" curl -fs -o /dev/null --max-time 15 -H "Host: $APP_HOST" -H 'X-Forwarded-Proto: https' http://127.0.0.1/; then
      docker rm -f "$CANDIDATE" > /dev/null
      return 0
    fi
  done

  docker logs --tail 20 "$CANDIDATE" >&2
  return 1
}

# --wait espera o site responder dentro do container; o curl confere pela porta que o Caddy usa.
start_and_check() {
  compose up -d --remove-orphans && compose up -d --wait --wait-timeout 60 web &&
    curl -fsS -o /dev/null --max-time 15 --retry 4 --retry-delay 2 --retry-all-errors \
      -H "Host: $APP_HOST" -H 'X-Forwarded-Proto: https' "http://127.0.0.1:$APP_PORT/"
}

# Devolve o compose.yml e a imagem que estavam no ar.
restore_previous() {
  mv -f .compose.previous.yml compose.yml
  docker tag "$PREVIOUS" "$SITE:current"
}

PREVIOUS="$(image_id current)"
[ -f compose.yml ] || PREVIOUS=""

echo "Carregando a versão $RELEASE_ID"
docker load -q -i "$INCOMING_DIR/image.tar.gz"
docker image inspect "$SITE:$NEW_TAG" > /dev/null || fail "A imagem $SITE:$NEW_TAG não veio no pacote."

[ -z "$PREVIOUS" ] || cp compose.yml .compose.previous.yml
cp "$INCOMING_DIR/compose.yml" compose.yml

# Com a imagem nova, enquanto a atual continua no ar.
artisan() {
  IMAGE_TAG="$NEW_TAG" compose run --rm -T queue php artisan "$@"
}

if ! artisan migrate --force || { [ "$SEED" = true ] && ! artisan db:seed --force; }; then
  [ -z "$PREVIOUS" ] || restore_previous
  fail "As migrations ou os dados iniciais falharam. O site não foi trocado."
fi

if ! candidate_responds; then
  [ -z "$PREVIOUS" ] || restore_previous
  fail "A versão nova não abriu a página inicial. O site não foi trocado; as mudanças no banco ficaram."
fi

docker tag "$SITE:$NEW_TAG" "$SITE:current"

if ! start_and_check; then
  if [ -n "$PREVIOUS" ]; then
    restore_previous
    start_and_check || echo "AVISO: a versão anterior também não respondeu."
    fail "O site novo não respondeu. A versão anterior voltou; as mudanças no banco ficaram."
  fi

  fail "O site não respondeu. Veja o motivo no servidor: cd $TARGET_DIR && docker compose logs web"
fi

# Pelo Caddy, sem depender do DNS.
curl -fsS -o /dev/null --max-time 15 --resolve "$APP_HOST:80:127.0.0.1" --resolve "$APP_HOST:443:127.0.0.1" "$APP_URL/" ||
  echo "AVISO: o site está no ar no container, mas $APP_URL ainda não responde. Confira o Caddy e o domínio em docs/deploy.md."

# Guarda as últimas imagens deste site; a que está no ar tem também a etiqueta `current`.
docker image ls "$SITE" --format '{{.CreatedAt}}|{{.Tag}}' | grep -v '|current$' | sort -r | tail -n +$((KEEP_IMAGES + 1)) | cut -d'|' -f2 |
  while read -r old; do
    [ "$old" = "$NEW_TAG" ] || docker image rm "$SITE:$old" > /dev/null || true
  done

echo "Deploy concluído: $RELEASE_ID"
