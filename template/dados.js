/* ==========================================================================
   Luthiano · base de dados do acervo
   Fonte: Catalogo_Luthiano_2026.pdf (34 peças, 5 categorias).
   Fase 2: este array é o que um admin vai escrever/editar.
   ========================================================================== */

const WHATSAPP = "5567981380428";

const CATEGORIAS = [
  { id: "todos",    nome: "Todos" },
  { id: "guitarras", nome: "Guitarras" },
  { id: "baixos",    nome: "Baixos" },
  { id: "violoes",   nome: "Violões & cia" },
  { id: "amplificadores", nome: "Amplificadores" },
  { id: "pedais",    nome: "Pedais" }
];

/* preco em reais; parcela = preco/10 (10x sem juros) */
const PECAS = [
  /* ---------------- GUITARRAS ---------------- */
  {
    id: "fender-stratocaster-american-special", destaque: true, heroPos:'62% 36%',
    nome: "Stratocaster American Special",
    marca: "Fender", tipo: "Guitarra", cat: "guitarras",
    sub: "Made in USA · 2012", preco: 15000, vendido: false,
    selos: ["Com case"],
    desc: "Strato americana de Corona com os Fat '50s da Custom Shop: aquele timbre de vidro que fez a história do instrumento.",
    ficha: [["Corpo","Alder"],["Braço","Maple, perfil Modern C"],["Escala","Maple, raio 9,5\""],["Captadores","3 single-coils Custom Shop Fat '50s"],["Ponte","Tremolo 2 pivôs (Gotoh)"],["Tarraxas","Fender Deluxe"],["Controles","1 volume · 2 tones · 5 posições"],["Fabricação","Corona, Califórnia"]]
  },
  {
    id: "ibanez-gb10em-george-benson", recente: true,
    nome: "GB10EM George Benson",
    marca: "Ibanez", tipo: "Semiacústica", cat: "guitarras",
    sub: "Jet Blue Burst", preco: 9000, vendido: false,
    selos: ["Nova","Com case"],
    desc: "A semiacústica compacta da assinatura George Benson: corpo hollow com tampo de spruce, pra jazz com ar, calor e definição.",
    ficha: [["Corpo","Abeto"],["Tipo","Hollow body / semiacústica"],["Tampo","Spruce (abeto)"],["Laterais e fundo","Linden"],["Cor","Jet Blue Burst (GB10EM-JBB)"]]
  },
  {
    id: "replica-zakk-wylde",
    nome: "Zakk Wylde Signature",
    marca: "Réplica", tipo: "Guitarra", cat: "guitarras",
    sub: "Estilo Gibson · tunada", preco: 7500, vendido: false,
    selos: ["Réplica"],
    desc: "Visual de palco e munição de metal: EMG Zakk Wylde, Floyd Rose Gotoh e tarraxas Grover numa réplica tunada pra quem toca alto.",
    ficha: [["Captação","EMG Zakk Wylde Signature"],["Eletrônica","EMG"],["Ponte","Floyd Rose Gotoh"],["Tarraxas","Grover"]]
  },
  {
    id: "strinberg-sgs210t-thinline",
    nome: "SGS210T Thinline",
    marca: "Strinberg", tipo: "Guitarra", cat: "guitarras",
    sub: "Vintage Sunburst", preco: 3000, vendido: false,
    selos: ["Seleção Luthiano","Seminova revisada"],
    desc: "Tele semiacústica com câmara interna e f-hole: o clean abre, o drive ganha corpo. Preparada na bancada do Luthiano.",
    ficha: [["Corpo","Alder semiacústico com f-hole"],["Tampo","Lâmina de maple flamed"],["Braço","Roasted maple"],["Escala","Pau ferro · 22 trastes"],["Captadores","2 humbuckers cromados"],["Escudo","Alumínio escovado"]]
  },
  {
    id: "strinberg-lps230",
    nome: "LPS230",
    marca: "Strinberg", tipo: "Guitarra", cat: "guitarras",
    sub: "Gold Top", preco: 1600, vendido: true,
    selos: [],
    desc: "O visual clássico de Les Paul dourada com dois humbuckers: timbre gordo e encorpado por um preço de entrada.",
    ficha: [["Corpo","Basswood"],["Braço","Maple"],["Escala","Rosewood"],["Captadores","2 humbuckers"],["Cor","GD (dourada)"]]
  },

  /* ---------------- BAIXOS ---------------- */
  {
    id: "yamaha-trbx505", destaque: true, heroPos:'58% 40%', recente: true,
    nome: "TRBX505",
    marca: "Yamaha", tipo: "Baixo 5 cordas", cat: "baixos",
    sub: "Translucent Brown · ativo", preco: 5500, vendido: false,
    selos: ["Com case"],
    desc: "Corpo de mogno maciço, braço de 5 peças e EQ ativo de 3 bandas: o padrão Yamaha de construção e timbre. Acompanha case.",
    ficha: [["Corpo","Mogno maciço"],["Braço","Maple/mogno, 5 peças"],["Escala","Rosewood"],["EQ","Ativo, 3 bandas"],["Captadores","Double coil Alnico V"]]
  },
  {
    id: "cort-artisan-pro-v", recente: true,
    nome: "Artisan Pro V",
    marca: "Cort", tipo: "Baixo 5 cordas", cat: "baixos",
    sub: "Flamed maple · Bartolini", preco: 5000, vendido: false,
    selos: [],
    desc: "Elétrica Bartolini completa, com slap switch: articulação moderna e um grave que não embola.",
    ficha: [["Corpo","Basswood com top flamed maple"],["Braço","Canadian hard maple"],["Escala","Rosewood"],["Captação","Bartolini MK-1"],["Pré","Bartolini MK-2 com slap switch"]]
  },
  {
    id: "ledur-escaravelho",
    nome: "Escaravelho",
    marca: "Ledur", tipo: "Baixo 5 cordas", cat: "baixos",
    sub: "Artesanal · raro", preco: 4500, vendido: true,
    selos: ["Peça rara"],
    desc: "Luthieria artesanal brasileira em madeiras nacionais: cedro, imbuia e marfim, com Seymour Duncan e circuito Ledur.",
    ficha: [["Corpo","Cedro"],["Top","Imbuia"],["Braço","Marfim"],["Tarraxas","Gotoh"],["Captação","Seymour Duncan SMB-5D"],["Circuito","Ledur"]]
  },
  {
    id: "sx-sjb755-jazz-bass",
    nome: "SJB755 Jazz Bass",
    marca: "SX", tipo: "Baixo 5 cordas", cat: "baixos",
    sub: "Sunburst · ash", preco: 3600, vendido: false,
    selos: [],
    desc: "Jazz Bass de 5 cordas, passivo, em ash com escala de maple: médio presente e o punch clássico do JB.",
    ficha: [["Corpo","Ash"],["Escala","Maple"],["Eletrônica","Passiva"],["Cordas","5"]]
  },

  /* ---------------- VIOLÕES & CIA ---------------- */
  {
    id: "fender-acoustasonic-telecaster",
    nome: "Acoustasonic Telecaster",
    marca: "Fender", tipo: "Violão", cat: "violoes",
    sub: "Standard · Made in Mexico", preco: 14000, vendido: false,
    selos: ["Hard case Fender"],
    desc: "Uma Tele que também é violão: o Shawbucker entrega a guitarra, o piezo Fishman entrega o acústico — e o blend mistura os dois na sua mão.",
    ficha: [["Formato","Telecaster de corpo oco ressonante"],["Tampo","Sitka spruce sólido"],["Fundo, braço e laterais","Nyatoh"],["Escala","Rosewood"],["Magnético","Acoustasonic Shawbucker (Tim Shaw)"],["Piezo","Fishman"],["Controles","Master volume + blend"]]
  },
  {
    id: "yamaha-slg200n-silent",
    nome: "SLG200N Silent",
    marca: "Yamaha", tipo: "Violão nylon", cat: "violoes",
    sub: "Mogno", preco: 5500, vendido: false,
    selos: [],
    desc: "O violão silencioso da Yamaha: estude de madrugada no fone e plugue no palco com som de violão de verdade.",
    ficha: [["Corpo","Mogno"],["Estrutura","Rosewood & maple"],["Braço","Mogno"],["Escala e cavalete","Rosewood"],["Nut e saddle","Urea"]]
  },
  {
    id: "tranquillo-giannini-no6-1972",
    nome: "Nº 6 · 1972",
    marca: "Tranquillo Giannini", tipo: "Violão nylon", cat: "violoes",
    sub: "Reformado pelo Luthiano", preco: 5000, vendido: false,
    selos: ["Vintage","Revisado"],
    desc: "Um Giannini de 1972 com mais de meio século de madeira assentada — reformado na bancada e com aquele som que só o tempo dá.",
    ficha: [["Tampo","Cedro"],["Lateral e fundo","Mogno"],["Braço","Mogno"],["Escala","Rosewood"]]
  },
  {
    id: "rozini-rv117-dourada",
    nome: "RV117 Dourada",
    marca: "Rozini", tipo: "Viola caipira", cat: "violoes",
    sub: "Clássica · brilhante", preco: 3500, vendido: false,
    selos: [],
    desc: "Viola de tampo maciço com captação Fishman: o ponteado caipira com brilho e projeção, pronta pro palco.",
    ficha: [["Tampo","Spruce maciço"],["Laterais e fundo","Maple laminado"],["Braço","Cedro"],["Escala","Purple heart"],["Tarraxas","Douradas"],["Captação","Fishman Presys+"]]
  },
  {
    id: "ibanez-ga3ece",
    nome: "GA3ECE",
    marca: "Ibanez", tipo: "Violão nylon", cat: "violoes",
    sub: "Clássico eletroacústico", preco: 2200, vendido: false,
    selos: [],
    desc: "Clássico com cutaway e eletrônica embutida: conforto pra estudar e praticidade pra tocar plugado.",
    ficha: [["Formato","Clássico eletroacústico"],["Tampo","Spruce"],["Lateral e fundo","Meranti"],["Escala","Nandu wood"]]
  },
  {
    id: "rozini-studio-cavaquinho", recente: true,
    nome: "Studio",
    marca: "Rozini", tipo: "Cavaquinho", cat: "violoes",
    sub: "Julho/2022 · acústico", preco: 1600, vendido: false,
    selos: ["Com case"],
    desc: "Cavaco Rozini da linha Studio, acústico, acompanhado de case.",
    ficha: [["Tipo","Acústico"],["Fabricação","Julho de 2022"]]
  },
  {
    id: "lag-oc66ce", recente: true,
    nome: "OC66CE",
    marca: "LAG", tipo: "Violão nylon", cat: "violoes",
    sub: "Natural · eletroacústico", preco: 1500, vendido: false,
    selos: [],
    desc: "Grife francesa, tampo de abeto e mogno: um nylon eletroacústico equilibrado e de toque macio.",
    ficha: [["Tampo","Spruce (abeto)"],["Laterais e fundo","Mogno"],["Braço","Mogno com tensor"],["Escala","Rosewood"],["Origem","China"]]
  },
  {
    id: "rozini-classico-cavaquinho",
    nome: "Clássico",
    marca: "Rozini", tipo: "Cavaquinho", cat: "violoes",
    sub: "Novembro/2018", preco: 1200, vendido: false,
    selos: [],
    desc: "O cavaco Rozini clássico, com o brilho e a projeção que a roda de samba pede.",
    ficha: [["Linha","Clássico"],["Fabricação","Novembro de 2018"]]
  },
  {
    id: "giannini-gd1-eq", destaque: true, heroPos:'58% 38%', recente: true,
    nome: "GD-1 EQ",
    marca: "Giannini", tipo: "Violão aço", cat: "violoes",
    sub: "Translucent Dark Wine", preco: 800, vendido: false,
    selos: ["Novo"],
    desc: "Folk dreadnought eletroacústico, novo, com tensor bidirecional: o primeiro violão de aço sem susto.",
    ficha: [["Formato","Dreadnought eletroacústico"],["Tampo","Basswood"],["Laterais e fundo","Basswood"],["Braço","Okoume"],["Tensor","Bidirecional"],["Escala","Techwood"]]
  },
  {
    id: "giannini-start",
    nome: "Start",
    marca: "Giannini", tipo: "Violão nylon", cat: "violoes",
    sub: "Clássico acústico", preco: 650, vendido: false,
    selos: [],
    desc: "O clássico de entrada da Giannini, regulado pelo luthier pra facilitar os primeiros acordes.",
    ficha: [["Tipo","Clássico acústico"],["Tampo","Linden"],["Lateral e fundo","Linden"],["Braço","Basswood"],["Escala","Maple maciço escurecido"]]
  },

  /* ---------------- AMPLIFICADORES ---------------- */
  {
    id: "behringer-ultrabass-bxl3000", destaque: true, heroPos:'56% 42%',
    nome: "Ultrabass BXL3000",
    marca: "Behringer", tipo: "Amp de baixo", cat: "amplificadores",
    sub: "300 W · falante de 15\"", preco: 3500, vendido: false,
    selos: [],
    desc: "Combo de baixo com 300 W e falante de 15\": pressão de sobra pra ensaio, igreja e palco pequeno.",
    ficha: [["Potência","300 W"],["Alto-falante","15\""],["EQ","Gráfico de 7 bandas"]]
  },
  {
    id: "fender-rumble-15",
    nome: "Rumble 15",
    marca: "Fender", tipo: "Amp de baixo", cat: "amplificadores",
    sub: "15 W · combo de baixo", preco: 1000, vendido: false,
    selos: [],
    desc: "Compacto e honesto: o combo de baixo pra estudar em casa com o timbre Fender.",
    ficha: [["Tipo","Combo para baixo"],["Potência","15 W"]]
  },
  {
    id: "sound7-turbo-g30",
    nome: "Turbo G30",
    marca: "Sound 7", tipo: "Amplificador", cat: "amplificadores",
    sub: "Combo de guitarra", preco: 400, vendido: false,
    selos: [],
    desc: "Combo de guitarra pra estudo e primeiros ensaios.",
    ficha: [["Tipo","Combo para guitarra"]]
  },

  /* ---------------- PEDAIS ---------------- */
  {
    id: "boss-ve20",
    nome: "VE-20",
    marca: "Boss", tipo: "Voz", cat: "pedais",
    sub: "Vocal Performer", preco: 2000, vendido: false, selos: [],
    desc: "Vocal Performer: efeitos, harmonia e looper pra voz.",
    ficha: [["Tipo","Processador de voz"]]
  },
  {
    id: "sadowsky-sbp2",
    nome: "SBP-2",
    marca: "Sadowsky", tipo: "Pré de baixo", cat: "pedais",
    sub: "Pré-amplificador em pedal", preco: 1650, vendido: false, selos: [],
    desc: "O pré-amplificador Sadowsky em pedal.",
    ficha: [["Tipo","Pré-amplificador de baixo"]]
  },
  {
    id: "ehx-nano-q-tron",
    nome: "Nano Q-Tron",
    marca: "Electro-Harmonix", tipo: "Envelope filter", cat: "pedais",
    sub: "Filtro analógico", preco: 1500, vendido: false, selos: [],
    desc: "Envelope filter analógico: o funk que responde à palhetada.",
    ficha: [["Tipo","Envelope filter analógico"]]
  },
  {
    id: "boss-rc1-loop-station", destaque: true, heroPos:'50% 46%', recente: true,
    nome: "RC-1 Loop Station",
    marca: "Boss", tipo: "Looper", cat: "pedais",
    sub: "Anel de LEDs", preco: 1000, vendido: false, selos: [],
    desc: "Looper simples e direto, com anel de LEDs.",
    ficha: [["Tipo","Looper"]]
  },
  {
    id: "dmt-svt-bass",
    nome: "SVT Bass",
    marca: "DMT", tipo: "Pré de baixo", cat: "pedais",
    sub: "Drive e pré", preco: 1000, vendido: false, selos: [],
    desc: "Drive e pré inspirado no clássico SVT.",
    ficha: [["Tipo","Pré-amplificador de baixo"]]
  },
  {
    id: "line6-pod-20",
    nome: "POD 2.0",
    marca: "Line 6", tipo: "Processador", cat: "pedais",
    sub: "Com fonte original", preco: 800, vendido: true, selos: [],
    desc: "O clássico da simulação de amplificadores. Acompanha fonte original.",
    ficha: [["Tipo","Processador / simulador de amps"],["Acompanha","Fonte original"]]
  },
  {
    id: "boss-tr2-tremolo",
    nome: "TR-2 Tremolo",
    marca: "Boss", tipo: "Tremolo", cat: "pedais",
    sub: "Do sutil ao pulsante", preco: 800, vendido: false, selos: [],
    desc: "Tremolo quente e musical, do sutil ao pulsante.",
    ficha: [["Tipo","Tremolo"]]
  },
  {
    id: "boss-cs3",
    nome: "CS-3",
    marca: "Boss", tipo: "Compressor", cat: "pedais",
    sub: "Compression Sustainer", preco: 800, vendido: false, selos: [],
    desc: "Compression Sustainer: nota uniforme e mais sustain.",
    ficha: [["Tipo","Compressor / sustainer"]]
  },
  {
    id: "mvave-tank-g", recente: true,
    nome: "Tank-G",
    marca: "M-Vave", tipo: "Multiefeitos", cat: "pedais",
    sub: "Novo, na caixa", preco: 400, vendido: false, selos: ["Novo"],
    desc: "Multiefeitos recarregável com simulação de amps. Novo, na caixa.",
    ficha: [["Tipo","Multiefeitos recarregável"]]
  },
  {
    id: "behringer-ble400",
    nome: "BLE400",
    marca: "Behringer", tipo: "Limiter de baixo", cat: "pedais",
    sub: "Bass Limiter Enhancer", preco: 250, vendido: false, selos: [],
    desc: "Bass Limiter Enhancer: controle de dinâmica pro baixo.",
    ficha: [["Tipo","Limiter / enhancer de baixo"]]
  },
  {
    id: "behringer-ab100",
    nome: "AB100",
    marca: "Behringer", tipo: "Seletor A/B", cat: "pedais",
    sub: "Instrument/Amp Selector", preco: 200, vendido: false, selos: [],
    desc: "Instrument/Amp Selector: alterne entre dois amps ou instrumentos.",
    ficha: [["Tipo","Seletor A/B"]]
  },
  {
    id: "danelectro-fab-delay",
    nome: "FAB 600ms Delay",
    marca: "Danelectro", tipo: "Delay", cat: "pedais",
    sub: "Até 600 ms", preco: 200, vendido: false, selos: [],
    desc: "Delay compacto de até 600 ms.",
    ficha: [["Tipo","Delay"],["Tempo máximo","600 ms"]]
  }
];

