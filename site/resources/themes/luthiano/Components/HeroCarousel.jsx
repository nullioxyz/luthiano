import { useRef } from 'react';
import { Link } from '@inertiajs/react';
import Icon from '@theme/Components/Icon';
import { Installments, Price } from '@theme/Components/Price';
import Title from '@theme/Components/Title';
import { productAlt, productName } from '@/helpers/catalog';
import { photoAttrs } from '@/helpers/images';
import { useCarousel } from '@/hooks/useCarousel';
import { brand, opening } from '@theme/theme';

function Opening({ site }) {
  return (
    <>
      <div className="hero__foto">
        <img
          {...opening.photo}
          sizes="100vw"
          alt={opening.photoAlt}
          fetchpriority="high"
          draggable="false"
        />
      </div>
      <div className="hero__veu" />
      <div className="faixa abertura__texto">
        <img className="abertura__logo" {...brand.logo} alt={brand.name} draggable="false" />
        <Title as="h1" text={site.hero_title || opening.title} tail={2} />
        {site.hero_description && <p>{site.hero_description}</p>}
        <a className="btn btn--amb btn--grande" href="#vitrine" draggable="false">{opening.button}</a>
      </div>
    </>
  );
}

/** A foto ocupa um lado só dela; o texto fica ao lado (ou embaixo, no celular), nunca em cima. */
function Piece({ product, site, loaded }) {
  const photo = product.media?.[0];

  return (
    <>
      {photo && loaded && (
        <img className="peca__clima" {...photoAttrs(photo, '200px')} alt="" aria-hidden="true" draggable="false" />
      )}
      <div className="faixa peca__grade">
        <div className="peca__foto">
          {photo && loaded && (
            <img {...photoAttrs(photo, '(min-width:860px) 620px, 100vw')} alt={productAlt(product)} draggable="false" />
          )}
        </div>
        <div className="peca__texto">
          <p className="peca__cat">{product.type}</p>
          <h2>{productName(product)}</h2>
          <Price value={product.price} />
          <Installments product={product} site={site} />
          <Link className="btn btn--amb btn--grande" href={route('site.product', product.slug)} draggable="false">Ver esta peça</Link>
        </div>
      </div>
    </>
  );
}

export default function HeroCarousel({ site, products }) {
  const root = useRef(null);
  const names = ['Apresentação da oficina', ...products.map(productName)];
  const { index, playing, goTo, toggle, isLoaded, handlers } = useCarousel(root, names.length);
  const slide = (position, className) => ({
    className: `slide ${className} ${position === index ? 'ativo' : ''}`,
    role: 'group',
    'aria-roledescription': 'slide',
    'aria-label': `${position + 1} de ${names.length}: ${names[position]}`,
    'aria-hidden': position !== index,
  });

  return (
    <section className="carrossel" ref={root} aria-roledescription="carrossel" aria-label="Abertura e peças em destaque" {...handlers}>
      <div className="carrossel__slides" aria-live={playing ? 'off' : 'polite'}>
        <div {...slide(0, 'abertura')}><Opening site={site} /></div>
        {products.map((product, position) => (
          <div key={product.id} {...slide(position + 1, 'peca')}>
            <Piece product={product} site={site} loaded={isLoaded(position + 1)} />
          </div>
        ))}
      </div>

      {products.length > 0 && (
        <div className="carrossel__ctrl">
          <div className="faixa">
            <ul className="pontos">
              {names.map((name, position) => (
                <li key={position}>
                  <button className="ponto" type="button" aria-label={`Ver ${name}`} aria-current={position === index} onClick={() => goTo(position)} />
                </li>
              ))}
            </ul>
            <button className="seta" type="button" aria-label={playing ? 'Pausar a troca automática' : 'Retomar a troca automática'} onClick={toggle}>
              <Icon name={playing ? 'pause' : 'play'} />
            </button>
            <button className="seta" type="button" aria-label="Slide anterior" onClick={() => goTo(index - 1)}><Icon name="left" /></button>
            <button className="seta" type="button" aria-label="Próximo slide" onClick={() => goTo(index + 1)}><Icon name="right" /></button>
          </div>
        </div>
      )}
    </section>
  );
}
