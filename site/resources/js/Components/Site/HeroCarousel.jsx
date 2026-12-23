import { useRef } from 'react';
import { Link } from '@inertiajs/react';
import Icon from '@/Components/Site/Icon';
import { Installments, Price } from '@/Components/Site/Price';
import Title from '@/Components/Site/Title';
import { productAlt, productName } from '@/helpers/catalog';
import { photoAttrs } from '@/helpers/images';
import { useCarousel } from '@/hooks/useCarousel';
import benchSmall from '../../../images/site/hero-800.jpg';
import bench from '../../../images/site/hero.jpg';
import logo from '../../../images/site/logo-luthiano.png';

function Opening({ site }) {
  return (
    <>
      <div className="hero__foto">
        <img
          src={bench}
          srcSet={`${benchSmall} 800w, ${bench} 1440w`}
          sizes="100vw"
          alt="Guitarra no suporte, na oficina do Luthiano"
          fetchpriority="high"
          draggable="false"
        />
      </div>
      <div className="hero__veu" />
      <div className="faixa abertura__texto">
        <img className="abertura__logo" src={logo} alt="Luthiano" width="528" height="261" draggable="false" />
        <Title as="h1" text={site.hero_title || 'Instrumentos escolhidos a dedo.'} tail={2} />
        {site.hero_description && <p>{site.hero_description}</p>}
        <a className="btn btn--amb btn--grande" href="#vitrine" draggable="false">Ver instrumentos</a>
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
