import { useEffect, useState } from 'react';
import { updateConsent } from '@/tracking';
import { onOpenCookiePreferences, readConsent, trackingConfig, trackingEnabled } from '@/tracking/consent';

/** Aviso de cookies. O comportamento é o mesmo em todo tema; as classes `cookies*` ficam no CSS dele. */
export default function CookieConsent() {
  const [open, setOpen] = useState(() => trackingEnabled() && !readConsent());
  const [custom, setCustom] = useState(false);
  const [choice, setChoice] = useState(() => readConsent() ?? { analytics: false, marketing: false });

  useEffect(() => onOpenCookiePreferences(() => {
    setChoice(readConsent() ?? { analytics: false, marketing: false });
    setCustom(true);
    setOpen(true);
  }), []);

  if (!open) return null;

  // O aviso só cita, e só pede permissão para, o que está ligado no .env.
  const { gaMeasurementId, metaPixelId, metaEventsUrl } = trackingConfig();
  const marketing = Boolean(metaPixelId || metaEventsUrl);

  const save = (next) => {
    updateConsent(next);
    setOpen(false);
  };
  const option = (kind, label) => (
    <label>
      <span>{label}</span>
      <input type="checkbox" checked={choice[kind]} onChange={(event) => setChoice({ ...choice, [kind]: event.target.checked })} />
    </label>
  );

  return (
    <div className="cookies" role="dialog" aria-label="Consentimento de cookies">
      <div className="cookies__caixa">
        <h2>Privacidade e cookies</h2>
        <p>
          Usamos cookies essenciais para o site funcionar. Com a sua permissão, também medimos os acessos
          {marketing && ' e os resultados dos anúncios'}
          {(gaMeasurementId || marketing) && `, com ${[gaMeasurementId && 'Google Analytics', marketing && 'Facebook'].filter(Boolean).join(' e ')}`}.
        </p>
        <div className="cookies__acoes">
          <button type="button" className="principal" onClick={() => save({ analytics: true, marketing })}>Aceitar tudo</button>
          <button type="button" onClick={() => save({ analytics: false, marketing: false })}>Recusar opcionais</button>
          <button type="button" aria-expanded={custom} onClick={() => setCustom(!custom)}>Personalizar</button>
        </div>
        {custom && (
          <div className="cookies__opcoes">
            {option('analytics', 'Medição de acessos (página, aparelho, IP, cidade e retorno)')}
            {marketing && option('marketing', 'Anúncios (Facebook)')}
            <div className="cookies__acoes">
              <button type="button" className="principal" onClick={() => save({ ...choice, marketing: marketing && choice.marketing })}>Salvar preferências</button>
            </div>
          </div>
        )}
      </div>
    </div>
  );
}
