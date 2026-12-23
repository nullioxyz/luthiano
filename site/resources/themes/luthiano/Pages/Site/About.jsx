import { Head } from '@inertiajs/react';
import Icon from '@theme/Components/Icon';
import Invite from '@theme/Components/Invite';
import Presentation from '@theme/Components/Presentation';
import WhatsappLink from '@/Components/Site/WhatsappLink';
import Layout from '@theme/Layout';
import { messages, sections as texts } from '@theme/theme';

export default function About({ site, navigation, sections, meta_title: title }) {
  const { about = [], luthier = [] } = sections;
  const items = [...about, ...luthier];

  return (
    <Layout site={site} navigation={navigation}>
      <Head title={title} />
      <div className="pagina pagina--textos">
        {items.map((item, index) => (
          <Presentation key={item.id} item={item} as={index === 0 ? 'h1' : 'h2'} tail={item.section === 'luthier' ? 2 : 1}>
            {index === items.length - 1 && (
              <WhatsappLink className="btn btn--linha" number={site.whatsapp} message={messages.general}>
                <Icon name="chat" />{texts.talk}
              </WhatsappLink>
            )}
          </Presentation>
        ))}
      </div>
      <Invite site={site} />
    </Layout>
  );
}
