import Footer from '@theme/Components/Footer';
import Header from '@theme/Components/Header';
import CookieConsent from '@/Components/Site/CookieConsent';
import { messages } from '@theme/theme';

/** `active`: slug da categoria aberta, '' para o acervo inteiro, indefinido fora do acervo. */
export default function Layout({ site, navigation, active, message = messages.general, tracking, children }) {
  return (
    <>
      <a className="btn btn--amb pular" href="#conteudo">Pular para o conteúdo</a>
      <Header site={site} navigation={navigation} active={active} message={message} tracking={tracking} />
      <main id="conteudo">{children}</main>
      <Footer site={site} message={message} tracking={tracking} />
      <CookieConsent />
    </>
  );
}
