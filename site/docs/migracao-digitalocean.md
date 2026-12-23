# Migração para novo Droplet DigitalOcean

Stack detectada no projeto: Laravel 10 (PHP ^8.2), MySQL 8, Node 20 + Vite/React, Apache com PHP-FPM (via socket, igual ao `docker/apache.conf`). Produção não usa Redis nem worker de fila em daemon — o `docs/meta-tracking.md` confirma que o scheduler via cron drena a fila `database` com `--stop-when-empty`. Todos os comandos abaixo assumem Ubuntu 22.04 (mesma base do Sail) e usuário com `sudo`.

**Deploy real deste projeto: pipeline no GitHub Actions.** O build (composer + npm) roda no runner do GitHub, não no droplet. O workflow (`.github/workflows/deploy.yml`) envia um tarball pronto (com `vendor/` e `public/build/` já gerados) via SSH/SCP e o `scripts/deploy-laravel-remote.sh` extrai em `releases/<sha>/` e troca o symlink `current` — padrão Capistrano-style. O droplet **não precisa de Composer nem Node** para rodar em produção; só precisa deles instalados se você quiser rodar build manualmente por algum motivo (debug). `TARGET_DIR` fixo usado pelo pipeline: `/var/www/html/solztt`.

## 0. Antes de começar

No droplet **antigo**, gere um dump atualizado do banco (não use o `backup.sql` do repositório — é um dump de desenvolvimento):

```bash
mysqldump -u ROOT_OU_USUARIO -p NOME_DO_BANCO > dump_producao.sql
```

Copie para a máquina local ou direto para o novo droplet. Da sua máquina local para o droplet novo (usuário `deploy`):

```bash
scp dump_producao.sql deploy@IP_NOVO_DROPLET:/home/deploy/
```

Dump grande, comprima antes de enviar:

```bash
gzip dump_producao.sql
scp dump_producao.sql.gz deploy@IP_NOVO_DROPLET:/home/deploy/
# no droplet: gunzip dump_producao.sql.gz
```

Também tenha em mãos o `.env-prod` atual (credenciais de banco, DO Spaces/S3, mail, reCAPTCHA, hCaptcha, Pixel/CAPI, Pusher) e, se houver uploads fora do disco S3/Spaces, copie `storage/app/public`.

## 1. Acesso inicial e segurança básica

### Na sua máquina local

Se ainda não tem uma chave SSH:

```bash
ssh-keygen -t ed25519 -C "seuemail@exemplo.com"
```

Se o droplet já foi criado com sua chave (tela de criação na DigitalOcean), pule para o `ssh root@IP_NOVO_DROPLET` abaixo. Se não, copie a chave para o droplet (pede a senha de root uma única vez):

```bash
ssh-copy-id root@IP_NOVO_DROPLET
```

Teste antes de continuar:

```bash
ssh root@IP_NOVO_DROPLET
```

### No droplet

```bash
adduser deploy
usermod -aG sudo deploy
rsync --archive --chown=deploy:deploy ~/.ssh /home/deploy

ufw allow OpenSSH
ufw enable
```

Isso copia a chave que já autoriza `root` para o usuário `deploy`, então da sua máquina local você consegue logar direto:

```bash
ssh deploy@IP_NOVO_DROPLET
```

Continue como `deploy` (`su - deploy`) para o restante.

Opcional, depois de confirmar que o login como `deploy` funciona — travar acesso SSH direto por senha e como root:

```bash
sudo nano /etc/ssh/sshd_config
# PasswordAuthentication no
# PermitRootLogin no
sudo systemctl restart ssh
```

Para não digitar senha em todo `sudo` (útil pra rodar os comandos deste guia em sequência):

```bash
echo "deploy ALL=(ALL) NOPASSWD:ALL" | sudo tee /etc/sudoers.d/deploy
sudo chmod 440 /etc/sudoers.d/deploy
```

