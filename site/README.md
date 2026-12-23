# Catálogo online

Site de catálogo com painel de administração. O cliente cadastra as peças e recebe os contatos pelo WhatsApp. Não é loja: não tem carrinho nem pagamento.

Laravel 10, Inertia, React, Tailwind (só no painel), MySQL 8. A Luthiano é o primeiro cliente e o tema dela serve de modelo para os próximos. As regras do código estão em `CLAUDE.md`.

## Rodar no computador

```bash
cp .env.example .env
docker run --rm -v "$PWD":/app -w /app composer install --ignore-platform-reqs
./vendor/bin/sail up -d
./vendor/bin/sail artisan key:generate
./vendor/bin/sail artisan migrate --seed
./vendor/bin/sail npm ci
./vendor/bin/sail npm run dev
```

O site abre em `http://localhost` e o painel em `/gestao/login`. As contas saem de `SUPER_ADMIN_*` e `ADMIN_*` no `.env`; em ambiente local, senha vazia vira `password`.

## Criar o site de outro cliente

Cada cliente tem a própria cópia do projeto, com banco e `.env` próprios.

### 1. Copie o tema

```bash
cp -R resources/themes/luthiano resources/themes/novo-cliente
```

No `.env`, use `SITE_THEME=novo-cliente`. Depois de trocar o tema, rode `npm run build` ou reinicie o `npm run dev`. Em produção, a variável precisa existir também na máquina que gera o build.

### 2. Adapte o tema

| O que mudar | Onde |
| --- | --- |
| Nome, logos, fotos fixas, textos, botões e mensagens do WhatsApp | `theme.js` |
| Cores e fontes | `tokens.css` (as seis cores de base ficam no topo e os outros tons são calculados a partir delas) |
| Imagens e arquivos de fonte | `images/` e `fonts/` |
| Aparência dos blocos | `theme.css` |
| Cabeçalho e rodapé | `Layout.jsx` e `Components/` |
| Estrutura das páginas | `Pages/Site/` |

Para um cliente parecido, os três primeiros bastam. Para um visual novo, reescreva o resto da pasta: nada fora dela precisa mudar.

O tema precisa manter `theme.js` (com `brand.adminLogo`, usado no painel), `theme.css` e as páginas `Home`, `Catalog`, `Product` e `ProductNotFound` em `Pages/Site`. O teste `ThemeTest` confere os arquivos.

### 3. Ajuste a configuração

- `.env`: `APP_NAME`, `APP_URL`, `SITE_CATALOG_PATH` (o `/acervo` do endereço), `DB_DATABASE`, `MEDIA_PREFIX` (pasta do cliente no Spaces), contas de acesso e, se houver, Google Analytics e Facebook **do novo cliente**.
- `config/site.php`: como o painel chama o que é vendido (`item`, hoje "peça"), título do catálogo e tipos de conteúdo do menu "Conteúdo do site".
- `database/seeders`: categorias iniciais.
- `docker-compose.yml`: o serviço se chama `luthiano`. Se trocar, troque também `APP_SERVICE`.

### 4. Remova o conteúdo de demonstração

`CATALOG_DEMO=true` mostra, sem passar pelo banco, as peças fixas da Luthiano. Em outro cliente, mantenha `CATALOG_DEMO=false` e apague `app/Services/DemoCatalogService.php`, `config/catalog.php`, `database/data/catalog.php`, `public/images/catalogo`, a escolha do serviço em `AppServiceProvider` e os testes que usam a demonstração.

### 5. Cadastre o catálogo de uma vez (opcional)

Se o cliente mandar uma lista pronta, em vez de apagar os arquivos do passo 4, troque o conteúdo de `database/data/catalog.php` e as fotos de `public/images/catalogo` (`1100/<slug>.jpg` e, para a segunda foto, `detalhes/<slug>.jpg`) e rode:

```bash
./vendor/bin/sail artisan db:seed --class=CatalogSeeder
```

Ele cadastra categorias, peças, fotos e configurações. Rodar de novo só inclui o que falta: o que foi alterado ou excluído pelo painel fica como está. Depois, os arquivos do passo 4 podem ser apagados junto com o seeder e o teste dele.

### 6. Preencha pelo painel

WhatsApp, endereço, horário, parcelas, garantia, título da abertura e descrição para buscadores ficam em Configurações. Peças, categorias e textos de apresentação têm menus próprios.

### O que as páginas do tema recebem

| Página | Dados |
| --- | --- |
| Todas | `site` (configurações) e `categories` |
| `Home` | peças da abertura, recentes, acervo e `sections` (conteúdos agrupados pela chave de `config/site.php`) |
| `Catalog` | peças da categoria aberta |
| `Product` | `product` com fotos, ficha técnica e condições, e sugestões |

Use `Components/Site/WhatsappLink` nos botões de contato, para o clique ser contado, e `Components/Site/CookieConsent` no layout. A medição de acessos funciona sozinha.

## Testes

```bash
./vendor/bin/sail artisan test
./vendor/bin/sail npm run test:js
```

Os testes usam só o banco `testing`.

## Em produção

- `php artisan queue:work` sempre ligado: processa as fotos e os envios ao Facebook.
- `php artisan schedule:run` a cada minuto: apaga acessos antigos (`ANALYTICS_RETENTION_DAYS`) e registros vencidos.
- `docker-compose-prod.yml`, `scripts/` e `docs/migracao-digitalocean.md` vieram do projeto anterior e ainda precisam ser revistos antes do primeiro deploy.
