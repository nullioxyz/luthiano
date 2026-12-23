import { Head } from '@inertiajs/react';
import Icon from '@/Components/Site/Icon';
import HeroCarousel from '@/Components/Site/HeroCarousel';
import RecentRail from '@/Components/Site/RecentRail';
import Title from '@/Components/Site/Title';
import TrustStrip from '@/Components/Site/TrustStrip';
import Vitrine from '@/Components/Site/Vitrine';
import WhatsappLink from '@/Components/Site/WhatsappLink';
import SiteLayout from '@/Layouts/Site/SiteLayout';
import { messages } from '@/helpers/catalog';
import { photoAttrs } from '@/helpers/images';
import invite from '../../../images/site/convite.jpg';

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

export default function Home({ site, navigation, featured, recent, categories, about, services, luthier }) {
  return (
    <SiteLayout site={site} navigation={navigation}>
      <Head title={site.meta_title || ''} />

      <HeroCarousel site={site} products={featured} />

      <TrustStrip site={site} />
      {recent.length > 0 && <RecentRail products={recent} site={site} />}
      <Vitrine site={site} categories={categories} />

      <section className="hero">
        <div className="hero__foto"><img src={invite} alt="" loading="lazy" /></div>
        <div className="hero__veu" />
        <div className="hero__in">
          <div className="faixa">
            <Title text="Venha tocar antes de levar." tail={3} />
            <p>Plugue, compare e tire as dúvidas com o luthier. É só combinar um horário.</p>
            <WhatsappLink className="btn btn--amb btn--grande" number={site.whatsapp} message={messages.visit}>
              <Icon name="chat" />Agendar para testar
            </WhatsappLink>
          </div>
        </div>
      </section>

      {about && <Presentation item={about} />}

      {services.length > 0 && (
        <section className="quem faixa">
          <h2>Serviços da <span className="it">oficina.</span></h2>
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

      {luthier && (
        <Presentation item={luthier} tail={2}>
          <WhatsappLink className="btn btn--linha" number={site.whatsapp} message={messages.general}>
            <Icon name="chat" />Falar com o luthier
          </WhatsappLink>
        </Presentation>
      )}
    </SiteLayout>
  );
}