/* seleções usadas pelas variações da home */
const DESTAQUES = () => PECAS.filter(p => p.destaque && !p.vendido);
const RECENTES  = () => PECAS.filter(p => p.recente && !p.vendido);

/* peças que têm recorte de detalhe pra galeria */
const COM_DETALHE = new Set(["cort-artisan-pro-v","fender-acoustasonic-telecaster","fender-rumble-15","fender-stratocaster-american-special","giannini-gd1-eq","giannini-start","ibanez-ga3ece","ibanez-gb10em-george-benson","lag-oc66ce","ledur-escaravelho","replica-zakk-wylde","rozini-classico-cavaquinho","rozini-rv117-dourada","strinberg-lps230","strinberg-sgs210t-thinline","sx-sjb755-jazz-bass","tranquillo-giannini-no6-1972","yamaha-slg200n-silent","yamaha-trbx505"]);

/* ---------- utilitários ---------- */
const brl = n => n.toLocaleString("pt-BR");
const parcela = n => Math.round(n / 10).toLocaleString("pt-BR");
const foto = p => "assets/fotos/" + p.id + ".jpg";
const fotoPeq = p => "assets/fotos/420/" + p.id + ".jpg";
const fotoMed = p => "assets/fotos/800/" + p.id + ".jpg";
/* a grade pede no máximo meia tela no celular e um quarto no desktop */
const SIZES_CARD = "(min-width:1000px) 25vw, (min-width:700px) 33vw, 50vw";
const detalhe = p => COM_DETALHE.has(p.id) ? "assets/detalhes/" + p.id + ".jpg" : null;
const nomeCategoria = id => (CATEGORIAS.find(c => c.id === id) || {}).nome || "";
/* o tema viaja na URL: quem abre em ?tema=escuro continua no escuro */
const TEMA = (new URLSearchParams(location.search).get("tema") === "escuro") ? "escuro" : null;

