import { Head, usePage } from '@inertiajs/react';
import TrustStrip from '@/Components/Site/TrustStrip';
import Vitrine from '@/Components/Site/Vitrine';
import SiteLayout from '@/Layouts/Site/SiteLayout';

export default function Catalog({ site, navigation, categories }) {
  const requested = new URLSearchParams(usePage().url.split('?')[1]).get('categoria') || '';
  const category = categories.find(({ slug }) => slug === requested);

  return (
    <SiteLayout site={site} navigation={navigation} active={category?.slug ?? ''}>
      <Head title={category ? `${category.title} no acervo` : 'Acervo'} />
      <div className="pagina">
        <Vitrine site={site} categories={categories} active={category?.slug} heading="h1" />
      </div>
      <TrustStrip site={site} />
    </SiteLayout>
  );
}
