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
| Ícone da aba do navegador | `public/favicon.ico` (16, 32 e 48px), `public/icon-192.png` e `public/apple-touch-icon.png` (180px) |
| Aparência dos blocos | `theme.css` |
| Cabeçalho e rodapé | `Layout.jsx` e `Components/` |
| Estrutura das páginas | `Pages/Site/` |

Para um cliente parecido, os três primeiros bastam. Para um visual novo, reescreva o resto da pasta: nada fora dela precisa mudar.

O tema precisa manter `theme.js` (com `brand.adminLogo`, usado no painel), `theme.css` e as páginas `Home`, `Catalog`, `Product`, `ProductNotFound`, `NotFound`, `About`, `Services`, `Videos` e `VideoPlayer` em `Pages/Site`. O teste `ThemeTest` confere os arquivos.

### 3. Ajuste a configuração

- `.env`: `APP_NAME`, `APP_URL`, `SITE_CATALOG_PATH` (o `/acervo` do endereço), `DB_DATABASE`, `MEDIA_PREFIX` (pasta do cliente no Spaces), contas de acesso e, se houver, Google Analytics e Facebook **do novo cliente**.
- `config/site.php`: como o painel chama o que é vendido (`item`, hoje "peça"), título do catálogo, páginas extras (`pages`: endereço, nome no menu e descrição), tamanho máximo dos vídeos e tipos de conteúdo do menu "Conteúdo do site".
- `docker-compose.yml`: o serviço se chama `luthiano`. Se trocar, troque também `APP_SERVICE`.

### 4. Troque os dados iniciais

`migrate --seed` grava no banco o que está em `database/data/catalog.php`: categorias, peças, fotos, contato, condições e apresentação. **Hoje são os dados da Luthiano.** Antes de rodar, escolha:

- O cliente mandou uma lista: troque o conteúdo desse arquivo e as fotos de `public/images/catalogo` (`1100/<slug>.jpg` e, para a segunda foto, `detalhes/<slug>.jpg`).
- O cliente vai cadastrar pelo painel: tire o `CatalogSeeder` de `database/seeders/DatabaseSeeder.php`.

Rodar de novo só inclui o que falta. O que foi alterado ou excluído pelo painel fica como está.

`CATALOG_DEMO=true` mostra esse mesmo arquivo no site sem passar pelo banco. Deixe `false` no uso normal.

### 5. Preencha pelo painel

WhatsApp, endereço, horário, parcelas, garantia, título da abertura e descrição para buscadores ficam em Configurações. Peças, categorias e textos de apresentação têm menus próprios. Os vídeos também: uma página sem conteúdo não aparece no menu do site.

### O que as páginas do tema recebem

| Página | Dados |
| --- | --- |
| Todas | `site` (configurações), `navigation` (categorias) e `pages` (links das páginas com conteúdo) |
| `Home` | peças da abertura, recentes, acervo e `sections` (conteúdos agrupados pela chave de `config/site.php`) |
| `Catalog` | `category` aberta, `order`, `ids` da lista inteira, `totals` e as primeiras `products`; o hook `useInfiniteList` busca as outras |
| `Product` | `product` com fotos, ficha técnica e condições, e sugestões |
| `About` | `sections` com `about` e `luthier` |
| `Services` | `services` |
| `Videos` e `VideoPlayer` | `ids` de todos, do mais novo para o mais antigo, e os primeiros `videos`, com `file` e `cover`; o hook `useBatches` busca os outros |

Use `Components/Site/WhatsappLink` nos botões de contato, para o clique ser contado, e `Components/Site/CookieConsent` no layout. A medição de acessos funciona sozinha.

## Testes

```bash
./vendor/bin/sail artisan test
./vendor/bin/sail npm run test:js
```

Os testes usam só o banco `testing`.

## Em produção

- No primeiro deploy, `php artisan migrate --seed --force` cria as contas e os dados iniciais. As senhas `SUPER_ADMIN_PASSWORD` e `ADMIN_PASSWORD` precisam estar no `.env`. Com `queue:work` ligado, os tamanhos das fotos são gerados em seguida.
- `php artisan queue:work` sempre ligado: processa as fotos e os envios ao Facebook.
- Vídeos: `upload_max_filesize` e `post_max_size` do PHP e o limite do servidor web (`client_max_body_size` no nginx) precisam passar de `video_max_mb` (80 MB) em `config/site.php`.
- `php artisan schedule:run` a cada minuto: apaga acessos antigos (`ANALYTICS_RETENTION_DAYS`) e registros vencidos.
- `docker-compose-prod.yml`, `scripts/` e `docs/migracao-digitalocean.md` vieram do projeto anterior e ainda precisam ser revistos antes do primeiro deploy.
