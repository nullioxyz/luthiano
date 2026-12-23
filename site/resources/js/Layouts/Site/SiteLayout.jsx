import '../../../css/site.css';
import Footer from '@/Components/Site/Footer';
import Header from '@/Components/Site/Header';
import { messages } from '@/helpers/catalog';

/** `active`: slug da categoria aberta, '' para o acervo inteiro, indefinido fora do acervo. */
export default function SiteLayout({ site, navigation, active, message = messages.general, tracking, children }) {
  return (
    <>
      <a className="btn btn--amb pular" href="#conteudo">Pular para o conteúdo</a>
      <Header site={site} navigation={navigation} active={active} message={message} tracking={tracking} />
      <main id="conteudo">{children}</main>
      <Footer site={site} message={message} tracking={tracking} />
    </>
  );
}
