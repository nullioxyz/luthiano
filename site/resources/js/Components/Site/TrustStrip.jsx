import Icon from '@/Components/Site/Icon';

export default function TrustStrip({ site }) {
  return (
    <section className="confianca" aria-label="Condições da oficina">
      <ul>
        {site.warranty_months > 0 && (
          <li><Icon name="shield" /><span><b>Garantia</b> de {site.warranty_months} {site.warranty_months === 1 ? 'mês' : 'meses'}</span></li>
        )}
        {site.max_installments > 1 && (
          <li><Icon name="card" /><span>Até <b>{site.max_installments}x{site.interest_free ? ' sem juros' : ''}</b></span></li>
        )}
        {site.payment_note && <li><Icon name="diamond" /><span>{site.payment_note}</span></li>}
        <li><Icon name="plug" /><span><b>Experimente antes</b> de levar</span></li>
      </ul>
    </section>
  );
}
