import { Head, Link } from '@inertiajs/react';
import Icon from '@theme/Components/Icon';
import HeroCarousel from '@theme/Components/HeroCarousel';
import Invite from '@theme/Components/Invite';
import Presentation from '@theme/Components/Presentation';
import RecentRail from '@theme/Components/RecentRail';
import TrustStrip from '@theme/Components/TrustStrip';
import Vitrine, { ProductGrid } from '@theme/Components/Vitrine';
import WhatsappLink from '@/Components/Site/WhatsappLink';
import { catalogUrl } from '@/helpers/catalog';
import Layout from '@theme/Layout';
import { catalog, messages, sections as texts } from '@theme/theme';

export default function Home({ site, navigation, featured, recent, products, totals, sections }) {
  const { luthier = [] } = sections;

  return (
    <Layout site={site} navigation={navigation}>
      <Head title={site.meta_title || ''} />

      <HeroCarousel site={site} products={featured} />

      <TrustStrip site={site} />
      {recent.length > 0 && <RecentRail products={recent} site={site} />}
      <Vitrine title={catalog.now} totals={totals}>
        <ProductGrid products={products} site={site} />
        {totals.all > products.length && (
          <div className="vitrine__mais"><Link className="btn btn--linha btn--grande" href={catalogUrl()}>{catalog.seeAll}</Link></div>
        )}
      </Vitrine>

      <Invite site={site} />

      {luthier.map((item) => (
        <Presentation key={item.title} item={item} tail={2}>
          <div className="quem__acoes">
            <WhatsappLink className="btn btn--linha" number={site.whatsapp} message={messages.general}>
              <Icon name="chat" />{texts.talk}
            </WhatsappLink>
            <Link className="ligacao" href={route('site.about')}>{texts.more}</Link>
          </div>
        </Presentation>
      ))}
    </Layout>
  );
}
