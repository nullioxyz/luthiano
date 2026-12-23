import { Link, usePage } from '@inertiajs/react';
import WhatsappLink from '@/Components/Site/WhatsappLink';
import { formatPhone } from '@/helpers/catalog';
import { openCookiePreferences, trackingEnabled } from '@/tracking/consent';
import { brand, footer } from '@theme/theme';

const lines = (text) => text.map((line) => <span key={line}>{line}<br /></span>);

export default function Footer({ site, message, tracking }) {
  const { pages = [] } = usePage().props;

  return (
    <footer className="rodape">
      <div className="faixa rodape__in">
        <div>
          <img {...brand.logo} alt={brand.name} />
          <p>{lines(footer.about)}</p>
          <p className="fino">{lines(footer.finePrint)}</p>
        </div>
        {(site.address || site.business_hours) && (
          <div>
            <h3>Onde estamos</h3>
            {site.address && <p>{lines(site.address.split('\n'))}</p>}
            {site.business_hours && <p>{lines(site.business_hours.split('\n'))}</p>}
          </div>
        )}
        <div>
          <h3>Falar com a gente</h3>
          {site.whatsapp && (
            <p><WhatsappLink number={site.whatsapp} message={message} tracking={tracking}>WhatsApp {formatPhone(site.whatsapp)}</WhatsappLink></p>
          )}
          {site.instagram && (
            <p><a href={`https://www.instagram.com/${site.instagram}`} target="_blank" rel="noopener noreferrer">Instagram @{site.instagram}</a></p>
          )}
          {pages.length > 0 && (
            <p className="rodape__paginas">{pages.map(({ key, title, url }) => <Link key={key} href={url}>{title}</Link>)}</p>
          )}
          {trackingEnabled() && (
            <button type="button" onClick={openCookiePreferences}>Configurar cookies</button>
          )}
        </div>
      </div>
    </footer>
  );
}
