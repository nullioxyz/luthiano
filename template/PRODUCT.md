# Product

<!-- impeccable:product-schema 1 -->

## Platform

web

## Stack

static HTML/CSS/JS, no framework, no backend, no build step — confirmed by the user ("DEMO em HTML estático, sem backend, sem admin, sem framework"). The demo ships as flat files that open from disk or any static host.

## Users

**Primary:** músicos de Campo Grande/MS e região procurando um instrumento — da pessoa comprando o primeiro violão de R$ 650 ao músico de palco avaliando uma Stratocaster American Special de R$ 15.000. Quase todos chegam pelo celular (WhatsApp/Instagram), muitas vezes à noite, navegando devagar e comparando. O trabalho deles: descobrir o que existe no acervo, avaliar se a peça presta, e decidir se vale ir até a oficina experimentar.

**Secundário:** o dono (Luthiano). Hoje ele mantém o acervo num PDF; o objetivo declarado é que no futuro ele gerencie o catálogo sozinho — adicionar, excluir, editar, marcar vendido/disponível, mudar preço. Nesta demo nada disso é funcional, mas o desenho precisa acomodar esses estados.

## Product Purpose

Substituir o PDF `Catalogo_Luthiano_2026.pdf` por um catálogo online do acervo da Luthiano, luthieria de Campo Grande/MS. Hoje toda venda ou compra de instrumento obriga a refazer o PDF inteiro — retrabalho que atrasa a publicação e deixa o catálogo desatualizado. Sucesso é: o acervo sempre correto, e o músico saindo do site direto para uma conversa no WhatsApp sobre uma peça específica.

**Não é loja.** Sem carrinho, sem checkout, sem pagamento online. O instrumento precisa ser testado na mão antes de ser comprado; a conversão é a conversa, não a transação.

## Positioning

"Instrumentos escolhidos a dedo." Não é uma loja que também conserta — é uma **oficina de luthieria que vende o que passou pela própria bancada**. Cada peça é conferida e regulada pelo luthier antes de chegar ao cliente (altura das cordas, tensor, oitavas), e depois da compra quem atende é um luthier de verdade. Um varejista de instrumentos não pode copiar essa afirmação sem ter a bancada.

## Operating Context

- Catálogo atual: PDF de 34 páginas, formato vertical 608×1080pt (proporção de celular), gerado a partir de HTML. É a fonte de verdade de conteúdo e identidade.
- O acervo gira: peças únicas, "quando sai, sai". Cada venda ou compra desatualiza o catálogo.
- Descoberta acontece no celular, via WhatsApp e Instagram (@luthianoluthier). O site é o destino de um link compartilhado, não um resultado de busca.
- A decisão se completa presencialmente: o cliente agenda, vai à oficina, pluga e compara.
- Oficina física: Rua São Remo, 509 — Vilas Boas, Campo Grande/MS, CEP 79051-230. Seg–sex 9h–18h; sábado 9h–13h.

## Capabilities and Constraints

**Nesta demo (estática):**
- Catálogo é o foco do site. Os serviços de luthieria ganham uma página própria, de área contida — confirmado pelo usuário: "o foco principal é o catálogo, mas uma área não muito grande, talvez numa página para os serviços".
- Cada peça tem dois estados: **Disponível** e **Vendido**. Peça vendida **continua visível por um tempo e depois sai** do catálogo — o dono arquiva quando quiser (confirmado). O estado vendido é parte do desenho, não um caso de borda.
- Ação principal no detalhe da peça: **"Quero comprar agora"** abrindo o WhatsApp via link `wa.me` com mensagem pré-preenchida citando o instrumento. Ação secundária: **"Agendar para testar"**.
- O número de WhatsApp fica numa **constante única no topo do arquivo**, com placeholder `5567999999999`. (O número real publicado no PDF é (67) 98138-0428 — trocar a constante quando for pra valer.)
- Sem carrinho, checkout, pagamento, login, busca server-side ou admin.