/* De qual home o visitante veio: sem isso, voltar de uma peça sempre
   cai na variação A e a comparação se perde no segundo clique. */
const HOMES = { b: "home-b.html", c: "home-c.html" };
const ORIGEM = (function(){
  const arq = location.pathname.split("/").pop();
  if(arq === "home-b.html") return "b";
  if(arq === "home-c.html") return "c";
  const q = new URLSearchParams(location.search).get("home");
  return HOMES[q] ? q : null;
})();
const HOME = ORIGEM ? HOMES[ORIGEM] : "index.html";

function comTema(url){
  const extra = [];
  if(TEMA) extra.push("tema=escuro");
  if(ORIGEM && /produto\.html/.test(url)) extra.push("home=" + ORIGEM);
  if(!extra.length) return url;
  const [base, hash] = url.split("#");
  return base + (base.indexOf("?") >= 0 ? "&" : "?") + extra.join("&") + (hash ? "#" + hash : "");
}
/* links para "o acervo" voltam para a variação de origem */
function linkHome(sufixo){ return comTema(HOME + (sufixo || "")); }
/* reescreve os links que já vieram no HTML */
function propagarTema(raiz){
  if(!TEMA) return;
  (raiz || document).querySelectorAll('a[href]').forEach(a => {
    const h = a.getAttribute("href");
    if(!h || /^(https?:|mailto:|tel:|#)/.test(h)) return;
    if(h.indexOf("tema=") >= 0) return;
    a.setAttribute("href", comTema(h));
  });
}
const linkProduto = p => comTema("produto.html?id=" + encodeURIComponent(p.id));

function linkWhats(texto){
  return "https://wa.me/" + WHATSAPP + "?text=" + encodeURIComponent(texto);
}
function whatsComprar(p){
  return linkWhats("Olá, Luthiano! Quero comprar " + p.marca + " " + p.nome +
    " (R$ " + brl(p.preco) + "). Ainda está disponível?");
}
function whatsTestar(p){
  return linkWhats("Olá, Luthiano! Quero agendar um horário para testar " + p.marca + " " + p.nome + ".");
}
function whatsParecida(p){
  return linkWhats("Olá, Luthiano! Vi que " + p.marca + " " + p.nome +
    " já foi vendido. Tem algo parecido no acervo?");
}


/* --------------------------------------------------------------------------
   Card da peça — um só construtor, usado pela vitrine e pelas sugestões.
   -------------------------------------------------------------------------- */
function cardPeca(p){
  const li = document.createElement("li");
  const a = document.createElement("a");
  a.className = "card" + (p.vendido ? " card--vendido" : "");
  a.href = linkProduto(p);

  const fig = document.createElement("div");
  fig.className = "card__foto";
  const img = document.createElement("img");
  img.src = fotoPeq(p);
  img.srcset = fotoPeq(p) + " 420w, " + fotoMed(p) + " 800w, " + foto(p) + " 1100w";
  img.sizes = SIZES_CARD;
  img.width = 420; img.height = 630;
  img.loading = "lazy"; img.decoding = "async";
  img.alt = p.marca + " " + p.nome + (p.sub ? " — " + p.sub : "");
  fig.appendChild(img);

  if(p.vendido){
    const t = document.createElement("span");
    t.className = "tag tag--vendido"; t.textContent = "Vendido";
    fig.appendChild(t);
  } else if(p.selos.length){
    const t = document.createElement("span");
    t.className = "tag"; t.textContent = p.selos[0];
    fig.appendChild(t);
  }

  const corpo = document.createElement("div");
  corpo.className = "card__corpo";
  corpo.innerHTML =
    '<p class="card__cat"></p>' +
    '<h3 class="card__nome"></h3>' +
    '<p class="card__sub"></p>' +
    '<div class="card__preco">' +
      '<p class="preco"><sup>R$</sup><span class="v"></span></p>' +
      '<p class="parcela"></p>' +
    '</div>';
  /* o tipo é curto; a marca entra no nome, como em qualquer loja */
  corpo.querySelector(".card__cat").textContent = p.tipo;
  corpo.querySelector(".card__nome").textContent = p.marca + " " + p.nome;
  corpo.querySelector(".card__sub").textContent = p.sub || "";
  corpo.querySelector(".v").textContent = brl(p.preco);
  corpo.querySelector(".parcela").innerHTML = p.vendido
    ? "Peça única — já vendida"
    : "ou <b>10x de R$ " + parcela(p.preco) + "</b> sem juros";

  a.appendChild(fig); a.appendChild(corpo); li.appendChild(a);
  return li;
}

/* --------------------------------------------------------------------------
   Cabeçalho: no celular as categorias moram num painel; o WhatsApp
   fica sempre visível. A partir de 900px as abas voltam para a barra.
   -------------------------------------------------------------------------- */
/* conta o que a grade vai mostrar: o painel dizia 4 e a grade mostrava 5,
   porque a peça vendida continua listada. */
function pecasPorCategoria(){
  const m = { todos: PECAS.length };
  PECAS.forEach(p => { m[p.cat] = (m[p.cat] || 0) + 1; });
  return m;
}

function montarCabeca(opts){
  opts = opts || {};
  const comoLink = !!opts.comoLink;
  const abas  = document.getElementById("abas");
  const btn   = document.getElementById("menuBtn");
  const painel= document.getElementById("menuCat");
  const fundo = document.getElementById("menuFundo");
  const conta = pecasPorCategoria();

  CATEGORIAS.forEach(c => {
    const li = document.createElement("li");
    const el = document.createElement(comoLink ? "a" : "button");
    el.className = "aba";
    el.dataset.cat = c.id;
    if(comoLink) el.href = linkHome((c.id === "todos" ? "" : "?cat=" + c.id) + "#vitrine");
    else el.type = "button";

    const nome = document.createElement("span");
    nome.textContent = c.nome;
    const n = document.createElement("span");
    n.className = "n";
    n.textContent = conta[c.id] || 0;
    el.appendChild(nome); el.appendChild(n);
    li.appendChild(el); abas.appendChild(li);
  });

  let aberto = false;
  function alternar(v){
    aberto = v;
    btn.setAttribute("aria-expanded", v ? "true" : "false");
    painel.classList.toggle("aberto", v);
    fundo.classList.toggle("aberto", v);
    fundo.hidden = !v;
    if(v){ const a = abas.querySelector(".aba"); if(a) a.focus(); }
  }

  btn.addEventListener("click", () => alternar(!aberto));
  fundo.addEventListener("click", () => { alternar(false); btn.focus(); });
  document.addEventListener("keydown", e => {
    if(e.key === "Escape" && aberto){ alternar(false); btn.focus(); }
  });
  /* girando o aparelho para paisagem o painel não pode ficar preso aberto */
  const largo = matchMedia("(min-width:900px)");
  const aoMudar = e => { if(e.matches && aberto) alternar(false); };
  if(largo.addEventListener) largo.addEventListener("change", aoMudar);

  return { fechar: () => { if(aberto) alternar(false); } };
}
