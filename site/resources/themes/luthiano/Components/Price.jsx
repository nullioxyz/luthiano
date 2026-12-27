import { installments, priceAmount } from '@/helpers/catalog';

export function Price({ value, className = '' }) {
  const amount = priceAmount(value);

  return (
    <p className={`preco ${className}`}>
      {amount ? <><sup>R$</sup><span>{amount}</span></> : 'Consulte o valor'}
    </p>
  );
}

export function Installments({ product, site }) {
  const terms = installments(product, site);
  if (!terms) return null;

  return (
    <p className="parcela">
      {terms.interestFree
        ? <>ou <b>{terms.count}x de {terms.value}</b> sem juros</>
        : <>em até <b>{terms.count}x</b> no cartão</>}
    </p>
  );
}
