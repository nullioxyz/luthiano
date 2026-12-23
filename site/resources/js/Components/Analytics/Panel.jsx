import { useEffect, useState } from 'react';
import {
  ArrowPathIcon,
  BoltIcon,
  ChartBarIcon,
  ChatBubbleLeftRightIcon,
  ClockIcon,
  EyeIcon,
  GlobeAltIcon,
  MapPinIcon,
  ShieldCheckIcon,
  SignalIcon,
  UsersIcon,
} from '@heroicons/react/24/outline';
import { BarList, Card, Stat, formatNumber } from '@/Components/Analytics/Cards';
import LatestEvents from '@/Components/Analytics/LatestEvents';
import request from '@/Services/requests';

const REFRESH_MS = 30000;

// O banco guarda os nomes técnicos; a tradução é só para exibir.
const labels = {
  site_page_view: 'Página vista',
  page_home: 'Abriu a página inicial',
  page_catalog: 'Abriu o acervo',
  page_product_detail: 'Abriu um item do catálogo',
  generate_lead: 'Clique no WhatsApp',
  page_not_found: 'Abriu um link que saiu do ar',
  consent_preferences_updated: 'Escolha de cookies',
  direct: 'Acesso direto',
  social: 'Redes sociais',
  organic_search: 'Busca',
  internal: 'O próprio site',
  referral: 'Outro site',
  mobile: 'Celular',
  tablet: 'Tablet',
  desktop: 'Computador',
  Unknown: 'Não identificado',
};
const translate = (value) => labels[value] || value || '-';


function Integration({ label, on, children }) {
  return (
    <Stat label={label} icon={BoltIcon} value={on ? 'Ligado' : 'Desligado'} tone={on ? 'text-emerald-600' : 'text-slate-500'}>
      {children}
    </Stat>
  );
}

/** Números de acesso, usados por Início e Visitas. Os dados vêm de App\Services\Analytics\MetricsService. */
export default function Panel({ metrics: initialMetrics, tracking }) {
  const [metrics, setMetrics] = useState(initialMetrics);
  const [refreshing, setRefreshing] = useState(false);
  const [failed, setFailed] = useState(false);

  const refresh = async () => {
    setRefreshing(true);
    try {
      const { data } = await request.get(route('analytics.metrics'));
      setMetrics(data);
      setFailed(false);
    } catch {
      setFailed(true);
    } finally {
      setRefreshing(false);
    }
  };

  useEffect(() => {
    const timer = setInterval(refresh, REFRESH_MS);
    return () => clearInterval(timer);
  }, []);

  const { consent, meta_capi_deliveries_24h: deliveries } = metrics;

  return (
    <div className="mx-auto max-w-7xl space-y-6 px-3 pb-8 sm:px-6 lg:px-8">
      <section className="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm">
        <div className="flex flex-wrap items-center justify-between gap-3">
          <div>
            <h3 className="text-lg font-semibold text-slate-800">Visitas e contatos do site</h3>
            <p className="mt-1 text-xs text-slate-500">
              Atualizado em {new Date(metrics.updated_at).toLocaleString('pt-BR')}. Atualiza sozinho a cada 30 segundos.
            </p>
          </div>
          <button
            type="button"
            onClick={refresh}
            className="inline-flex min-h-11 items-center gap-2 rounded-lg border border-slate-200 bg-white px-3 py-2 text-sm font-medium text-slate-700 transition hover:bg-slate-50"
          >
            <ArrowPathIcon className={`h-4 w-4 ${refreshing ? 'animate-spin' : ''}`} />
            Atualizar
          </button>
        </div>
        {failed && <p className="mt-2 text-xs text-red-700">Não foi possível atualizar. Os últimos dados continuam na tela.</p>}
        <div className="mt-4 grid grid-cols-2 gap-3 lg:grid-cols-3">
          <Stat label="Cliques no WhatsApp (24h)" icon={ChatBubbleLeftRightIcon} value={formatNumber(metrics.whatsapp_clicks_24h)} />
          <Stat label="Cliques no WhatsApp (30 dias)" icon={ChatBubbleLeftRightIcon} value={formatNumber(metrics.whatsapp_clicks_30d)} />
          <Stat label="Visitantes agora (5 min)" icon={SignalIcon} value={formatNumber(metrics.online_users)} />
          <Stat label="Páginas vistas (24h)" icon={EyeIcon} value={formatNumber(metrics.page_views_24h)} />
          <Stat label="Visitantes novos (7 dias)" icon={UsersIcon} value={formatNumber(metrics.new_visitors_7d)} />
          <Stat label="Visitantes que voltaram (7 dias)" icon={UsersIcon} value={formatNumber(metrics.returning_visitors_7d)} />
        </div>
      </section>

      <div className="grid grid-cols-1 gap-4 lg:grid-cols-2">
        <BarList title="Páginas mais vistas (24h)" icon={GlobeAltIcon} items={metrics.top_pages} empty="Nenhuma página vista ainda." />
        <BarList title="De onde vieram (7 dias)" icon={GlobeAltIcon} items={metrics.top_traffic_sources} translate={translate} empty="Nenhuma origem registrada ainda." />
        <BarList title="Ações mais comuns (24h)" icon={ChartBarIcon} items={metrics.top_events} translate={translate} empty="Nenhuma ação registrada ainda." />
        <BarList title="Aparelhos (7 dias)" icon={UsersIcon} items={metrics.devices} translate={translate} empty="Nenhum aparelho registrado ainda." />
        <BarList title="Navegadores (7 dias)" icon={ChartBarIcon} items={metrics.browsers} translate={translate} empty="Nenhum navegador registrado ainda." />
        <BarList title="Visitas por pessoa (30 dias)" icon={UsersIcon} items={metrics.visits_per_person} />
        <BarList title="Cidades (7 dias)" icon={MapPinIcon} items={metrics.top_cities} empty="Nenhuma cidade registrada ainda." />
        <BarList title="Países (7 dias)" icon={MapPinIcon} items={metrics.top_countries} empty="Nenhum país registrado ainda." />
        <BarList title="Acessos por hora (24h)" icon={ClockIcon} items={metrics.access_by_hour} />

        <div className="space-y-4">
          <Card title="Integrações" icon={BoltIcon}>
            <div className="grid grid-cols-1 gap-3 sm:grid-cols-2">
              <Integration label="Google Analytics" on={tracking.ga_enabled} />
              <Integration label="Pixel do Facebook" on={tracking.meta_enabled} />
              <Integration label="Envio ao Facebook" on={tracking.meta_capi_enabled}>
                <p className="mt-1 text-xs text-slate-500">
                  24h: {formatNumber(deliveries.sent)} enviados · {formatNumber(deliveries.retrying)} em nova tentativa · {formatNumber(deliveries.failed)} com falha
                </p>
              </Integration>
            </div>
          </Card>
          <Card title="Escolha de cookies (30 dias)" icon={ShieldCheckIcon}>
            <div className="grid grid-cols-2 gap-3">
              <Stat label="Medição aceita" value={formatNumber(consent.analytics_allowed)} />
              <Stat label="Medição recusada" value={formatNumber(consent.analytics_denied)} />
              <Stat label="Anúncios aceitos" value={formatNumber(consent.marketing_allowed)} />
              <Stat label="Anúncios recusados" value={formatNumber(consent.marketing_denied)} />
            </div>
          </Card>
        </div>
      </div>

      <LatestEvents items={metrics.latest_events} translate={translate} />
    </div>
  );
}