**Acervo atual:** 34 peças em 5 categorias — Guitarras (5), Baixos (4), Violões & cia (10), Amplificadores (3), Pedais (12). Faixa de preço: R$ 200 a R$ 15.000.

**Condições comerciais confirmadas (do PDF):** regulado na bancada; garantia de 3 meses; até 10x sem juros no cartão; condição especial no PIX (consultar); "experimente antes — agende pelo WhatsApp". Valores sujeitos a alteração e disponibilidade.

**Ficha técnica:** cada peça traz pares rótulo/valor (CORPO, BRAÇO, ESCALA, CAPTADORES, PONTE, TARRAXAS, CONTROLES, FABRICAÇÃO…), número variável por peça, exibidos em duas colunas. Pedais fogem ao padrão: entram em grade, com descrição curta e sem ficha longa.

**Selos em uso:** NOVA/NOVO, COM CASE, HARD CASE FENDER, RÉPLICA, SELEÇÃO LUTHIANO, SEMINOVA REVISADA, PEÇA RARA, VINTAGE, REVISADO. Uma peça pode ter mais de um.

## Brand Commitments

- Nome e logo **Luthiano** (lettering manuscrito, disponível apenas dentro do PDF — não há arquivo vetorial; confirmado pelo usuário).
- Lema: **"Instrumentos escolhidos a dedo."**
- Voz: direta, brasileira, de oficina. Fala de timbre com sensorialidade concreta ("timbre de vidro", "o clean abre, o drive ganha corpo", "um grave que não embola"), sem jargão de marketing e sem exagero. Trata o leitor por "você".
- Assinatura de rodapé do PDF: `LUTHIANO · CATÁLOGO ACERVO 2026`, com paginação `06 / 34`.
- Tipografia confirmada (fontes embutidas no PDF): **EB Garamond** (Regular + Medium Italic) e **Inter**.
- Fechamento do catálogo: "Venha tocar antes de levar."

## Evidence on Hand

- `Catalogo_Luthiano_2026.pdf` — 34 páginas. Única fonte de conteúdo, fotos e identidade. Confirmado pelo usuário: "só o PDF por enquanto".
- Conteúdo real extraído: nomes, subtítulos, descrições, fichas técnicas, preços, parcelas e selos das 34 peças.
- Fotografia real: cada peça tem foto própria (1440×2160, luz quente, instrumento apoiado numa escada de concreto ao fundo), mais um recorte de detalhe (headstock/eletrônica). Extraídas para `./assets`.
- Textura de grão original do catálogo (962×1131, grayscale), reutilizada em todas as páginas de produto do PDF.
- **Não existe:** depoimento, avaliação, número de vendas, prêmio, prazo de entrega ou política de frete. Nada disso pode ser inventado.

## Product Principles

1. **A bancada é o argumento.** O diferencial não é preço nem variedade — é que um luthier regulou a peça antes de ela chegar. Isso precisa aparecer junto do instrumento, não escondido num "sobre nós".
2. **A conversa é a conversão.** Nenhuma tela tenta fechar venda. Toda peça conduz a uma mensagem de WhatsApp que já sabe de qual instrumento se trata.
3. **Peça única, não SKU.** O acervo é finito e rotativo. Cada item é tratado como objeto específico com história, não como produto de prateleira — e "vendido" faz parte da história.
4. **Celular primeiro, de verdade.** O catálogo nasceu em proporção de celular. A tela pequena é o caso principal, não a adaptação.
5. **Honestidade de oficina.** Só afirmar o que o catálogo afirma. Preço visível, condição clara, "valores sujeitos a alteração".

## Accessibility & Inclusion

- Mobile-first, com alvos de toque confortáveis para uso com uma mão.
- Respeitar `prefers-reduced-motion`: todo movimento (parallax, Ken Burns, revelação, contadores) tem alternativa estática.
- Contraste de texto legível sobre fotografia quente e escura — nunca confiar só na cor para indicar Disponível vs. Vendido.
- Conteúdo em português do Brasil.
