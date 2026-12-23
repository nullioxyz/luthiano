import { useRef } from 'react';
import { Link, useRemember } from '@inertiajs/react';
import Icon from '@theme/Components/Icon';
import ProductCard from '@theme/Components/ProductCard';
import WhatsappLink from '@/Components/Site/WhatsappLink';
import { catalogUrl } from '@/helpers/catalog';
import { useReveal } from '@/hooks/useReveal';
import Title from '@theme/Components/Title';
import { catalog, messages } from '@theme/theme';

// Peça sem preço vai para o fim nas duas ordens.
const byPrice = (direction) => (a, b) => {
  if (a.price === null || b.price === null) return (a.price === null) - (b.price === null);
  return direction * (a.price - b.price);
};

const sorters = {
  relevancia: null,
  menor: byPrice(1),
  maior: byPrice(-1),
};

/** Grade do acervo. `active` é o slug da categoria escolhida; vazio mostra tudo. */
export default function Vitrine({ site, categories, active = '', heading = 'h2' }) {
  const [order, setOrder] = useRemember('relevancia', 'vitrine-ordem');
  const grid = useRef(null);
  const category = categories.find(({ slug }) => slug === active);
  const products = (category ? [category] : categories).flatMap((item) => item.products);
  const sorted = sorters[order] ? [...products].sort(sorters[order]) : products;
  const available = products.filter((product) => !product.sold_at).length;

  useReveal(grid, `${active}-${order}`);

  return (
    <section className="vitrine faixa" id="vitrine">
      <div className="vitrine__cab">
        {category
          ? <Title as={heading} text={`No ${catalog.name} · ${category.title}`} tail={category.title.split(' ').length} />
          : <Title as={heading} text={catalog.now} />}
        {products.length > 0 && (
          <div className="vitrine__ctrl">
            <p id="conta" aria-live="polite">
              {products.length} {products.length === 1 ? 'peça' : 'peças'} · {available} à venda
            </p>
            <div className="ordenar">
              <label htmlFor="ordenar">Ordenar</label>
              <div className="ordenar__campo">
                <select id="ordenar" value={order} onChange={(event) => setOrder(event.target.value)}>
                  <option value="relevancia">Relevância</option>
                  <option value="menor">Menor preço</option>
                  <option value="maior">Maior preço</option>
                </select>
                <Icon name="down" size={11} />
              </div>
            </div>
          </div>
        )}
      </div>

      <ul className="grade" ref={grid}>
        {sorted.map((product) => <ProductCard key={product.id} product={product} site={site} />)}
        {products.length === 0 && (
          <li className="vazio">
            <p>{catalog.empty}</p>
            <div className="acoes">
              <WhatsappLink className="btn btn--amb" number={site.whatsapp} message={messages.general}>Falar no WhatsApp</WhatsappLink>
              {active && <Link className="btn btn--linha" href={catalogUrl()}>{catalog.seeAll}</Link>}
            </div>
          </li>
        )}
      </ul>
    </section>
  );
}
