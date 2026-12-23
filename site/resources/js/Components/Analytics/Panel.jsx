import { useEffect, useMemo, useState } from 'react';
import {
  ArrowPathIcon,
  BoltIcon,
  ChatBubbleLeftRightIcon,
  ChartBarIcon,
  EyeIcon,
  GlobeAltIcon,
  SignalIcon,
  ClockIcon,
  UsersIcon,
  MapPinIcon,
  ShieldCheckIcon,
} from '@heroicons/react/24/outline';
import request from '@/Services/requests';

// O banco guarda os nomes técnicos; a tradução é só para exibir.
const labels = {
  site_page_view: 'Página vista',
  page_home: 'Abriu a página inicial',
  page_catalog: 'Abriu o acervo',
  page_product_detail: 'Abriu uma peça',
  generate_lead: 'Clique no WhatsApp',
  consent_preferences_updated: 'Escolha de cookies',
  direct: 'Acesso direto',
  social: 'Redes sociais',
  referral: 'Outro site',
  mobile: 'Celular',
  tablet: 'Tablet',
  desktop: 'Computador',
  Unknown: 'Não identificado',
};
const translate = (value) => labels[value] || value || '-';

function formatNumber(value) {
  return new Intl.NumberFormat('pt-BR').format(value || 0);
}

