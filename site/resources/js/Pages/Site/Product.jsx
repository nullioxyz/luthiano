import { useEffect, useRef, useState } from 'react';
import { Head, Link } from '@inertiajs/react';
import Icon from '@/Components/Site/Icon';
import { Installments, Price } from '@/Components/Site/Price';
import ProductCard from '@/Components/Site/ProductCard';
import WhatsappLink from '@/Components/Site/WhatsappLink';
import SiteLayout from '@/Layouts/Site/SiteLayout';
import { catalogUrl, messages, productAlt, productName } from '@/helpers/catalog';
import { photoAttrs } from '@/helpers/images';

function Gallery({ product, sold }) {
  const photos = product.media || [];
  const [current, setCurrent] = useState(0);
  if (!photos.length) return null;

  return (
    <div className={`galeria ${sold ? 'galeria--vendido' : ''}`}>
      <div className="galeria__principal">
        <img {...photoAttrs(photos[current], '(min-width:900px) 600px, 100vw')} alt={productAlt(product)} fetchpriority="high" />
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
  if (sold) {
    return [
      ['shield', 'Toda peça do acervo passa pela bancada'],
      ['check', 'Regulada e conferida pelo luthier'],
      ['plug', 'Venha testar o que está disponível'],
    ];
  }

  return [
    site.warranty_months > 0 && ['shield', `Garantia de ${site.warranty_months} ${site.warranty_months === 1 ? 'mês' : 'meses'} com o luthier`],
    ['check', 'Regulado na bancada antes da entrega'],
    payment.installments > 1 && ['card', `Até ${payment.installments}x${payment.interest_free ? ' sem juros' : ''} no cartão`],
    ['plug', 'Experimente antes, na oficina'],
  ].filter(Boolean);
}

function ProductPage({ site, navigation, product, payment, related }) {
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
    <SiteLayout
      site={site}
      navigation={navigation}
      active={category?.slug}
      message={sold ? messages.similar(product) : messages.about(product)}
      tracking={tracking}
    >
      <Head title={name} />

      <div className="prod faixa">
        <nav className="trilha" aria-label="Você está em">
          <Link href={catalogUrl()}>Acervo</Link>
          {category && <><Icon name="right" size={12} /><Link href={catalogUrl(category.slug)}>{category.title}</Link></>}
        </nav>

        <div className="prod__grid">
          <Gallery product={product} sold={sold} />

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
              {sold ? <p className="parcela">Peça única: quando sai, sai.</p> : <Installments product={product} site={site} />}
              {!sold && payment.note && <p className="pix"><Icon name="diamond" size={14} />{payment.note}</p>}
              <div className="acoes">
                <WhatsappLink className="btn btn--amb" number={site.whatsapp} message={action} tracking={tracking}>
                  <Icon name="chat" />{sold ? 'Procuro uma parecida' : 'Quero comprar agora'}
                </WhatsappLink>
                {sold ? (
                  <Link className="btn btn--linha" href={catalogUrl(category?.slug)}>Ver o que está disponível</Link>
                ) : (
                  <WhatsappLink className="btn btn--linha" number={site.whatsapp} message={messages.test(product)} tracking={tracking}>
                    Agendar para testar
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
            {sold ? 'Procuro uma parecida' : 'Quero comprar agora'}
          </WhatsappLink>
        </div>
      )}
    </SiteLayout>
  );
}

// A key zera a foto escolhida e a barra ao ir de uma peça para outra.
export default function Product(props) {
  return <ProductPage key={props.product.slug} {...props} />;
}
