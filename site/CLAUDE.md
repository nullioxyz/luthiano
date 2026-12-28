# Luthiano: catálogo online

Catálogo de instrumentos da Luthiano, luthieria de Campo Grande/MS. O proprietário mantém o acervo pelo admin e recebe os contatos pelo WhatsApp. Substitui um PDF que era refeito a cada compra ou venda.

**Não é loja.** Sem carrinho, checkout ou pagamento online: o cliente experimenta o instrumento na oficina. "Quero comprar agora" e "Agendar para testar" abrem o WhatsApp com mensagem que cita a peça.

**É também o modelo para outros clientes.** Tudo o que é da marca fica no tema (`resources/themes/<tema>`), no painel, no `.env` ou em `config/site.php`. O `README.md` tem o passo a passo de um cliente novo; mantenha-o em dia. Não escreva nome, texto ou cor de cliente em `app/` nem em `resources/js`.

## Estado atual (leia antes de mexer)

O código nasceu de uma cópia do site da Solztt (estúdio de tatuagem). Idiomas, portfólio, desenhos, temas, redes sociais e formulário de contato já foram removidos, com tabelas e telas. O site é só em português e o contato é só pelo WhatsApp.

- O admin funciona para peças, categorias, vídeos, conteúdo do site e configurações.
- As páginas públicas (home, acervo, peça, sobre, serviços, vídeos) já usam o visual de `../template`, no tema escuro.
- O site público lê o banco (`CatalogService`), ou seja, o que está no painel. `CATALOG_DEMO=true` troca isso pelo conteúdo fixo de `database/data/catalog.php`, sem gravar nada.
- `artisan migrate --seed` prepara um banco novo, inclusive o de produção: contas de acesso (`UserSeeder`, com dados de `config/accounts.php`) e dados iniciais (`CatalogSeeder`: 34 peças com fotos, categorias, configurações e textos de Sobre, Luthier e Serviços). Peças e textos da oficina vêm do PDF; os serviços ainda precisam ser confirmados com o dono. Rodar de novo só inclui o que falta; nada do que foi editado ou excluído muda. Fora do ambiente local, a senha dessas contas precisa vir do `.env`.
- O admin está todo em português. Textos do Laravel (login, validação, e-mails) ficam em `resources/lang/pt` e `resources/lang/pt.json`; regra de validação nova precisa da mensagem em `validation.php`.

Itens marcados **[planejado]** ainda não existem no código. Atualize este arquivo quando passarem a existir.

## Stack

- PHP 8.3, Laravel 13 (correções até março de 2028), MySQL 8. O projeto mantém a estrutura antiga, com `app/Http/Kernel.php` e `app/Exceptions/Handler.php`
- Inertia (`inertia-laravel` 2, `@inertiajs/react` 1), React 18 em JSX, Vite 5, Tailwind 3
- spatie/laravel-medialibrary 11, spatie/laravel-sluggable 3, Ziggy 2
- PHPUnit 12, Pint

## Comandos

O serviço da aplicação no `docker-compose.yml` se chama `luthiano`, não `laravel.test`. O Sail precisa de `APP_SERVICE=luthiano` no `.env`; sem isso, responde "service laravel.test is not running".

```bash
./vendor/bin/sail up -d
./vendor/bin/sail artisan migrate
./vendor/bin/sail npm run dev      # ou: npm run build
./vendor/bin/sail artisan test     # usa o banco `testing`
./vendor/bin/sail npm run test:js
./vendor/bin/sail pint --dirty
```

## Estrutura

