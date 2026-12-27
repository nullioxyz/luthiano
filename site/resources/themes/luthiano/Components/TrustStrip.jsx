import Icon from '@theme/Components/Icon';
import { trust } from '@theme/theme';

export default function TrustStrip({ site }) {
  return (
    <section className="confianca" aria-label="Condições de compra">
      <ul>
        {site.warranty_months > 0 && (
          <li><Icon name="shield" /><span><b>Garantia</b> de {site.warranty_months} {site.warranty_months === 1 ? 'mês' : 'meses'}</span></li>
        )}
        {site.max_installments > 1 && (
          <li><Icon name="card" /><span>Até <b>{site.max_installments}x{site.interest_free ? ' sem juros' : ''}</b></span></li>
        )}
        {site.payment_note && <li><Icon name="diamond" /><span>{site.payment_note}</span></li>}
        <li><Icon name={trust.icon} /><span><b>{trust.strong}</b> {trust.text}</span></li>
      </ul>
    </section>
  );
}
