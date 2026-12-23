import { Head } from '@inertiajs/react';
import Icon from '@theme/Components/Icon';
import Title from '@theme/Components/Title';
import WhatsappLink from '@/Components/Site/WhatsappLink';
import { photoAttrs } from '@/helpers/images';
import Layout from '@theme/Layout';
import { messages, sections as texts } from '@theme/theme';

export default function Services({ site, navigation, services, meta_title: title }) {
  return (
    <Layout site={site} navigation={navigation} message={messages.services}>
      <Head title={title} />
      <div className="pagina faixa">
        <header className="cabecalho">
          <Title as="h1" text={texts.services} />
          <p>{texts.servicesText}</p>
        </header>
        <ul className="servicos">
          {services.map((service) => (
            <li key={service.id}>
              {service.media?.[0] && <img {...photoAttrs(service.media[0], '(min-width:760px) 220px, 100vw')} alt="" loading="lazy" />}
              <div>
                <h2>{service.title}</h2>
                {service.description && <p>{service.description}</p>}
                {service.description_secondary && <p>{service.description_secondary}</p>}
              </div>
              <WhatsappLink
                className="btn btn--linha"
                number={site.whatsapp}
                message={messages.service(service)}
                aria-label={`${texts.askService}: ${service.title}`}
              >
                <Icon name="chat" />{texts.askService}
              </WhatsappLink>
            </li>
          ))}
        </ul>
      </div>
    </Layout>
  );
}