- `routes/web.php`: público (`/`, `/acervo`, `/acervo/{slug}`, `/sobre`, `/servicos`, `/na-bancada`, `/na-bancada/{slug}`, `/media/{uuid}`, `/sitemap.xml`) e admin sob `/gestao`, com middleware `auth`; rotas de login em `routes/auth.php`. O `/acervo` vem de `SITE_CATALOG_PATH`: gere links com `route()`.
- `app/Http/Controllers/{Site,Admin}`: controllers públicos e do admin.
- `app/Http/Requests/Admin`: validação sempre em Form Request.
- `app/Repositories/<Entidade>`: acesso a dados, herdando de `BaseRepository`.
- `app/Services/CatalogService`: única porta de leitura das páginas públicas (configurações, categorias, peças da abertura, recentes, sugestões). Não consulte os models direto nos controllers de `Site`.
- `app/Services/PhotoService`: envio, ordem e remoção de fotos de qualquer model.
- `app/Services/Analytics`: `EventRecorder` grava os acessos e `MetricsService` monta os números do painel. Sem permissão de medição, só a escolha de cookies é gravada, sem IP nem identificação.
- `app/Jobs`: upload de mídia e envio de eventos ao Facebook.
- `resources/js/Components/Analytics`: `Panel` (Início e Visitas), montado com `Cards` e `LatestEvents`.
- `resources/themes/<tema>`: todo o site público. `theme.js` (marca, textos, mensagens do WhatsApp), `tokens.css` (cores e fontes), `theme.css`, `Layout.jsx`, `Components/`, `Pages/Site/`, `images/`, `fonts/`. Alias `@theme`; o tema ativo é `SITE_THEME`.
- `resources/js`: painel e o que os temas compartilham (`helpers/`, `tracking/`, `Components/Site/WhatsappLink` e `CookieConsent`).
- `resources/js/tracking`: painel próprio, Google Analytics e Facebook, sempre conforme a escolha de cookies.
- `theme.css` só é carregado nas páginas públicas. `resources/css/app.css` (Tailwind) é compartilhado, mas a tipografia dele vale só sob `body.admin`. O link entre site e admin precisa recarregar a página (`<a>`, não `<Link>`).
- `resources/js/Components/<Entidade>`: `Form`, `List`, `Table`, `TableRow`. Formulários do admin usam `FormCard`, `FormField`, `FormCheckbox` e `Files/PhotoFields`. Alias `@/` aponta para `resources/js`. O nome "peça" vem de `config('site.item')`, pelo hook `useItemName`; escreva frases que sirvam para os dois gêneros.
- Tabelas de domínio têm nome no singular, com `$table` explícito no model.

## Template visual

`../template` é a vitrine estática em HTML, CSS e JS puro. Já foi convertida em React; use como referência visual.

- Home: a abertura é um carrossel (`HeroCarousel`, no tema): o primeiro slide vem do hero de `index.html` e os das peças partem de `home-b.html`, com o texto fora da foto. A faixa "Chegaram agora" vem de `home-c.html`; a grade "No acervo agora", de `index.html`.
- `produto.html` (detalhe) e `estilo.css` (tokens de cor, temas claro e escuro).
- `dados.js`: as 34 peças reais, com ficha técnica, selos, preço e vendido.
- `PRODUCT.md`: marca, voz, condições comerciais e princípios. Leia antes de escrever textos. Não invente depoimentos, números nem prazos.
- Fontes: EB Garamond e Inter, em `assets/fonts`.

## Domínio

As tabelas são `category`, `product`, `institucional`, `site_setting`, `media`, `analytics_events`, `analytics_visitors` e `meta_conversion_deliveries`, além das do Laravel. Só crie tabela nova quando nenhuma existente servir.

- **Produto** (`product`): peça única, com título, subtítulo, marca, tipo, descrição, preço e categoria.
  - `specs`: ficha técnica, lista JSON ordenada de `{label, value}`. `badges`: selos ("Com case", "Vintage").
  - `active`, `featured` (até cinco à venda, na ordem do admin, entram no carrossel da home e saem da faixa "Chegaram agora") e `sold_at` (vendido) são independentes. Peça vendida continua no catálogo; só `active = false` a tira do ar.
- **Listas longas**: o acervo e os vídeos crescem com a rolagem (`hooks/useInfiniteList.js`). A página leva todos os `ids`, já na ordem, e os 12 primeiros itens; o resto vem por `/acervo/lote/{ids}`. Categoria e ordem por preço são do servidor (`?categoria=`, `?ordem=menor|maior`). A home mostra uma amostra de 12 peças (`CatalogService::showcase()`).
  - Em `CatalogService`, `categories()` e `products()` trazem as peças resumidas (`LIST_COLUMNS`), sem fotos. O que vai para a tela passa por `load()`.
