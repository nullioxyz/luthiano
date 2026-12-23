import { Head, Link } from '@inertiajs/react';
import WhatsappLink from '@/Components/Site/WhatsappLink';
import { catalogUrl } from '@/helpers/catalog';
import Layout from '@theme/Layout';
import { catalog, messages } from '@theme/theme';

export default function ProductNotFound({ site, navigation, meta_title: title }) {
  return (
    <Layout site={site} navigation={navigation} message={messages.gone}>
      <Head title={title} />
      <div className="pagina faixa">
        <section className="estado-vazio">
          <h1>{catalog.notFound.title}</h1>
          <p>{catalog.notFound.text}</p>
          <div className="acoes">
            <WhatsappLink className="btn btn--amb" number={site.whatsapp} message={messages.gone}>{catalog.notFound.button}</WhatsappLink>
            <Link className="btn btn--linha" href={catalogUrl()}>{catalog.seeAll}</Link>
          </div>
        </section>
      </div>
    </Layout>
  );
}
