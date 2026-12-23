import { Head } from '@inertiajs/react';
import Icon from '@theme/Components/Icon';
import HeroCarousel from '@theme/Components/HeroCarousel';
import RecentRail from '@theme/Components/RecentRail';
import Title from '@theme/Components/Title';
import TrustStrip from '@theme/Components/TrustStrip';
import Vitrine from '@theme/Components/Vitrine';
import WhatsappLink from '@/Components/Site/WhatsappLink';
import { photoAttrs } from '@/helpers/images';
import Layout from '@theme/Layout';
import { invite, messages, sections as texts } from '@theme/theme';

function Presentation({ item, tail, children }) {
  const photo = item.media?.[0];

  return (
    <section className="quem faixa">
      <div className="quem__grade">
        {photo && (
          <figure className="retrato">
            <img {...photoAttrs(photo, '(min-width:760px) 300px, 100vw')} alt="" loading="lazy" />
          </figure>
        )}
        <div className="quem__texto">
          <Title text={item.title} tail={tail} />
          {item.description && <p className="sub">{item.description}</p>}
          {item.description_secondary && <p className="sub">{item.description_secondary}</p>}
          {children}
        </div>
      </div>
    </section>
  );
}

export default function Home({ site, navigation, featured, recent, categories, sections }) {
  const { about = [], service: services = [], luthier = [] } = sections;

  return (
    <Layout site={site} navigation={navigation}>
      <Head title={site.meta_title || ''} />

      <HeroCarousel site={site} products={featured} />

      <TrustStrip site={site} />
      {recent.length > 0 && <RecentRail products={recent} site={site} />}
      <Vitrine site={site} categories={categories} />

      <section className="hero">
        <div className="hero__foto"><img src={invite.photo} alt="" loading="lazy" /></div>
        <div className="hero__veu" />
        <div className="hero__in">
          <div className="faixa">
            <Title text={invite.title} tail={3} />
            <p>{invite.text}</p>
            <WhatsappLink className="btn btn--amb btn--grande" number={site.whatsapp} message={messages.visit}>
              <Icon name="chat" />{invite.button}
            </WhatsappLink>
          </div>
        </div>
      </section>

      {about.map((item) => <Presentation key={item.title} item={item} />)}

      {services.length > 0 && (
        <section className="quem faixa">
          <Title text={texts.services} />
          <div className="servicos">
            {services.map((service) => (
              <article key={service.id}>
                {service.media?.[0] && <img {...photoAttrs(service.media[0], '(min-width:760px) 33vw, 100vw')} alt="" loading="lazy" />}
                <h3>{service.title}</h3>
                <p>{service.description}</p>
              </article>
            ))}
          </div>
        </section>
      )}

      {luthier.map((item) => (
        <Presentation key={item.title} item={item} tail={2}>
          <WhatsappLink className="btn btn--linha" number={site.whatsapp} message={messages.general}>
            <Icon name="chat" />{texts.talk}
          </WhatsappLink>
        </Presentation>
      ))}
    </Layout>
  );
}
