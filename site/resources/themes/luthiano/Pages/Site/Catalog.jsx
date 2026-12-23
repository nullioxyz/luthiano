import { Head, usePage } from '@inertiajs/react';
import TrustStrip from '@theme/Components/TrustStrip';
import Vitrine from '@theme/Components/Vitrine';
import Layout from '@theme/Layout';

export default function Catalog({ site, navigation, categories, meta_title: title }) {
  const requested = new URLSearchParams(usePage().url.split('?')[1]).get('categoria') || '';
  const category = categories.find(({ slug }) => slug === requested);

  return (
    <Layout site={site} navigation={navigation} active={category?.slug ?? ''}>
      <Head title={category ? `${category.title} · ${title}` : title} />
      <div className="pagina">
        <Vitrine site={site} categories={categories} active={category?.slug} heading="h1" />
      </div>
      <TrustStrip site={site} />
    </Layout>
  );
}