Isso libera sudo irrestrito sem senha pro `deploy` — ok pra terminar a migração, mas depois de tudo no ar vale trocar por uma lista restrita de comandos (apt, systemctl, certbot) ou remover o arquivo e voltar a pedir senha.

## 2. Atualizar o sistema

```bash
sudo apt update && sudo apt upgrade -y
sudo apt install -y software-properties-common ca-certificates apt-transport-https lsb-release gnupg curl unzip zip git
```

## 3. PHP 8.2 + extensões necessárias

O projeto usa `spatie/laravel-medialibrary` (GD/Imagick), `flysystem-aws-s3-v3` (curl), Sanctum, Guzzle etc. Repositório do PHP:

```bash
sudo add-apt-repository ppa:ondrej/php -y
sudo apt update

sudo apt install -y php8.2 php8.2-fpm php8.2-cli php8.2-common \
  php8.2-mysql php8.2-mbstring php8.2-xml php8.2-curl php8.2-zip \
  php8.2-bcmath php8.2-gd php8.2-imagick php8.2-intl php8.2-soap \
  php8.2-readline php8.2-opcache

php -v
sudo systemctl enable --now php8.2-fpm
```

## 4. Apache + PHP-FPM

```bash
sudo apt install -y apache2
sudo a2enmod proxy_fcgi setenvif rewrite headers expires ssl
sudo a2enconf php8.2-fpm
sudo systemctl enable --now apache2
```

## 5. MySQL 8

```bash
sudo apt install -y mysql-server
sudo mysql_secure_installation
```

Criar banco e usuário da aplicação:

```bash
sudo mysql
```
```sql
CREATE DATABASE nome_do_banco CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
CREATE USER 'app_user'@'localhost' IDENTIFIED BY 'senha_forte_aqui';
GRANT ALL PRIVILEGES ON nome_do_banco.* TO 'app_user'@'localhost';
FLUSH PRIVILEGES;
EXIT;
```

## 6. Composer (opcional)

O pipeline builda fora do servidor, então isso não é obrigatório em produção — só instale se quiser rodar `composer` manualmente pra debug:

```bash
curl -sS https://getcomposer.org/installer -o composer-setup.php
sudo php composer-setup.php --install-dir=/usr/local/bin --filename=composer
rm composer-setup.php
composer --version
```

## 7. Node 20 + npm (opcional)

Mesma lógica do passo 6 — o `npm run build` roda no runner do GitHub Actions, não no droplet:

```bash
curl -fsSL https://deb.nodesource.com/setup_20.x | sudo -E bash -
sudo apt install -y nodejs
node -v && npm -v
```

## 8. Certbot (SSL)

```bash
sudo apt install -y certbot python3-certbot-apache
```

## 9. Chave SSH pro GitHub Actions

O droplet **não precisa clonar o repositório** — o pipeline envia o build pronto via SCP. O que o droplet precisa é aceitar a chave SSH que o GitHub Actions usa pra conectar (secret `SSH_PRIVATE_KEY`, gerada à parte, ver seção do pipeline). Cadastre a chave **pública** correspondente no `authorized_keys` do usuário `deploy`:

```bash
# na sua máquina, ou onde a chave do CI foi gerada:
cat gh_deploy_key.pub
```

```bash
# no droplet, como deploy:
echo "CONTEUDO_DA_CHAVE_PUBLICA" >> ~/.ssh/authorized_keys
```

## 10. Preparar `TARGET_DIR` e `.env` compartilhado

O `scripts/deploy-laravel-remote.sh` espera essa estrutura já existir **antes** do primeiro deploy do pipeline:

```bash
sudo mkdir -p /var/www/html/solztt/shared
sudo cp /home/deploy/.env-prod /var/www/html/solztt/shared/.env
sudo chown -R deploy:www-data /var/www/html/solztt
```

