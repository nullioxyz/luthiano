import { useEffect, useRef, useState } from 'react';
import { Head, Link } from '@inertiajs/react';
import Icon from '@theme/Components/Icon';
import { Installments, Price } from '@theme/Components/Price';
import ProductCard from '@theme/Components/ProductCard';
import WhatsappLink from '@/Components/Site/WhatsappLink';
import { catalogUrl, productAlt, productName } from '@/helpers/catalog';
import { photoAttrs, photoPlaceholder, preloadPhoto } from '@/helpers/images';
import Layout from '@theme/Layout';
import { catalog, messages, product as texts } from '@theme/theme';

function Gallery({ product, sold, sizes }) {
  const photos = product.media || [];
  const [current, setCurrent] = useState(0);
  if (!photos.length) return null;

  // Com a primeira foto na tela, as outras já baixam: a troca não espera o clique.
  const preloadOthers = () => photos.forEach((photo, index) => index !== current && preloadPhoto(photo, sizes));

  return (
    <div className={`galeria ${sold ? 'galeria--vendido' : ''}`}>
      <div className="galeria__principal">
        <img
          key={photos[current].uuid}
          {...photoAttrs(photos[current], sizes)}
          alt={productAlt(product)}
          fetchpriority="high"
          style={current > 0 ? photoPlaceholder(photos[current]) : undefined}
          onLoad={current === 0 ? preloadOthers : undefined}
        />
        {sold && <span className="tag tag--vendido">Vendido</span>}
      </div>
      {photos.length > 1 && (
        <ul className="miniaturas">
          {photos.map((photo, index) => (
            <li key={photo.uuid}>
              <button
                type="button"
                className="mini"
                aria-current={index === current}
                aria-label={`Ver foto ${index + 1} de ${photos.length}`}
                onClick={() => setCurrent(index)}
              >
                <img {...photoAttrs(photo, '62px')} alt="" loading="lazy" />
              </button>
            </li>
          ))}
        </ul>
      )}
    </div>
  );
}

function guarantees(site, payment, sold) {
  if (sold) return texts.promisesWhenSold;

  return [
    site.warranty_months > 0 && ['shield', `Garantia de ${site.warranty_months} ${site.warranty_months === 1 ? 'mês' : 'meses'} ${texts.warrantyBy}`],
    payment.installments > 1 && ['card', `Até ${payment.installments}x${payment.interest_free ? ' sem juros' : ''} no cartão`],
    ...texts.promises,
  ].filter(Boolean);
}

function ProductPage({ site, navigation, product, payment, photo_sizes: photoSizes, related }) {
  const name = productName(product);
  const sold = Boolean(product.sold_at);
  const { category } = product;
  const box = useRef(null);
  const [showBar, setShowBar] = useState(false);
  const tracking = {
    content_ids: [product.slug],
    content_type: 'product',
    content_name: name,
    content_category: category?.title,
  };
  const action = sold ? messages.similar(product) : messages.buy(product);

  // No celular, o botão de compra acompanha a leitura depois que a caixa de preço sai da tela.
  useEffect(() => {
    if (!('IntersectionObserver' in window)) return undefined;
    const observer = new IntersectionObserver(([entry]) => {
      setShowBar(!entry.isIntersecting && entry.boundingClientRect.top < 0);
    });
    observer.observe(box.current);
    return () => observer.disconnect();
  }, []);

  return (
    <Layout
      site={site}
      navigation={navigation}
      active={category?.slug}
      message={sold ? messages.similar(product) : messages.about(product)}
      tracking={tracking}
    >
      <Head title={name} />

      <div className="prod faixa">
        <nav className="trilha" aria-label="Você está em">
          <Link href={catalogUrl()}>{catalog.title}</Link>
          {category && <><Icon name="right" size={12} /><Link href={catalogUrl(category.slug)}>{category.title}</Link></>}
        </nav>

        <div className="prod__grid">
          <Gallery product={product} sold={sold} sizes={photoSizes} />

          <div className="prod__info">
            <h1>{name}</h1>
            {product.subtitle && <p className="prod__sub">{product.subtitle}</p>}
            {product.description && <p className="prod__desc">{product.description}</p>}
            {product.badges?.length > 0 && (
              <ul className="selos">{product.badges.map((badge) => <li className="selo" key={badge}>{badge}</li>)}</ul>
            )}

            {sold && (
              <p className="vendido-aviso">
                <Icon name="info" />
                <span><strong>Esta peça já foi vendida.</strong> Fale com a gente que procuramos uma parecida para você.</span>
              </p>
            )}

            <div className={`prod__caixa ${sold ? 'prod__caixa--vendido' : ''}`} ref={box}>
              <Price value={product.price} />
              {sold ? <p className="parcela">{texts.uniqueSold}</p> : <Installments product={product} site={site} />}
              {!sold && payment.note && <p className="pix"><Icon name="diamond" size={14} />{payment.note}</p>}
              <div className="acoes">
                <WhatsappLink className="btn btn--amb" number={site.whatsapp} message={action} tracking={tracking}>
                  <Icon name="chat" />{sold ? texts.similar : texts.buy}
                </WhatsappLink>
                {sold ? (
                  <Link className="btn btn--linha" href={catalogUrl(category?.slug)}>Ver o que está disponível</Link>
                ) : (
                  <WhatsappLink className="btn btn--linha" number={site.whatsapp} message={messages.test(product)} tracking={tracking}>
                    {texts.visit}
                  </WhatsappLink>
                )}
              </div>
              {!sold && <p className="nota-acao">Abre o WhatsApp com a mensagem já escrita. Sem compromisso.</p>}
            </div>

            <ul className="garantias">
              {guarantees(site, payment, sold).map(([icon, text]) => <li key={text}><Icon name={icon} /><span>{text}</span></li>)}
            </ul>

            {product.specs?.length > 0 && (
              <section className="ficha">
                <h2>Ficha técnica</h2>
                <dl>
                  {product.specs.map(({ label, value }) => (
                    <div key={`${label}-${value}`}><dt>{label}</dt><dd>{value}</dd></div>
                  ))}
                </dl>
              </section>
            )}
          </div>
        </div>
      </div>

      {related.length > 0 && (
        <section className="sugestoes faixa">
          <h2>Você também pode <span className="it">gostar.</span></h2>
          <ul className="grade">{related.map((item) => <ProductCard key={item.id} product={item} site={site} />)}</ul>
        </section>
      )}

      {site.whatsapp && (
        <div className={`barra ${showBar ? 'aparece' : ''}`}>
          <div className="barra__preco">
            <Price value={product.price} className={sold ? 'riscado' : ''} />
            {sold && <p className="rotulo">Peça vendida</p>}
          </div>
          <WhatsappLink className="btn btn--amb" number={site.whatsapp} message={action} tracking={tracking}>
            {sold ? texts.similar : texts.buy}
          </WhatsappLink>
        </div>
      )}
    </Layout>
  );
}

// A key zera a foto escolhida e a barra ao ir de uma peça para outra.
export default function Product(props) {
  return <ProductPage key={props.product.slug} {...props} />;
}
