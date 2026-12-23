import { useEffect, useMemo, useState } from 'react';
import { Head } from '@inertiajs/react';
import {
  ArrowPathIcon,
  CheckCircleIcon,
  ClockIcon,
  ExclamationTriangleIcon,
  NoSymbolIcon,
  PaperAirplaneIcon,
} from '@heroicons/react/24/outline';

import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout';
import request from '@/Services/requests';

const statusStyles = {
  queued: 'bg-amber-50 text-amber-700 ring-amber-600/20',
  processing: 'bg-blue-50 text-blue-700 ring-blue-600/20',
  sent: 'bg-emerald-50 text-emerald-700 ring-emerald-600/20',
  retrying: 'bg-violet-50 text-violet-700 ring-violet-600/20',
  failed: 'bg-red-50 text-red-700 ring-red-600/20',
  skipped: 'bg-slate-100 text-slate-700 ring-slate-500/20',
};

const statusLabels = {
  queued: 'Na fila',
  processing: 'Enviando',
  sent: 'Enviado',
  retrying: 'Tentando de novo',
  failed: 'Falhou',
  skipped: 'Não enviado',
};

const reasonLabels = {
  capi_disabled_at_processing: 'A integração estava desligada na hora do envio',
};

const eventLabels = {
  Lead: 'Clique no WhatsApp',
  PageView: 'Página vista',
  ViewContent: 'Item visto',
};

function formatDate(value) {
  if (!value) return '-';
  return new Date(value).toLocaleString('pt-BR');
}

function StatusBadge({ status }) {
  return (
    <span className={`inline-flex rounded-md px-2 py-1 text-xs font-medium ring-1 ring-inset ${statusStyles[status] || statusStyles.skipped}`}>
      {statusLabels[status] || status}
    </span>
  );
}

function EmptyRow({ columns, children }) {
  return (
    <tr>
      <td colSpan={columns} className="px-4 py-10 text-center text-sm text-slate-500">
        {children}
      </td>
    </tr>
  );
}

