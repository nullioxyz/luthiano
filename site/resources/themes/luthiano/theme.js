/*
 * Marca e textos fixos deste cliente. Contato, endereço, horário, parcelas, garantia e o título
 * da abertura vêm do painel (Configurações); as cores e fontes, de tokens.css.
 */
import { formatPrice, hasPrice, productName } from '@/helpers/catalog';
import logo from './images/logo.png';
import adminLogo from './images/logo-painel.png';
import openingPhoto from './images/abertura.jpg';
import openingPhotoSmall from './images/abertura-800.jpg';
import invitePhoto from './images/convite.jpg';

export const brand = {
  name: 'Luthiano',
  logo: { src: logo, width: 528, height: 261 },
  adminLogo: { src: adminLogo, width: 528, height: 261 },
};

export const opening = {
  title: 'Instrumentos escolhidos a dedo.', // usado enquanto o painel não tiver um título
  button: 'Ver instrumentos',
  photo: { src: openingPhoto, srcSet: `${openingPhotoSmall} 800w, ${openingPhoto} 1440w` },
  photoAlt: 'Guitarra no suporte, na oficina do Luthiano',
};

export const catalog = {
  title: 'Acervo',
  name: 'acervo', // no meio de uma frase
  now: 'No acervo agora.',
  recent: 'Chegaram agora.',
  seeAll: 'Ver todo o acervo',
  retry: 'Carregar mais peças',
  empty: 'Nenhuma peça aqui no momento. O acervo gira: fale com a gente e veja o que está chegando.',
  notFound: {
    title: 'Essa peça saiu do acervo.',
    text: 'O link que você abriu aponta para uma peça que não está mais aqui. O acervo gira, e pode ter chegado algo parecido.',
    button: 'Perguntar o que chegou',
  },
};

export const notFound = {
  title: 'Essa página não existe.',
  text: 'O endereço pode ter mudado ou ter sido digitado errado. O acervo continua por aqui.',
  home: 'Ir para o início',
};

export const product = {
  buy: 'Quero comprar agora',
  visit: 'Agendar para testar',
  similar: 'Procuro uma parecida',
  uniqueSold: 'Peça única: quando sai, sai.',
  warrantyBy: 'com o luthier', // "Garantia de 3 meses com o luthier"
  // Lista ao lado do preço. A garantia e as parcelas entram sozinhas, com os números do painel.
  promises: [
    ['check', 'Regulado na bancada antes da entrega'],
    ['plug', 'Experimente antes, na oficina'],
  ],
  promisesWhenSold: [
    ['shield', 'Toda peça do acervo passa pela bancada'],
    ['check', 'Regulada e conferida pelo luthier'],
    ['plug', 'Venha testar o que está disponível'],
  ],
};

export const trust = { icon: 'plug', strong: 'Experimente antes', text: 'de levar' };

export const invite = {
  title: 'Venha tocar antes de levar.',
  text: 'Plugue, compare e tire as dúvidas com o luthier. É só combinar um horário.',
  button: 'Agendar para testar',
  photo: invitePhoto,
};

export const sections = {
  services: 'Serviços da oficina.',
  servicesText: 'O mesmo cuidado que as peças do acervo recebem na bancada, para o seu instrumento. Conte o que ele precisa e combine pelo WhatsApp.',
  askService: 'Consultar',
  talk: 'Falar com o luthier',
  more: 'Conhecer a oficina',
};

export const videos = {
  title: 'Na bancada.',
  text: 'Vídeos da oficina e dos instrumentos. Toque em um e role para ver os próximos.',
  empty: 'Os primeiros vídeos da oficina chegam em breve.',
  retry: 'Carregar mais vídeos',
  button: 'Falar sobre este vídeo no WhatsApp',
  back: 'Voltar para todos os vídeos',
  play: 'Tocar o vídeo',
  pause: 'Pausar o vídeo',
  soundOn: 'Ligar o som',
  soundOff: 'Desligar o som',
  previous: 'Vídeo anterior',
  next: 'Próximo vídeo',
};

export const footer = {
  about: ['Oficina de luthieria.', 'Instrumentos escolhidos a dedo.'],
  finePrint: ['Valores sujeitos a alteração e à disponibilidade.', 'Peças únicas: quando sai, sai.'],
};

/** Mensagens que já chegam escritas no WhatsApp. */
export const messages = {
  general: `Olá, ${brand.name}! Vim pelo site e quero saber mais sobre os instrumentos do acervo.`,
  visit: `Olá, ${brand.name}! Quero agendar um horário para testar os instrumentos na oficina.`,
  services: `Olá, ${brand.name}! Vim pelo site e quero saber mais sobre os serviços da oficina.`,
  service: ({ title }) => `Olá, ${brand.name}! Vim pelo site e quero saber mais sobre o serviço: ${title}.`,
  video: ({ title }) => `Olá, ${brand.name}! Vi o vídeo "${title}" no site e quero saber mais.`,
  gone: `Olá, ${brand.name}! Abri um link de uma peça que não está mais no site. O que chegou de parecido?`,
  about: (item) => `Olá, ${brand.name}! Vim pelo site e quero saber mais sobre ${productName(item)}.`,
  buy: (item) => `Olá, ${brand.name}! Quero comprar ${productName(item)}${hasPrice(item.price) ? ` (${formatPrice(item.price)})` : ''}. Ainda está disponível?`,
  test: (item) => `Olá, ${brand.name}! Quero agendar um horário para testar ${productName(item)}.`,
  similar: (item) => `Olá, ${brand.name}! Vi que ${productName(item)} já foi vendido. Tem algo parecido no acervo?`,
};