- **Condições de pagamento**: padrão em `site_setting`, com ajuste opcional por produto (`max_installments`, `payment_note`). Leia sempre por `Product::paymentTerms()`.
- **Categoria** (`category`): Guitarras, Baixos, Violões & cia, Amplificadores, Pedais.
- **Configurações** (`site_setting`): registro único, lido por `SiteSetting::current()`. SEO padrão, texto do hero, WhatsApp, Instagram, endereço, horário, condições e garantia.
- **Sobre, Serviços e Luthier** (`institucional`): separados por `section` (`about`, `service`, `luthier`). O luthier usa `description` e `description_secondary`. Os tipos vêm de `config/site.php`; as páginas recebem todos por `CatalogService::sections()`.
- **Páginas além do catálogo**: endereço, nome no menu e descrição em `config('site.pages')` (`/servicos`, `/na-bancada`, `/sobre`). `CatalogService::pages()` só devolve as que têm conteúdo, para menu, rodapé e sitemap. Todo controller público espalha `CatalogService::layout()`.
- **Vídeos** (model `Video`): usam a tabela `institucional` com `section = video`, escondida do model `Institucional` por escopo global. Coleções `video` (arquivo) e `video-cover` (capa). `PlayableVideo` recusa HEVC. A grade é `Site/Videos`; a sequência em tela cheia, `Site/VideoPlayer`, com um endereço por vídeo. As duas recebem todos os `ids` e poucos vídeos; o resto vem por `/na-bancada/lote/{ids}` conforme a rolagem (`hooks/useBatches.js`).
- **Imagens**: sempre media-library, com a trait `HasPhotos` e a constante `MEDIA_COLLECTION` do model. Não crie coluna de imagem.
  - Com `APP_ENV=local`, as fotos ficam em `storage/app/public` e são processadas na hora, sem worker. Fora disso, vão para o disco `spaces` pela fila (`QUEUE_CONNECTION`), que precisa de um worker. `MEDIA_DISK` troca o disco.
  - São servidas por `/media/{uuid}`; não dependem de `storage:link`. Os tamanhos estão em `HasPhotos::PHOTO_SIZES` e em `helpers/images.js`; no site, use `photoAttrs(foto, sizes)`, que já pede WebP. Tamanho que ainda não ficou pronto usa o próximo maior. Em produção, o Nginx guarda as fotos já buscadas no Spaces.
  - **Nunca mostre a origem dos arquivos**: nada de `getUrl()`, link do bucket ou redirecionamento para ele. O disco `spaces` grava como privado e o model `Media` só envia ao navegador os campos de `$visible`.
  - `config('site.product_photo_sizes')` é o `sizes` da foto principal da peça, usado no tema e no preload de `app.blade.php`.
  - Vídeo não passa pela fila nem é convertido no servidor (o droplet previsto tem 1 GB). O navegador de quem envia reduz para 720p em H.264 (`helpers/compressVideo.js`, com a mediabunny, baixada só nessa hora) e tira a capa (`helpers/video.js`); se ele não conseguir, o arquivo segue como está. Em produção, `FileController` passa um link temporário só para o Nginx (`X-Accel-Redirect`, `/_origem` em `docker/production/nginx.conf`), que busca, guarda e entrega; no disco local, entrega em trechos. `MEDIA_DISK=spaces` sem esse Nginx não toca vídeo.
  - Model com foto precisa ordenar a relação `media()` por `order_column`: a primeira é a capa.
- **Papéis** (`users.role`, enum `UserRole`): `admin` é o dono da oficina; `super_admin` também cuida das contas (`/gestao/users`), exclui conteúdos do site (o `admin` só edita ou desativa) e vê a fila de envios e os eventos do Facebook (`can:super-admin`). Ninguém exclui a própria conta pelo perfil. `role` e `must_change_password` não são preenchíveis em massa.
- **Senhas**: não há recuperação por e-mail. O super admin cria uma senha provisória (`User::setTemporaryPassword()`), mostrada uma vez; no próximo acesso, `EnsurePasswordIsDefinitive` obriga a escolher outra. Trocar a senha derruba as sessões abertas (`auth.session`).
- **Datas**: fuso `America/Campo_Grande`. Data que vem do navegador chega em UTC e precisa ser convertida antes de salvar.

