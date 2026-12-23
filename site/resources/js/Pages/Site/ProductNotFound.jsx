import { Head, Link } from '@inertiajs/react';
import WhatsappLink from '@/Components/Site/WhatsappLink';
import SiteLayout from '@/Layouts/Site/SiteLayout';
import { catalogUrl, messages } from '@/helpers/catalog';

export default function ProductNotFound({ site, navigation }) {
  return (
    <SiteLayout site={site} navigation={navigation} message={messages.gone}>
      <Head title="Peça não encontrada" />
      <div className="pagina faixa">
        <section className="estado-vazio">
          <h1>Essa peça saiu do acervo.</h1>
          <p>O link que você abriu aponta para uma peça que não está mais aqui. O acervo gira, e pode ter chegado algo parecido.</p>
          <div className="acoes">
            <WhatsappLink className="btn btn--amb" number={site.whatsapp} message={messages.gone}>Perguntar o que chegou</WhatsappLink>
            <Link className="btn btn--linha" href={catalogUrl()}>Ver todo o acervo</Link>
          </div>
        </section>
      </div>
    </SiteLayout>
  );
}
