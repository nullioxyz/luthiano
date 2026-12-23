# Deploy

O deploy começa por um clique e o resto é automático. No GitHub: **Actions > Deploy > Run workflow**, na branch `main`. Nada é publicado por push.

O GitHub instala as dependências, gera os arquivos do site, roda os testes e envia o pacote pronto por SSH. No servidor, `scripts/deploy-laravel-remote.sh` prepara a versão nova ao lado da atual, roda as migrations e só então troca o link `current`. Se o site não responder depois da troca, a versão anterior volta sozinha (as mudanças no banco ficam). As cinco últimas versões são guardadas.

```
/var/www/html/luthiano
├── current -> releases/<versão>
├── releases/
└── shared/        .env e storage, que passam de uma versão para outra
```

O servidor não precisa de Composer, Node nem Docker. Os arquivos de configuração estão em `scripts/server`.

## 1. No GitHub

Em **Settings > Secrets and variables > Actions**, crie estes secrets no repositório:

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

Ubuntu 22.04 ou 24.04, com um usuário com `sudo`. Se já houver outro site na máquina, nada aqui mexe nele: o PHP 8.3 convive com outras versões, e pasta, banco, worker e site do Apache são próprios.

Pacotes:

```bash
sudo add-apt-repository -y ppa:ondrej/php
sudo apt update
sudo apt install -y apache2 mysql-server supervisor certbot python3-certbot-apache curl php8.3-{fpm,cli,mysql,mbstring,xml,curl,zip,bcmath,gd,intl,opcache}
sudo a2enmod proxy_fcgi setenvif rewrite headers
```

Usuário `deploy`, no grupo do servidor web (se ele já existir, só o `usermod`):

```bash
sudo adduser --disabled-password --gecos "" deploy
sudo usermod -aG www-data deploy
```

Coloque a chave pública (`luthiano_deploy.pub`) em `/home/deploy/.ssh/authorized_keys`.

Banco, em `sudo mysql`:

```sql
CREATE DATABASE luthiano CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
CREATE USER 'luthiano'@'localhost' IDENTIFIED BY 'UMA_SENHA_FORTE';
GRANT ALL PRIVILEGES ON luthiano.* TO 'luthiano'@'localhost';
```

Pastas e `.env`:

```bash
sudo install -d -o deploy -g www-data -m 2750 /var/www/html/luthiano /var/www/html/luthiano/shared
sudo install -d -o www-data -g www-data -m 2770 /var/www/html/luthiano/shared/storage
sudo install -o deploy -g www-data -m 640 .env-prod /var/www/html/luthiano/shared/.env
```

No `.env` do servidor, confira:

- `APP_ENV=production`, `APP_DEBUG=false`, `APP_KEY` preenchida e `APP_URL=https://luthianoluthieria.com.br`, sem barra no fim
- `DB_HOST=127.0.0.1` e os dados do banco criado acima
- `QUEUE_CONNECTION=database`
- `DO_SPACE_*`, `MEDIA_DISK=spaces` e `MEDIA_PREFIX`, a pasta deste site no bucket. Sem `MEDIA_PREFIX`, o deploy para antes de publicar
- `SUPER_ADMIN_PASSWORD` e `ADMIN_PASSWORD`, com pelo menos 12 caracteres, para criar as contas no primeiro deploy

Copie de `scripts/server` para o servidor, cada um para o caminho escrito na primeira linha: `sudoers`, `php.ini`, `apache.conf` e `worker.conf`. Depois:

```bash
sudo chmod 440 /etc/sudoers.d/luthiano-deploy
sudo visudo -cf /etc/sudoers.d/luthiano-deploy
sudo systemctl restart php8.3-fpm
```

## 3. Primeiro deploy

1. Rode o workflow com **Gravar contas e dados iniciais** marcado. O aviso de que o site ainda não responde é esperado.
2. Ligue o site e a fila:

```bash
sudo a2ensite luthiano
sudo apache2ctl configtest
sudo systemctl reload apache2
sudo supervisorctl update
sudo supervisorctl status
```

3. Aponte o domínio (registros A de `@` e `www`) para o IP e, quando ele responder, ligue o HTTPS:

```bash
sudo ufw allow 'Apache Full'
sudo certbot --apache --redirect -d luthianoluthieria.com.br -d www.luthianoluthieria.com.br
```

4. Agenda do Laravel, em `sudo crontab -u www-data -e`:

```
* * * * * cd /var/www/html/luthiano/current && /usr/bin/php8.3 artisan schedule:run >> /dev/null 2>&1
```

5. Entre no painel, envie uma foto e confira se ela aparece. Depois, apague as duas senhas iniciais do `.env` do servidor.

Rode o próximo deploy só depois do HTTPS: a partir do segundo, o site precisa responder em `APP_URL`, ou a versão anterior volta.

## Voltar a uma versão anterior

Como `deploy`, no servidor:

```bash
ls -t /var/www/html/luthiano/releases
ln -sfn /var/www/html/luthiano/releases/VERSAO /var/www/html/luthiano/current
sudo systemctl reload php8.3-fpm
sudo supervisorctl restart 'luthiano-worker:*'
```

## Outro cliente

Troque `luthiano` em `DEPLOY_TARGET_DIR` (`.github/workflows/deploy.yml`) e nos arquivos de `scripts/server`. O nome do worker é o da pasta, com `-worker` no fim.

## [planejado]

Backup automático do banco e das fotos.