Confirme neste `.env` (o de `shared/.env`, que é o que a aplicação realmente usa em produção):
- `APP_ENV=production`, `APP_DEBUG=false`
- `APP_URL` com o domínio final
- `DB_HOST=127.0.0.1`, `DB_DATABASE`, `DB_USERNAME`, `DB_PASSWORD` conforme o passo 5
- Credenciais de DO Spaces/S3, mail, reCAPTCHA/hCaptcha, Pixel/CAPI mantidas do ambiente antigo
- `CACHE_DRIVER=file`, `QUEUE_CONNECTION=database` (é assim que a produção já roda, sem Redis/worker)

O script cria `releases/`, `shared/storage/...` e o symlink `current` sozinho a cada execução — não precisa criar essas pastas na mão.

## 11. Primeiro deploy

Com o passo 9 e 10 prontos, dispare o workflow (`git push` na `main` ou **Actions → Deploy Application → Run workflow**). Ele instala dependências PHP/Node no runner, builda os assets, envia o tarball e roda `deploy-laravel-remote.sh` no droplet, que cria `releases/<sha>/` e o symlink `current`.

## 12. Banco de dados

Se estiver migrando dados existentes, importe o dump feito no passo 0 **antes** do primeiro deploy (o pipeline roda `migrate --force`, mas não popula dados):

```bash
mysql -u app_user -p nome_do_banco < /home/deploy/dump_producao.sql
```

Se for um banco novo, não precisa fazer nada aqui — o `deploy-laravel-remote.sh` já roda `php artisan migrate --force` a cada deploy.

## 13. Permissões

Depois do primeiro deploy, confirme que o Apache/PHP-FPM (`www-data`) consegue ler os releases:

```bash
sudo chown -R deploy:www-data /var/www/html/solztt
sudo chmod -R g+rX /var/www/html/solztt/releases /var/www/html/solztt/current
```

## 14. VirtualHost do Apache

**Importante:** o `DocumentRoot` tem que apontar pro `current/public` (o symlink que o pipeline mantém), **não** pra um `public/` fixo — senão o Apache nunca vê os deploys novos (foi a causa do erro "Vite manifest not found"). O `current` só existe depois do passo 11 (primeiro deploy).

```bash
sudo nano /etc/apache2/sites-available/solzttsite.conf
```

```apache
<VirtualHost *:80>
    ServerName seudominio.com
    ServerAlias www.seudominio.com
    DocumentRoot /var/www/html/solztt/current/public

    <Directory /var/www/html/solztt/current/public>
        Options Indexes FollowSymLinks
        AllowOverride All
        Require all granted
    </Directory>

    <FilesMatch \.php$>
        SetHandler "proxy:unix:/run/php/php8.2-fpm.sock|fcgi://localhost"
    </FilesMatch>

    ErrorLog ${APACHE_LOG_DIR}/solzttsite-error.log
    CustomLog ${APACHE_LOG_DIR}/solzttsite-access.log combined
</VirtualHost>
```

O primeiro deploy do pipeline precisa rodar (via `git push` na `main` ou `workflow_dispatch`) **antes** de habilitar esse vhost, senão `current` ainda não existe como symlink.

```bash
sudo a2ensite solzttsite.conf
sudo a2dissite 000-default.conf
sudo apache2ctl configtest
sudo systemctl reload apache2
```

## 15. Otimizações Laravel

O `deploy-laravel-remote.sh` já roda `optimize:clear`, `config:cache`, `route:cache`, `view:cache` e `migrate --force` a cada deploy — nada a fazer aqui manualmente. `storage:link` também é feito pelo script (`ln -sfn` do `public/storage` pra `storage/app/public`).

## 16. Worker da fila (Supervisor) + cron do scheduler

**Mudança em relação ao que o `docs/meta-tracking.md` descrevia originalmente** (fila drenada só via cron/`schedule:run`): agora usamos um worker persistente via Supervisor. O `app/Console/Kernel.php` já teve o `queue:work` agendado removido, e o `scripts/deploy-laravel-remote.sh` já chama `artisan queue:restart` a cada deploy — ele foi escrito esperando um worker persistente rodando.

Instalar o Supervisor e o worker (config versionada em `scripts/solztt-worker.supervisor.conf`):

