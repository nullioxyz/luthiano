const amount = (value) => {
  const number = Number(value);
  return number.toLocaleString('pt-BR', { minimumFractionDigits: Number.isInteger(number) ? 0 : 2, maximumFractionDigits: 2 });
};

export const hasPrice = (value) => value !== null && value !== undefined && value !== '';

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

export const catalogUrl = (category, order) =>
  route('site.catalog', { ...(category && { categoria: category }), ...(order && { ordem: order }) });

export const whatsappUrl = (number, message) => `https://wa.me/${number}?text=${encodeURIComponent(message)}`;

/** (67) 98138-0428 a partir de 5567981380428. */
export const formatPhone = (number) => number.replace(/^55(\d{2})(\d{4,5})(\d{4})$/, '($1) $2-$3');
