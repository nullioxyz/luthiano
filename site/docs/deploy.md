# Deploy

O deploy começa por um clique e o resto é automático. No GitHub: **Actions > Deploy > Run workflow**, na branch `main`. Nada é publicado por push.

O GitHub testa o site, monta a imagem e a envia por SSH. No servidor, `scripts/deploy-laravel-remote.sh` roda as migrations, testa a versão nova ao lado da atual e só então troca os containers. Se o site não responder depois da troca, a versão anterior volta sozinha (as mudanças no banco ficam).

```
visitante -> Caddy (no servidor, HTTPS) -> 127.0.0.1:8080 -> container web (Nginx e PHP)
                                                             containers queue, scheduler e mysql
```

No servidor, a pasta `/opt/luthiano` tem só o `.env` e o `compose.yml`, que o deploy atualiza. O banco e o `storage` ficam em volumes do Docker (`luthiano_mysql` e `luthiano_storage`) e passam de uma versão para outra. **Nunca rode `docker compose down -v`: apaga o banco.**

Os arquivos de produção estão em `docker/production`. O resto da pasta `docker` é do ambiente local.

## 1. No GitHub

Em **Settings > Environments > production**, crie estes secrets em **Environment secrets**:

| Secret | Valor |
|---|---|
| `SSH_HOST` | IP do servidor |
| `SSH_USER` | `deploy` |
| `SSH_PORT` | opcional; sem ele, usa 22 |
| `SSH_PRIVATE_KEY` | chave privada criada só para o deploy |
| `SSH_KNOWN_HOSTS` | resultado de `ssh-keyscan -p 22 IP_DO_SERVIDOR` |

Para criar a chave, no seu computador (sem senha, porque o GitHub a usa sozinho):

```bash
ssh-keygen -t ed25519 -f ~/.ssh/luthiano_deploy -N "" -C "github-deploy-luthiano"
```

O botão **Run workflow** só aparece depois que o `deploy.yml` estiver na `main`.

## 2. No servidor (uma vez)

Instale o [Docker Engine com o plugin Compose](https://docs.docker.com/engine/install/ubuntu/) e o [Caddy](https://caddyserver.com/docs/install#debian-ubuntu-raspbian), se ainda não estiverem lá. O servidor precisa ser x86 (amd64). Com 1 GB de memória, crie também um swap de 2 GB.

Usuário `deploy`:

```bash
sudo adduser --disabled-password --gecos "" deploy
sudo usermod -aG docker deploy
```

Quem está no grupo `docker` tem, na prática, poder de administrador. Use a chave só para o deploy. Coloque a parte pública (`luthiano_deploy.pub`) em `/home/deploy/.ssh/authorized_keys`.

Pasta e `.env`:

```bash
sudo install -d -o deploy -g deploy -m 750 /opt/luthiano
sudo install -o deploy -g deploy -m 600 .env-prod /opt/luthiano/.env
```

No `.env` do servidor, confira:

- `APP_ENV=production`, `APP_DEBUG=false`, `APP_KEY` preenchida e `APP_URL=https://luthianoluthieria.com.br`, sem barra no fim
- `DB_DATABASE`, `DB_USERNAME` (não pode ser `root`) e `DB_PASSWORD`, só com letras e números, 16 ou mais (`openssl rand -hex 24`). O MySQL cria o banco com esses dados na primeira vez; trocar depois no `.env` não troca no banco
- `QUEUE_CONNECTION=database`
- `DO_SPACE_*`, `MEDIA_DISK=spaces` (não `s3` nem `public`) e `MEDIA_PREFIX`, a pasta deste site no bucket. Sem `MEDIA_PREFIX`, o deploy para antes de publicar
- `SUPER_ADMIN_PASSWORD` e `ADMIN_PASSWORD`, com pelo menos 12 caracteres, para criar as contas no primeiro deploy
- `APP_PORT`, só se a porta 8080 já estiver em uso no servidor

O deploy confere esses itens antes de mexer no site e lista de uma vez tudo o que falta.

`DB_HOST`, `DB_PORT`, `LOG_CHANNEL` e `TRUSTED_PROXIES` são definidos pelo `compose.yml`; o que estiver no `.env` não conta.

Caddy, com o arquivo `docker/production/Caddyfile`:

```bash
sudo mkdir -p /etc/caddy/sites
sudo install -m 644 Caddyfile /etc/caddy/sites/luthiano.caddy
echo 'import /etc/caddy/sites/*.caddy' | sudo tee -a /etc/caddy/Caddyfile
sudo caddy validate --config /etc/caddy/Caddyfile
sudo systemctl reload caddy
sudo ufw allow 80,443/tcp
```

## 3. Primeiro deploy

1. Rode o workflow com **Gravar contas e dados iniciais** marcado.
2. Aponte o domínio (registros A de `@` e `www`) para o IP. O Caddy cria o certificado HTTPS sozinho quando o domínio responder; até lá, o deploy termina com um aviso.
3. Entre no painel, envie uma foto e confira se ela aparece.
4. Apague as duas senhas iniciais do `.env` do servidor e aplique a mudança, como abaixo.

## No dia a dia

Como `deploy`, em `/opt/luthiano`:

```bash
docker compose ps
docker compose logs --tail 100 web queue scheduler
docker compose exec -u www-data web php artisan about
docker compose exec queue supervisorctl -c /etc/supervisor/queue.conf status
```

O Supervisor roda dentro dos containers; não é preciso instalá-lo no servidor. A fila está em `docker/production/supervisor/queue.conf`: para ter mais processos, aumente `numprocs` e faça um deploy.

Depois de mudar o `.env`, recrie os containers do site:

```bash
docker compose up -d --force-recreate web queue scheduler
```

Depois de publicar uma versão que muda os tamanhos das fotos (`HasPhotos::PHOTO_SIZES`), gere os que faltam:

```bash
docker compose exec -u www-data web php artisan media-library:regenerate --only-missing --force
```

A fila faz o trabalho; enquanto isso, o site usa o próximo tamanho maior.

## Voltar a uma versão anterior

As três últimas imagens ficam no servidor, com o código do commit como etiqueta:

```bash
docker image ls luthiano
docker tag luthiano:CODIGO_DO_COMMIT luthiano:current
docker compose up -d
```

## Outro cliente

Troque `luthiano` em `DEPLOY_TARGET_DIR` (`.github/workflows/deploy.yml`) e o domínio no `Caddyfile`. Dois sites no mesmo servidor precisam de `APP_PORT` diferentes, no `.env` e no `Caddyfile` de cada um.

## [planejado]

Backup automático do banco e das fotos.