```bash
sudo apt install -y supervisor
sudo cp /var/www/html/solztt/current/scripts/solztt-worker.supervisor.conf /etc/supervisor/conf.d/solztt-worker.conf
sudo systemctl enable --now supervisor
sudo supervisorctl reread
sudo supervisorctl update
sudo supervisorctl status solztt-worker:*
```

O worker roda como `www-data`, lê o código pelo symlink `current` e usa `--max-time=3600` (reinicia sozinho a cada hora, além de reiniciar quando `artisan queue:restart` roda no deploy). Log fica em `shared/storage/logs/worker.log`.

O cron continua necessário só pro `schedule:run` (purga de `meta_conversion_deliveries` às 03:30 e `queue:prune-failed` às 03:45 — não mais pra drenar fila):

```bash
crontab -e
```

```
* * * * * cd /var/www/html/solztt/current && /usr/bin/php artisan schedule:run >> /dev/null 2>&1
```

## 17. Firewall

```bash
sudo ufw allow 'Apache Full'
sudo ufw status
```

## 18. SSL

Aponte o DNS do domínio para o IP do novo droplet antes deste passo, depois:

```bash
sudo certbot --apache -d seudominio.com -d www.seudominio.com
```

## 19. Corte final e checklist

- [ ] `/var/www/html/solztt/shared/.env` revisado (chaves, banco, storage, mail, tracking)
- [ ] Dump do banco importado antes do primeiro deploy (passo 12)
- [ ] Pipeline do GitHub Actions rodou verde e criou `/var/www/html/solztt/current` (símlink)
- [ ] `current/public/build/manifest.json` existe
- [ ] Site responde em `http://IP_NOVO_DROPLET` antes de trocar o DNS
- [ ] DNS apontado para o novo droplet (TTL baixo com antecedência)
- [ ] Certificado SSL emitido e HTTPS funcionando
- [ ] Cron do `schedule:run` ativo (`crontab -l`)
- [ ] Teste de envio do formulário de contato (Pixel/CAPI, mail)
- [ ] Droplet antigo mantido em standby por alguns dias antes de ser desligado

## 20. Problemas comuns

### "Not Found" do Apache em rotas que existem no Laravel

Página de erro simples ("The requested URL was not found on this server. Apache/2.4... Server at IP Port 80"), não a tela do Laravel. Causa: o vhost que está respondendo à requisição não tem `AllowOverride All`, então o `.htaccess` do Laravel (que reescreve tudo pra `index.php`) é ignorado — mesmo com `mod_rewrite` ativado.

Diagnóstico: `sudo apache2ctl -S` mostra qual vhost está respondendo em `*:80`. Se for `000-default.conf` e não `solzttsite.conf`, o projeto está sendo servido pelo vhost errado.

Fix: garantir que o vhost correto (`solzttsite.conf`, `DocumentRoot /var/www/html/solztt/current/public`) tenha `AllowOverride All` no bloco `<Directory>`, que ele esteja habilitado (`a2ensite`) e que o `000-default` esteja desabilitado (`a2dissite`), depois `sudo systemctl reload apache2`. Evite editar o `000-default.conf` diretamente pra "resolver rápido" — isso mistura a config do site com a de fábrica do Apache e complica quando o Certbot/SSL for configurado por domínio.

### "Vite manifest not found" mesmo com o pipeline rodando verde

O `DocumentRoot` está apontando pra um `public/` fixo (ex: `/var/www/html/solztt/public`) em vez de `/var/www/html/solztt/current/public`. O pipeline builda os assets fora do servidor e só escreve dentro de `releases/<sha>/public/build/`, nunca num `public/` solto — se o vhost não usa o symlink `current`, ele nunca enxerga o build novo. Ver passo 14. `TARGET_DIR` fixo deste projeto: `/var/www/html/solztt` (definido em `env.DEPLOY_TARGET_DIR` no `.github/workflows/deploy.yml` e validado também em `scripts/deploy-laravel-remote.sh`).
