import { useEffect, useRef, useState } from 'react';
import { Link } from '@inertiajs/react';
import Icon from '@theme/Components/Icon';
import ProductCard from '@theme/Components/ProductCard';
import Title from '@theme/Components/Title';
import { catalogUrl } from '@/helpers/catalog';
import { catalog } from '@theme/theme';

export default function RecentRail({ products, site }) {
  const rail = useRef(null);
  const [edges, setEdges] = useState({ start: true, end: false });

  const measure = () => {
    const { scrollLeft, scrollWidth, clientWidth } = rail.current;
    setEdges({ start: scrollLeft <= 2, end: scrollLeft >= scrollWidth - clientWidth - 2 });
  };

  useEffect(() => {
    measure();
    window.addEventListener('resize', measure);
    return () => window.removeEventListener('resize', measure);
  }, []);

  const move = (direction) => rail.current.scrollBy({
    left: direction * Math.max(220, rail.current.clientWidth * 0.8),
    behavior: window.matchMedia('(prefers-reduced-motion: reduce)').matches ? 'auto' : 'smooth',
  });

  return (
    <section className="chegaram faixa">
      <div className="chegaram__cab">
        <Title text={catalog.recent} />
        <div className="chegaram__nav">
          <p className="chegaram__dica">arraste para o lado</p>
          <button className="seta seta--trilho" type="button" aria-label="Ver peças anteriores" disabled={edges.start} onClick={() => move(-1)}>
            <Icon name="left" />
          </button>
          <button className="seta seta--trilho" type="button" aria-label="Ver próximas peças" disabled={edges.end} onClick={() => move(1)}>
            <Icon name="right" />
          </button>
        </div>
      </div>
      <ul className="trilho" ref={rail} onScroll={measure}>
        {products.map((product) => <ProductCard key={product.id} product={product} site={site} compact />)}
        <li className="trilho__fim"><Link className="btn btn--linha" href={catalogUrl()}>{catalog.seeAll}</Link></li>
      </ul>
    </section>
  );
}
