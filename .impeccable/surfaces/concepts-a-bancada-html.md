---
version: 1
slug: "concepts-a-bancada-html"
primary_target: "concepts/a-bancada.html"
related_targets: ["concepts/b-palco.html","concepts/c-acervo.html"]
---

## Escopo
Catálogo online do acervo Luthiano (34 peças, 5 categorias). Demo estática: HTML/CSS/JS, sem backend, sem admin, sem framework. Mobile-first.

## Modo
Experience — o instrumento lidera; o site é vitrine, não loja. Conversão = conversa no WhatsApp, nunca checkout.

## Público e tarefa
Músico de Campo Grande/MS, no celular. Descobrir o que há no acervo, avaliar a peça, decidir ir testar na oficina.

## Prova
Fotografia e conteúdo reais do PDF (nomes, fichas, preços, selos). "Regulado na bancada", garantia de 3 meses, 10x sem juros, PIX, "experimente antes".

## Direções (pinadas pelo brief do usuário — sem roll)
Três conceitos construídos, aguardando escolha:
- **A · Bancada** — oficina rústica-moderna; madeira + grão; ficha técnica como desenho de bancada com marcas de conferido; hero com Ken Burns + parallax.
- **B · Palco** — galeria em claro-escuro; cada peça sob um foco quente que segue o cursor; numerais grandes; revelação lenta. Peça vendida: a luz não acende.
- **C · Acervo** — editorial impresso em papel creme; índice com pontilhado; itálicos grandes; marginália que mostra a peça ao percorrer o índice. Alternativa em tema claro.

## FORM
seed: 5ecd4fd639a3f2ef — índice atribuído 6, escopo direction, modo experience.
Direções pinadas pelo brief ("A) BANCADA… B) PALCO… C) ACERVO…"), portanto o roll não as substitui.

## Elevações dos challengers do catálogo
- `signals-instruments-vu-meter-bridge` (competitivo) → **disciplina de um só acento**: o âmbar só aparece em preço, ação e marca de conferido; nada mais.
- `exhibition-museum-curation-provenance-ribbon` (competitivo) → **estado no peso do tipo, não só na cor**: Disponível/Vendido se distinguem por itálico, fio, risco e carimbo, além da cor.
- `pop-culture-shelf-lowbrow-gallery-panel` (recusado) → **cobertura material**: o mundo é o chão da página inteira, não um acento sobre template neutro.
- `civic-bureau-prospectus-late-modern` (recusado) → nada aproveitado; é exatamente o gradiente genérico que o brief proíbe.

## Decisões pendentes
- Qual direção seguir (A, B ou C).
- Número real do WhatsApp: hoje a constante é o placeholder `5567999999999`; o PDF publica (67) 98138-0428.

## Restrições
- Sem carrinho, checkout, pagamento, login ou admin funcional.
- Peça vendida fica visível por um tempo e depois sai; o dono arquiva quando quiser.
- Serviços de luthieria: página própria, área contida.
- `prefers-reduced-motion` respeitado; conteúdo visível sem JS.