- **Google Analytics e Facebook**: desligados por enquanto (`GA_ENABLED`, `FACEBOOK_*_ENABLED`), sem credenciais. O código fica pronto; o aviso de cookies e o menu do painel só citam o que está ligado. O painel próprio de visitas continua.
- **Facebook (Meta)**: `meta_conversion_deliveries` guarda o status dos eventos enviados. O Lead é o clique no botão do WhatsApp (`resources/js/tracking` → `/meta/events`; ver `docs/meta-tracking.md`), só com consentimento de marketing. Não guarda dados pessoais. Use `Components/Site/WhatsappLink` para o clique ser contado.

## Regras

**Mobile primeiro.** Quase todo acesso vem do celular. Desenvolva e confira em 390px antes do desktop. Alvos de toque confortáveis, imagens responsivas e `prefers-reduced-motion` respeitado. Nunca indique "vendido" só pela cor.

**Testes.** Toda mudança de comportamento leva teste em `tests/Feature` ou `tests/Unit`. Rode a suíte antes de concluir.

**SEO nas páginas públicas.**
- `title`, `description`, canonical e Open Graph próprios por página, renderizados no servidor. Hoje saem de `resources/views/app.blade.php`, a partir das props do Inertia.
- URLs legíveis com slug estável: editar o nome da peça não muda a URL.
- `sitemap.xml` só com páginas públicas (`SitemapController`).
- [planejado] Dados estruturados (JSON-LD) de produto e do negócio local.
- [planejado] Conteúdo principal no HTML inicial. Não há SSR hoje: o corpo da página só aparece depois do JavaScript.
- `/robots.txt` é rota (`RobotsController`), com o endereço completo do sitemap.
- Endereço desconhecido mostra `Site/NotFound`, do tema, com status 404 (`app/Exceptions/Handler.php`).

**Fora do índice.** Admin, login e qualquer página interna levam `noindex,nofollow`. Não dependa só do `robots.txt`: bloquear o rastreio impede o buscador de ler o `noindex`.

## Banco de dados

- Nunca apague volumes Docker (`down -v`) nem toque em outros bancos do MySQL.
- `migrate:fresh`, `migrate:refresh`, `db:wipe`, `DROP` e `TRUNCATE` só com confirmação do Rafael. Os testes recriam apenas o `testing`.
- Antes de remover ou alterar uma tabela, procure os usos em models, controllers, requests, rotas, seeders, telas e testes.

## Infra

- Droplet da DigitalOcean. O Caddy, instalado no servidor, cuida do HTTPS e repassa para o container `web` (Nginx e PHP-FPM 8.3), que só escuta em `127.0.0.1`. `queue`, `scheduler` e `mysql` (8.4) são os outros containers. Tudo de produção está em `docker/production`; o `docker-compose.yml` da raiz é só o ambiente local (Sail).
- A fila e a agenda rodam nos containers `queue` e `scheduler` (acessos são apagados após `ANALYTICS_RETENTION_DAYS`, 180 por padrão).
- Deploy por GitHub Actions, só pelo botão e só da `main` (`../.github/workflows/deploy.yml`): testa, monta a imagem e envia por SSH; `scripts/deploy-laravel-remote.sh` roda as migrations, testa a imagem nova ao lado da atual, troca os containers e volta à imagem anterior se o site não responder. Passo a passo em `docs/deploy.md`.
- [planejado] Backup automático do banco e das fotos.
- Migration precisa funcionar com a versão anterior do código, porque roda antes da troca e não é desfeita.
- Mídias no DigitalOcean Spaces, no disco `spaces`, em bucket compartilhado com outros projetos: grave e apague **somente** dentro da pasta deste projeto (`MEDIA_PREFIX` na media-library).
- Variáveis: `DO_SPACE_KEY`, `DO_SPACE_SECRET`, `DO_SPACE_REGION`, `DO_SPACE_BUCKET`, `DO_SPACE_ENDPOINT`, `DO_SPACE_URL`, `MEDIA_DISK`, `MEDIA_PREFIX`.
- Uma instância isolada por cliente: nome, WhatsApp, endereço e textos ficam em configuração ou no banco, nunca fixos no código.

## Segredos

Nunca escreva chaves ou senhas em código, seeders, docs ou neste arquivo. Não versione `.env*` com valores reais nem dumps. O `backup.sql` é um dump herdado da Solztt com dados de usuários; está no `.gitignore` e deve continuar fora do Git.
