import { useEffect, useState } from 'react';
import WhatsappLink from '@/Components/Site/WhatsappLink';
import { formatPhone } from '@/helpers/catalog';
import logo from '../../../images/site/logo-luthiano.png';

const lines = (text) => text.split('\n').map((line) => <span key={line}>{line}<br /></span>);

export default function Footer({ site, message, tracking }) {
  // O aviso de cookies vive no Blade e só existe quando a medição está ligada.
  const [hasCookies, setHasCookies] = useState(false);
  useEffect(() => setHasCookies(Boolean(document.getElementById('cookie-manage-preferences'))), []);

  return (
    <footer className="rodape">
      <div className="faixa rodape__in">
        <div>
          <img src={logo} alt="Luthiano" width="528" height="261" />
          <p>Oficina de luthieria.<br />Instrumentos escolhidos a dedo.</p>
          <p className="fino">Valores sujeitos a alteração e à disponibilidade.<br />Peças únicas: quando sai, sai.</p>
        </div>
        {(site.address || site.business_hours) && (
          <div>
            <h3>Onde estamos</h3>
            {site.address && <p>{lines(site.address)}</p>}
            {site.business_hours && <p>{lines(site.business_hours)}</p>}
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
          {hasCookies && (
            <button type="button" onClick={() => document.getElementById('cookie-manage-preferences')?.click()}>Configurar cookies</button>
          )}
        </div>
      </div>
    </footer>
  );
}
