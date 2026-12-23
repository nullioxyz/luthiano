import { useRef } from 'react';
import { Link } from '@inertiajs/react';
import ProductCard from '@theme/Components/ProductCard';
import Title from '@theme/Components/Title';
import WhatsappLink from '@/Components/Site/WhatsappLink';
import { catalogUrl } from '@/helpers/catalog';
import { useReveal } from '@/hooks/useReveal';
import { catalog, messages } from '@theme/theme';

/** Moldura da grade de peças: título, contagem e, em `controls`, o que ficar ao lado dela. */
export default function Vitrine({ title, tail, heading = 'h2', totals, controls, children }) {
  return (
    <section className="vitrine faixa" id="vitrine">
      <div className="vitrine__cab">
        <Title as={heading} text={title} tail={tail} />
        {totals.all > 0 && (
          <div className="vitrine__ctrl">
            <p id="conta" aria-live="polite">
              {totals.all} {totals.all === 1 ? 'peça' : 'peças'} · {totals.available} à venda
            </p>
            {controls}
          </div>
        )}
      </div>
      {children}
    </section>
  );
}

export function ProductGrid({ products, site, filtered = false }) {
  const grid = useRef(null);
  useReveal(grid, products.length);

  return (
    <ul className="grade" ref={grid}>
      {products.map((product) => <ProductCard key={product.id} product={product} site={site} />)}
      {products.length === 0 && (
        <li className="vazio">
          <p>{catalog.empty}</p>
          <div className="acoes">
            <WhatsappLink className="btn btn--amb" number={site.whatsapp} message={messages.general}>Falar no WhatsApp</WhatsappLink>
            {filtered && <Link className="btn btn--linha" href={catalogUrl()}>{catalog.seeAll}</Link>}
          </div>
        </li>
      )}
    </ul>
  );
}
