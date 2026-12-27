import { Link } from '@inertiajs/react';
import { Installments, Price } from '@theme/Components/Price';
import { productAlt, productName } from '@/helpers/catalog';
import { photoAttrs } from '@/helpers/images';

export default function ProductCard({ product, site, compact = false }) {
  const photo = product.media?.[0];
  const sold = Boolean(product.sold_at);
  const tag = sold ? 'Vendido' : product.badges?.[0];

  return (
    <li>
      <Link
        href={route('site.product', product.slug)}
        className={`card ${sold ? 'card--vendido' : ''} ${compact ? 'card--trilho' : ''}`}
      >
        <div className="card__foto">
          {photo && (
            <img
              {...photoAttrs(photo, compact ? '210px' : '(min-width:1000px) 25vw, (min-width:700px) 33vw, 50vw')}
              alt={productAlt(product)}
              loading="lazy"
              decoding="async"
            />
          )}
          {tag && <span className={`tag ${sold ? 'tag--vendido' : ''}`}>{tag}</span>}
        </div>
        <div className="card__corpo">
          <p className="card__cat">{product.type}</p>
          <h3 className="card__nome">{productName(product)}</h3>
          <p className="card__sub">{product.subtitle}</p>
          <div className="card__preco">
            <Price value={product.price} />
            {sold ? <p className="parcela">Peça única, já vendida</p> : <Installments product={product} site={site} />}
          </div>
        </div>
      </Link>
    </li>
  );
}