/** Números de acesso. `metricsRoute` é a rota que devolve os dados atualizados. */
export default function Panel({ metrics: initialMetrics, tracking, metricsRoute }) {
  const [metrics, setMetrics] = useState(initialMetrics);
  const [isRefreshing, setIsRefreshing] = useState(false);
  const [refreshFailed, setRefreshFailed] = useState(false);

  const refreshMetrics = async () => {
    setIsRefreshing(true);
    try {
      const response = await request.get(route(metricsRoute));
      setMetrics(response.data);
      setRefreshFailed(false);
    } catch {
      setRefreshFailed(true);
    } finally {
      setIsRefreshing(false);
    }
  };

  useEffect(() => {
    const interval = setInterval(() => {
      refreshMetrics();
    }, 30000);

    return () => clearInterval(interval);
  }, []);

  const topPageMax = useMemo(() => {
    const max = Math.max(...(metrics?.top_pages?.map((item) => Number(item.visits)) || [0]));
    return max || 1;
  }, [metrics?.top_pages]);

  const topEventMax = useMemo(() => {
    const max = Math.max(...(metrics?.top_events?.map((item) => Number(item.total)) || [0]));
    return max || 1;
  }, [metrics?.top_events]);

  const topCountryMax = useMemo(() => {
    const max = Math.max(...(metrics?.top_countries?.map((item) => Number(item.total)) || [0]));
    return max || 1;
  }, [metrics?.top_countries]);

  const topCityMax = useMemo(() => {
    const max = Math.max(...(metrics?.top_cities?.map((item) => Number(item.total)) || [0]));
    return max || 1;
  }, [metrics?.top_cities]);

  const topTrafficSourceMax = useMemo(() => {
    const max = Math.max(...(metrics?.top_traffic_sources?.map((item) => Number(item.total)) || [0]));
    return max || 1;
  }, [metrics?.top_traffic_sources]);

  const deviceBreakdownMax = useMemo(() => {
    const max = Math.max(...(metrics?.device_breakdown?.map((item) => Number(item.total)) || [0]));
    return max || 1;
  }, [metrics?.device_breakdown]);

  const browserBreakdownMax = useMemo(() => {
    const max = Math.max(...(metrics?.browser_breakdown?.map((item) => Number(item.total)) || [0]));
    return max || 1;
  }, [metrics?.browser_breakdown]);

  const hourMax = useMemo(() => {
    const max = Math.max(...(metrics?.access_by_hour?.map((item) => Number(item.total)) || [0]));
    return max || 1;
  }, [metrics?.access_by_hour]);

  const recurrenceMax = useMemo(() => {
    const max = Math.max(...(metrics?.recurrence_buckets?.map((item) => Number(item.total)) || [0]));
    return max || 1;
  }, [metrics?.recurrence_buckets]);

  const updatedAt = useMemo(() => {
    if (!metrics?.updated_at) return '-';
    return new Date(metrics.updated_at).toLocaleString('pt-BR');
  }, [metrics?.updated_at]);

  const statCards = [
    {
      title: 'Visitantes agora (5 min)',
      value: formatNumber(metrics?.online_users),
      icon: SignalIcon,
      accent: 'from-slate-900 to-slate-700',
    },
    {
      title: 'Páginas vistas (24h)',
      value: formatNumber(metrics?.page_views_24h),
      icon: EyeIcon,
      accent: 'from-slate-800 to-slate-600',
    },
    {
      title: 'Visitantes novos (7 dias)',
      value: formatNumber(metrics?.new_visitors_7d),
      icon: UsersIcon,
      accent: 'from-slate-700 to-slate-500',
    },
    {
      title: 'Visitantes que voltaram (7 dias)',
      value: formatNumber(metrics?.returning_visitors_7d),
      icon: UsersIcon,
      accent: 'from-slate-700 to-slate-600',
    },
  ];

  return (
      <div className="mx-auto max-w-7xl space-y-6 px-3 pb-8 sm:px-6 lg:px-8">
        <section className="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm">
          <div className="flex flex-wrap items-center justify-between gap-3">
            <div>
              <p className="text-xs font-semibold uppercase tracking-wide text-slate-500">Resumo</p>
              <h3 className="mt-1 text-lg font-semibold text-slate-800">Visitas e contatos do site</h3>
            </div>
            <button
              type="button"
              onClick={refreshMetrics}
              className="inline-flex items-center gap-2 rounded-lg border border-slate-200 bg-white px-3 py-2 text-sm font-medium text-slate-700 transition hover:bg-slate-100"
            >
              <ArrowPathIcon className={`h-4 w-4 ${isRefreshing ? 'animate-spin' : ''}`} />
              Atualizar
            </button>
          </div>
          <p className="mt-2 text-xs text-slate-500">Atualizado em {updatedAt}</p>
          {refreshFailed && <p className="mt-2 text-xs text-red-700">Não foi possível atualizar. Os últimos dados continuam na tela.</p>}
        </section>

        <section className="grid grid-cols-1 gap-4 md:grid-cols-2 xl:grid-cols-4">
          {statCards.map((card) => {
            const Icon = card.icon;

            return (
              <div key={card.title} className="overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm">
                <div className={`bg-gradient-to-r ${card.accent} px-5 py-4`}>
                  <div className="flex items-center justify-between">
                    <p className="text-xs font-semibold uppercase tracking-wide text-slate-200">{card.title}</p>
                    <Icon className="h-5 w-5 text-white" />
                  </div>
                </div>
                <div className="px-5 py-4">
                  <p className="text-3xl font-bold text-slate-900">{card.value}</p>
                </div>
              </div>
            );
          })}
        </section>

        <section className="grid grid-cols-1 gap-4 lg:grid-cols-2">
          <div className="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm">
            <div className="mb-4 flex items-center justify-between">
              <h3 className="text-lg font-semibold text-slate-800">Integrações</h3>
              <BoltIcon className="h-5 w-5 text-slate-400" />
            </div>
            <div className="grid grid-cols-1 gap-3 sm:grid-cols-3">
              <div className="rounded-xl border border-slate-200 bg-slate-50 p-4">
                <div className="flex items-center justify-between">
                  <p className="text-xs font-semibold uppercase tracking-wide text-slate-500">Google Analytics</p>
                  <ChartBarIcon className="h-4 w-4 text-slate-500" />
                </div>
                <p className={`mt-2 text-base font-semibold ${tracking?.ga_enabled ? 'text-emerald-600' : 'text-slate-500'}`}>
                  {tracking?.ga_enabled ? 'Ligado' : 'Desligado'}
                </p>
              </div>
              <div className="rounded-xl border border-slate-200 bg-slate-50 p-4">
                <div className="flex items-center justify-between">
                  <p className="text-xs font-semibold uppercase tracking-wide text-slate-500">Pixel do Facebook</p>
                  <BoltIcon className="h-4 w-4 text-slate-500" />
                </div>
                <p className={`mt-2 text-base font-semibold ${tracking?.meta_enabled ? 'text-emerald-600' : 'text-slate-500'}`}>
                  {tracking?.meta_enabled ? 'Ligado' : 'Desligado'}
                </p>
              </div>
              <div className="rounded-xl border border-slate-200 bg-slate-50 p-4">
                <div className="flex items-center justify-between">
                  <p className="text-xs font-semibold uppercase tracking-wide text-slate-500">Envio ao Facebook</p>
                  <BoltIcon className="h-4 w-4 text-slate-500" />
                </div>
                <p className={`mt-2 text-base font-semibold ${tracking?.meta_capi_enabled ? 'text-emerald-600' : 'text-slate-500'}`}>
                  {tracking?.meta_capi_enabled ? 'Ligado' : 'Desligado'}
                </p>
                <p className="mt-1 text-xs text-slate-500">
                  24h: {formatNumber(metrics?.meta_capi_deliveries_24h?.sent)} enviados · {formatNumber(metrics?.meta_capi_deliveries_24h?.retrying)} em nova tentativa · {formatNumber(metrics?.meta_capi_deliveries_24h?.failed)} com falha
                </p>
              </div>
            </div>

            <div className="mt-3 grid grid-cols-1 gap-3 sm:grid-cols-2">
              <div className="rounded-xl border border-slate-200 bg-slate-50 p-4">
                <div className="flex items-center justify-between">
                  <p className="text-xs font-semibold uppercase tracking-wide text-slate-500">Cliques no WhatsApp (24h)</p>
                  <ChatBubbleLeftRightIcon className="h-4 w-4 text-slate-500" />
                </div>
                <p className="mt-2 text-2xl font-bold text-slate-900">{formatNumber(metrics?.whatsapp_clicks_24h)}</p>
              </div>
              <div className="rounded-xl border border-slate-200 bg-slate-50 p-4">
                <div className="flex items-center justify-between">
                  <p className="text-xs font-semibold uppercase tracking-wide text-slate-500">Cliques no WhatsApp (30 dias)</p>
                  <ChatBubbleLeftRightIcon className="h-4 w-4 text-slate-500" />
                </div>
                <p className="mt-2 text-2xl font-bold text-slate-900">{formatNumber(metrics?.whatsapp_clicks_30d)}</p>
              </div>
            </div>
          </div>

          <div className="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm">
            <div className="mb-4 flex items-center justify-between">
              <h3 className="text-lg font-semibold text-slate-800">Páginas mais vistas (24h)</h3>
              <GlobeAltIcon className="h-5 w-5 text-slate-400" />
            </div>

            <div className="space-y-3">
              {(metrics?.top_pages || []).length === 0 && (
                <p className="rounded-lg bg-slate-50 p-3 text-sm text-slate-500">Nenhuma página vista ainda.</p>
              )}

              {(metrics?.top_pages || []).map((item) => {
                const visits = Number(item.visits || 0);
                const width = `${Math.max((visits / topPageMax) * 100, 4)}%`;

                return (
                  <div key={`${item.page_path}-${visits}`}>
                    <div className="mb-1 flex items-center justify-between gap-2">
                      <p className="truncate text-sm font-medium text-slate-700">{item.page_path || '-'}</p>
                      <span className="text-xs font-semibold text-slate-500">{formatNumber(visits)}</span>
                    </div>
                    <div className="h-2 rounded-full bg-slate-100/90">
                      <div className="h-full rounded-full bg-gradient-to-r from-slate-900 to-slate-700" style={{ width }} />
                    </div>
                  </div>
                );
              })}
            </div>
          </div>
        </section>

        <section className="grid grid-cols-1 gap-4 lg:grid-cols-2">
          <div className="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm">
            <div className="mb-4 flex items-center justify-between">
              <h3 className="text-lg font-semibold text-slate-800">De onde vieram (7 dias)</h3>
              <GlobeAltIcon className="h-5 w-5 text-slate-400" />
            </div>

            <div className="space-y-3">
              {(metrics?.top_traffic_sources || []).length === 0 && (
                <p className="rounded-lg bg-slate-50 p-3 text-sm text-slate-500">Nenhuma origem registrada ainda.</p>
              )}

              {(metrics?.top_traffic_sources || []).map((item) => {
                const total = Number(item.total || 0);
                const width = `${Math.max((total / topTrafficSourceMax) * 100, 4)}%`;

                return (
                  <div key={`${item.traffic_source}-${total}`}>
                    <div className="mb-1 flex items-center justify-between gap-2">
                      <p className="truncate text-sm font-medium text-slate-700">{translate(item.traffic_source)}</p>
                      <span className="text-xs font-semibold text-slate-500">{formatNumber(total)}</span>
                    </div>
                    <div className="h-2 rounded-full bg-slate-100/90">
                      <div className="h-full rounded-full bg-gradient-to-r from-slate-900 to-slate-600" style={{ width }} />
                    </div>
                  </div>
                );
              })}
            </div>
          </div>

          <div className="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm">
            <div className="mb-4 flex items-center justify-between">
              <h3 className="text-lg font-semibold text-slate-800">Aparelhos (7 dias)</h3>
              <UsersIcon className="h-5 w-5 text-slate-400" />
            </div>

            <div className="space-y-3">
              {(metrics?.device_breakdown || []).length === 0 && (
                <p className="rounded-lg bg-slate-50 p-3 text-sm text-slate-500">Nenhum aparelho registrado ainda.</p>
              )}

              {(metrics?.device_breakdown || []).map((item) => {
                const total = Number(item.total || 0);
                const width = `${Math.max((total / deviceBreakdownMax) * 100, 4)}%`;

                return (
                  <div key={`${item.label}-${total}`}>
                    <div className="mb-1 flex items-center justify-between gap-2">
                      <p className="truncate text-sm font-medium text-slate-700">{translate(item.label)}</p>
                      <span className="text-xs font-semibold text-slate-500">{formatNumber(total)}</span>
                    </div>
                    <div className="h-2 rounded-full bg-slate-100/90">
                      <div className="h-full rounded-full bg-gradient-to-r from-slate-800 to-slate-500" style={{ width }} />
                    </div>
                  </div>
                );
              })}
            </div>
          </div>
        </section>

        <section className="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm">
          <div className="mb-4 flex items-center justify-between">
            <h3 className="text-lg font-semibold text-slate-800">Navegadores (7 dias)</h3>
            <ChartBarIcon className="h-5 w-5 text-slate-400" />
          </div>

          <div className="grid grid-cols-1 gap-3 sm:grid-cols-2 lg:grid-cols-4">
            {(metrics?.browser_breakdown || []).length === 0 && (
              <p className="rounded-lg bg-slate-50 p-3 text-sm text-slate-500">Nenhum navegador registrado ainda.</p>
            )}

            {(metrics?.browser_breakdown || []).map((item) => {
              const total = Number(item.total || 0);
              const width = `${Math.max((total / browserBreakdownMax) * 100, 4)}%`;

              return (
                <div key={`${item.label}-${total}`} className="rounded-xl border border-slate-200 bg-slate-50 p-4">
                  <p className="text-sm font-semibold text-slate-700">{translate(item.label)}</p>
                  <p className="mt-1 text-lg font-bold text-slate-900">{formatNumber(total)}</p>
                  <div className="mt-2 h-1.5 rounded-full bg-slate-100">
                    <div className="h-full rounded-full bg-slate-700" style={{ width }} />
                  </div>
                </div>
              );
            })}
          </div>
        </section>

        <section className="grid grid-cols-1 gap-4 lg:grid-cols-2">
          <div className="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm">
            <div className="mb-4 flex items-center justify-between">
              <h3 className="text-lg font-semibold text-slate-800">Ações mais comuns (24h)</h3>
              <ChartBarIcon className="h-5 w-5 text-slate-400" />
            </div>

            <div className="space-y-3">
              {(metrics?.top_events || []).length === 0 && (
                <p className="rounded-lg bg-slate-50 p-3 text-sm text-slate-500">Nenhuma ação registrada ainda.</p>
              )}

              {(metrics?.top_events || []).map((item) => {
                const total = Number(item.total || 0);
                const width = `${Math.max((total / topEventMax) * 100, 4)}%`;

                return (
                  <div key={`${item.event_name}-${total}`}>
                    <div className="mb-1 flex items-center justify-between gap-2">
                      <p className="truncate text-sm font-medium text-slate-700">{translate(item.event_name)}</p>
                      <span className="text-xs font-semibold text-slate-500">{formatNumber(total)}</span>
                    </div>
                    <div className="h-2 rounded-full bg-slate-100/90">
                      <div className="h-full rounded-full bg-gradient-to-r from-slate-700 to-slate-500" style={{ width }} />
                    </div>
                  </div>
                );
              })}
            </div>
          </div>

          <div className="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm">
            <div className="mb-4 flex items-center justify-between">
              <h3 className="text-lg font-semibold text-slate-800">Países (7 dias)</h3>
              <MapPinIcon className="h-5 w-5 text-slate-400" />
            </div>

            <div className="space-y-3">
              {(metrics?.top_countries || []).length === 0 && (
                <p className="rounded-lg bg-slate-50 p-3 text-sm text-slate-500">Nenhum país registrado ainda.</p>
              )}

              {(metrics?.top_countries || []).map((item) => {
                const total = Number(item.total || 0);
                const width = `${Math.max((total / topCountryMax) * 100, 4)}%`;
                const label = item.country_name || item.country_code || '-';

                return (
                  <div key={`${item.country_code}-${total}`}>
                    <div className="mb-1 flex items-center justify-between gap-2">
                      <p className="truncate text-sm font-medium text-slate-700">{label}</p>
                      <span className="text-xs font-semibold text-slate-500">{formatNumber(total)}</span>
                    </div>
                    <div className="h-2 rounded-full bg-slate-100/90">
                      <div className="h-full rounded-full bg-gradient-to-r from-slate-700 to-slate-500" style={{ width }} />
                    </div>
                  </div>
                );
              })}
            </div>
          </div>
        </section>

        <section className="grid grid-cols-1 gap-4 lg:grid-cols-2">
          <div className="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm">
            <div className="mb-4 flex items-center justify-between">
              <h3 className="text-lg font-semibold text-slate-800">Cidades (7 dias)</h3>
              <GlobeAltIcon className="h-5 w-5 text-slate-400" />
            </div>

            <div className="space-y-3">
              {(metrics?.top_cities || []).length === 0 && (
                <p className="rounded-lg bg-slate-50 p-3 text-sm text-slate-500">Nenhuma cidade registrada ainda.</p>
              )}

              {(metrics?.top_cities || []).map((item) => {
                const total = Number(item.total || 0);
                const width = `${Math.max((total / topCityMax) * 100, 4)}%`;

                return (
                  <div key={`${item.city}-${total}`}>
                    <div className="mb-1 flex items-center justify-between gap-2">
                      <p className="truncate text-sm font-medium text-slate-700">{item.city || '-'}</p>
                      <span className="text-xs font-semibold text-slate-500">{formatNumber(total)}</span>
                    </div>
                    <div className="h-2 rounded-full bg-slate-100/90">
                      <div className="h-full rounded-full bg-gradient-to-r from-slate-900 to-slate-600" style={{ width }} />
                    </div>
                  </div>
                );
              })}
            </div>
          </div>

          <div className="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm">
            <div className="mb-4 flex items-center justify-between">
              <h3 className="text-lg font-semibold text-slate-800">Acessos por hora (24h)</h3>
              <ClockIcon className="h-5 w-5 text-slate-400" />
            </div>

            <div className="space-y-2">
              {(metrics?.access_by_hour || []).map((item) => {
                const total = Number(item.total || 0);
                const width = `${Math.max((total / hourMax) * 100, total > 0 ? 6 : 0)}%`;

                return (
                  <div key={item.hour}>
                    <div className="mb-1 flex items-center justify-between gap-2">
                      <p className="text-xs font-medium text-slate-600">{item.hour}</p>
                      <span className="text-xs font-semibold text-slate-500">{formatNumber(total)}</span>
                    </div>
                    <div className="h-1.5 rounded-full bg-slate-100/90">
                      <div className="h-full rounded-full bg-slate-600" style={{ width }} />
                    </div>
                  </div>
                );
              })}
            </div>
          </div>
        </section>

        <section className="grid grid-cols-1 gap-4 lg:grid-cols-2">
          <div className="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm">
            <div className="mb-4 flex items-center justify-between">
              <h3 className="text-lg font-semibold text-slate-800">Visitas por pessoa (30 dias)</h3>
              <UsersIcon className="h-5 w-5 text-slate-400" />
            </div>

            <div className="space-y-3">
              {(metrics?.recurrence_buckets || []).map((item) => {
                const total = Number(item.total || 0);
                const width = `${Math.max((total / recurrenceMax) * 100, total > 0 ? 6 : 0)}%`;

                return (
                  <div key={item.label}>
                    <div className="mb-1 flex items-center justify-between gap-2">
                      <p className="text-sm font-medium text-slate-700">{item.label}</p>
                      <span className="text-xs font-semibold text-slate-500">{formatNumber(total)}</span>
                    </div>
                    <div className="h-2 rounded-full bg-slate-100/90">
                      <div className="h-full rounded-full bg-gradient-to-r from-slate-800 to-slate-500" style={{ width }} />
                    </div>
                  </div>
                );
              })}
            </div>
          </div>

          <div className="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm">
            <div className="mb-4 flex items-center justify-between">
              <h3 className="text-lg font-semibold text-slate-800">Escolha de cookies (30 dias)</h3>
              <ShieldCheckIcon className="h-5 w-5 text-slate-400" />
            </div>

            <div className="grid grid-cols-1 gap-3 sm:grid-cols-2">
              <div className="rounded-xl border border-slate-200 bg-slate-50 p-4">
                <p className="text-xs font-semibold uppercase tracking-wide text-slate-500">Medição aceita</p>
                <p className="mt-2 text-2xl font-bold text-slate-900">{formatNumber(metrics?.consent_breakdown?.analytics_allowed)}</p>
              </div>
              <div className="rounded-xl border border-slate-200 bg-slate-50 p-4">
                <p className="text-xs font-semibold uppercase tracking-wide text-slate-500">Medição recusada</p>
                <p className="mt-2 text-2xl font-bold text-slate-900">{formatNumber(metrics?.consent_breakdown?.analytics_denied)}</p>
              </div>
              <div className="rounded-xl border border-slate-200 bg-slate-50 p-4">
                <p className="text-xs font-semibold uppercase tracking-wide text-slate-500">Anúncios aceitos</p>
                <p className="mt-2 text-2xl font-bold text-slate-900">{formatNumber(metrics?.consent_breakdown?.marketing_allowed)}</p>
              </div>
              <div className="rounded-xl border border-slate-200 bg-slate-50 p-4">
                <p className="text-xs font-semibold uppercase tracking-wide text-slate-500">Anúncios recusados</p>
                <p className="mt-2 text-2xl font-bold text-slate-900">{formatNumber(metrics?.consent_breakdown?.marketing_denied)}</p>
              </div>
            </div>
          </div>
        </section>

        <section className="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm">
          <div className="mb-4 flex items-center justify-between gap-3">
            <h3 className="text-lg font-semibold text-slate-800">Últimas ações</h3>
            <span className="rounded-lg bg-slate-100 px-2.5 py-1 text-xs font-medium text-slate-600">Atualiza a cada 30 s</span>
          </div>

          <div className="overflow-x-auto">
            <table className="min-w-full divide-y divide-slate-200 text-sm">
              <thead>
                <tr className="text-left text-xs uppercase tracking-wide text-slate-500">
                  <th className="py-2 pr-4">Ação</th>
                  <th className="py-2 pr-4">Página</th>
                  <th className="py-2 pr-4">Idioma</th>
                  <th className="py-2 pr-4">Região</th>
                  <th className="py-2 pr-4">Aparelho</th>
                  <th className="py-2 pr-4">Origem</th>
                  <th className="py-2 pr-4">IP</th>
                  <th className="py-2 pr-4">Quando</th>
                </tr>
              </thead>
              <tbody className="divide-y divide-slate-100">
                {(metrics?.latest_events || []).length === 0 && (
                  <tr><td colSpan={8} className="py-8 text-center text-slate-500">Nenhuma ação registrada ainda.</td></tr>
                )}
                {(metrics?.latest_events || []).map((item, index) => (
                  <tr key={`${item.event_name}-${item.occurred_at}-${index}`}>
                    <td className="py-2 pr-4 font-medium text-slate-700">{translate(item.event_name)}</td>
                    <td className="py-2 pr-4 text-slate-600">{item.page_path || '-'}</td>
                    <td className="py-2 pr-4 text-slate-600">{item.locale || '-'}</td>
                    <td className="py-2 pr-4 text-slate-600">{item.city || item.country_code || '-'}</td>
                    <td className="py-2 pr-4 text-slate-600">{translate(item.device_type || item.browser)}</td>
                    <td className="py-2 pr-4 text-slate-600">{translate(item.traffic_source)}</td>
                    <td className="py-2 pr-4 text-slate-600">{item.ip_address || '-'}</td>
                    <td className="py-2 pr-4 text-slate-600">{new Date(item.occurred_at).toLocaleString('pt-BR')}</td>
                  </tr>
                ))}
              </tbody>
            </table>
          </div>
        </section>
      </div>
  );
}
