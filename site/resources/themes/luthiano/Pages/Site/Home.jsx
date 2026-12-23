import { Head, Link } from '@inertiajs/react';
import Icon from '@theme/Components/Icon';
import HeroCarousel from '@theme/Components/HeroCarousel';
import Invite from '@theme/Components/Invite';
import Presentation from '@theme/Components/Presentation';
import RecentRail from '@theme/Components/RecentRail';
import TrustStrip from '@theme/Components/TrustStrip';
import Vitrine from '@theme/Components/Vitrine';
import WhatsappLink from '@/Components/Site/WhatsappLink';
import Layout from '@theme/Layout';
import { messages, sections as texts } from '@theme/theme';

export default function Home({ site, navigation, featured, recent, categories, sections }) {
  const { luthier = [] } = sections;

  return (
    <Layout site={site} navigation={navigation}>
      <Head title={site.meta_title || ''} />

      <HeroCarousel site={site} products={featured} />

      <TrustStrip site={site} />
      {recent.length > 0 && <RecentRail products={recent} site={site} />}
      <Vitrine site={site} categories={categories} />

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
