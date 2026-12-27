import { Head, Link } from '@inertiajs/react';
import { catalogUrl } from '@/helpers/catalog';
import Layout from '@theme/Layout';
import { catalog, notFound } from '@theme/theme';

export default function NotFound({ site, navigation, meta_title: title }) {
  return (
    <Layout site={site} navigation={navigation}>
      <Head title={title} />
      <div className="pagina faixa">
        <section className="estado-vazio">
          <h1>{notFound.title}</h1>
          <p>{notFound.text}</p>
          <div className="acoes">
            <Link className="btn btn--amb" href={catalogUrl()}>{catalog.seeAll}</Link>
            <Link className="btn btn--linha" href={route('home.index')}>{notFound.home}</Link>
          </div>
        </section>
      </div>
    </Layout>
  );
}