export default function MetaDeliveries({ auth, metaDeliveries: initialMetaDeliveries }) {
  const [metaDeliveries, setMetaDeliveries] = useState(initialMetaDeliveries);
  const [isRefreshing, setIsRefreshing] = useState(false);
  const [refreshError, setRefreshError] = useState(null);

  const refresh = async () => {
    setIsRefreshing(true);
    setRefreshError(null);

    try {
      const response = await request.get(route('meta-deliveries.data'));
      setMetaDeliveries(response.data);
    } catch {
      setRefreshError('Não foi possível atualizar. Os últimos dados continuam na tela.');
    } finally {
      setIsRefreshing(false);
    }
  };

  useEffect(() => {
    const interval = window.setInterval(refresh, 15000);
    return () => window.clearInterval(interval);
  }, []);

  const cards = useMemo(() => [
    { label: 'Cliques no WhatsApp', value: metaDeliveries?.counts?.leads, icon: PaperAirplaneIcon, color: 'text-slate-600' },
    { label: 'Na fila ou enviando', value: (metaDeliveries?.counts?.queued || 0) + (metaDeliveries?.counts?.processing || 0), icon: ClockIcon, color: 'text-blue-600' },
    { label: 'Enviados', value: metaDeliveries?.counts?.sent, icon: CheckCircleIcon, color: 'text-emerald-600' },
    { label: 'Com falha', value: (metaDeliveries?.counts?.retrying || 0) + (metaDeliveries?.counts?.failed || 0), icon: ExclamationTriangleIcon, color: 'text-red-600' },
    { label: 'Não enviados', value: metaDeliveries?.counts?.skipped, icon: NoSymbolIcon, color: 'text-slate-600' },
  ], [metaDeliveries?.counts]);

  return (
    <AuthenticatedLayout
      user={auth.user}
      header={<h2 className="text-xl font-semibold text-slate-800">Eventos do Facebook</h2>}
    >
      <Head title="Eventos do Facebook" />

      <div className="mx-auto max-w-7xl space-y-6 px-3 pb-8 sm:px-6 lg:px-8">
        <section className="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm">
          <div className="flex flex-wrap items-center justify-between gap-3">
            <div>
              <p className="text-xs font-semibold uppercase tracking-wide text-slate-500">Auditoria</p>
              <h3 className="mt-1 text-lg font-semibold text-slate-800">Eventos enviados ao Facebook</h3>
              <p className="mt-1 text-xs text-slate-500">Contadores das últimas 24 horas. Atualizado em {formatDate(metaDeliveries?.updated_at)}</p>
            </div>
            <button
              type="button"
              onClick={refresh}
              disabled={isRefreshing}
              className="inline-flex items-center gap-2 rounded-lg border border-slate-200 bg-white px-3 py-2 text-sm font-medium text-slate-700 transition hover:bg-slate-100 disabled:opacity-60"
            >
              <ArrowPathIcon className={`h-4 w-4 ${isRefreshing ? 'animate-spin' : ''}`} />
              Atualizar
            </button>
          </div>

          {!metaDeliveries?.available && (
            <p className="mt-4 rounded-lg border border-amber-200 bg-amber-50 p-3 text-sm text-amber-800">
              A tabela de eventos não existe. Rode as migrations pendentes.
            </p>
          )}
          {refreshError && (
            <p className="mt-4 rounded-lg border border-red-200 bg-red-50 p-3 text-sm text-red-800">
              {refreshError}
            </p>
          )}
        </section>

        <section className="grid grid-cols-1 gap-4 sm:grid-cols-2 xl:grid-cols-3">
          {cards.map((card) => {
            const Icon = card.icon;
            return (
              <div key={card.label} className="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm">
                <div className="flex items-center justify-between">
                  <p className="text-xs font-semibold uppercase tracking-wide text-slate-500">{card.label}</p>
                  <Icon className={`h-6 w-6 ${card.color}`} />
                </div>
                <p className="mt-3 text-3xl font-bold text-slate-900">{card.value || 0}</p>
              </div>
            );
          })}
        </section>

        <section className="overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm">
          <div className="border-b border-slate-200 px-5 py-4">
            <h3 className="text-lg font-semibold text-slate-800">Últimos eventos</h3>
            <p className="mt-1 text-xs text-slate-500">Os 100 eventos mais recentes.</p>
          </div>
          <div className="overflow-x-auto">
            <table className="min-w-full divide-y divide-slate-200 text-sm">
              <thead className="bg-slate-50 text-left text-xs font-semibold uppercase tracking-wide text-slate-500">
                <tr>
                  <th className="px-4 py-3">Evento</th>
                  <th className="px-4 py-3">Registrado</th>
                  <th className="px-4 py-3">Status</th>
                  <th className="px-4 py-3">Motivo ou erro</th>
                  <th className="px-4 py-3">Tentativas</th>
                  <th className="px-4 py-3">Aceitos</th>
                  <th className="px-4 py-3">Última atividade</th>
                  <th className="px-4 py-3">ID do evento</th>
                </tr>
              </thead>
              <tbody className="divide-y divide-slate-100">
                {(metaDeliveries?.deliveries || []).length === 0 && <EmptyRow columns={8}>Nenhum evento registrado.</EmptyRow>}
                {(metaDeliveries?.deliveries || []).map((delivery) => (
                  <tr key={delivery.id} className="align-top text-slate-700">
                    <td className="px-4 py-3 font-medium">{eventLabels[delivery.event_name] || delivery.event_name}</td>
                    <td className="whitespace-nowrap px-4 py-3">{formatDate(delivery.created_at)}</td>
                    <td className="px-4 py-3"><StatusBadge status={delivery.status} /></td>
                    <td className="max-w-sm px-4 py-3 text-xs leading-5">{reasonLabels[delivery.skip_reason] || delivery.last_error || '-'}</td>
                    <td className="px-4 py-3">{delivery.attempts}</td>
                    <td className="px-4 py-3">{delivery.events_received ?? '-'}</td>
                    <td className="whitespace-nowrap px-4 py-3">{formatDate(delivery.sent_at || delivery.last_attempt_at || delivery.queued_at)}</td>
                    <td className="max-w-[180px] truncate px-4 py-3 font-mono text-xs" title={delivery.event_id}>{delivery.event_id}</td>
                  </tr>
                ))}
              </tbody>
            </table>
          </div>
        </section>
      </div>
    </AuthenticatedLayout>
  );
}
