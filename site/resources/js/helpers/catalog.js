const amount = (value) => {
  const number = Number(value);
  return number.toLocaleString('pt-BR', { minimumFractionDigits: Number.isInteger(number) ? 0 : 2, maximumFractionDigits: 2 });
};

const hasPrice = (value) => value !== null && value !== undefined && value !== '';

/** Só o número, para quando o "R$" é desenhado à parte. */
export const priceAmount = (value) => (hasPrice(value) ? amount(value) : null);

export const formatPrice = (value) => (hasPrice(value) ? `R$ ${amount(value)}` : 'Consulte o valor');

export const productName = ({ brand, title }) => [brand, title].filter(Boolean).join(' ');

export const productAlt = (product) => [productName(product), product.subtitle].filter(Boolean).join(', ');

/** Mesma regra de Product::paymentTerms(): a peça pode ter a própria condição. */
export const installments = (product, site) => {
  const count = product.max_installments ?? site.max_installments;
  if (!hasPrice(product.price) || count < 2) return null;

  return {
    count,
    interestFree: site.interest_free,
    // Com juros, o valor da parcela depende da operadora do cartão.
    value: site.interest_free ? `R$ ${amount(Number(product.price) / count)}` : null,
  };
};

export const catalogUrl = (category) => route('site.catalog', category ? { categoria: category } : {});

export const whatsappUrl = (number, message) => `https://wa.me/${number}?text=${encodeURIComponent(message)}`;

/** (67) 98138-0428 a partir de 5567981380428. */
export const formatPhone = (number) => number.replace(/^55(\d{2})(\d{4,5})(\d{4})$/, '($1) $2-$3');

export const messages = {
  general: 'Olá, Luthiano! Vim pelo site e quero saber mais sobre os instrumentos do acervo.',
  visit: 'Olá, Luthiano! Quero agendar um horário para testar os instrumentos na oficina.',
  gone: 'Olá, Luthiano! Abri um link de uma peça que não está mais no site. O que chegou de parecido?',
  about: (product) => `Olá, Luthiano! Vim pelo site e quero saber mais sobre ${productName(product)}.`,
  buy: (product) => `Olá, Luthiano! Quero comprar ${productName(product)}${hasPrice(product.price) ? ` (${formatPrice(product.price)})` : ''}. Ainda está disponível?`,
  test: (product) => `Olá, Luthiano! Quero agendar um horário para testar ${productName(product)}.`,
  similar: (product) => `Olá, Luthiano! Vi que ${productName(product)} já foi vendido. Tem algo parecido no acervo?`,
};
