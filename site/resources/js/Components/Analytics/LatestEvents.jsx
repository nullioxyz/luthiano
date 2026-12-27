import { Card } from '@/Components/Analytics/Cards';

const columns = ['Ação', 'Página', 'Região', 'Aparelho', 'Origem', 'IP', 'Quando'];

export default function LatestEvents({ items, translate }) {
  return (
    <Card title="Últimas ações">
      <div className="overflow-x-auto">
        <table className="min-w-full divide-y divide-slate-200 text-sm">
          <thead>
            <tr className="text-left text-xs uppercase tracking-wide text-slate-500">
              {columns.map((column) => <th key={column} scope="col" className="py-2 pr-4">{column}</th>)}
            </tr>
          </thead>
          <tbody className="divide-y divide-slate-100 text-slate-600">
            {items.length === 0 && (
              <tr><td colSpan={columns.length} className="py-8 text-center text-slate-500">Nenhuma ação registrada ainda.</td></tr>
            )}
            {items.map((item, index) => (
              <tr key={`${item.occurred_at}-${index}`}>
                <td className="py-2 pr-4 font-medium text-slate-700">{translate(item.event_name)}</td>
                <td className="py-2 pr-4">{item.page_path || '-'}</td>
                <td className="py-2 pr-4">{item.city || item.country_code || '-'}</td>
                <td className="py-2 pr-4">{translate(item.device_type || item.browser)}</td>
                <td className="py-2 pr-4">{translate(item.traffic_source)}</td>
                <td className="py-2 pr-4">{item.ip_address || '-'}</td>
                <td className="whitespace-nowrap py-2 pr-4">{new Date(item.occurred_at).toLocaleString('pt-BR')}</td>
              </tr>
            ))}
          </tbody>
        </table>
      </div>
    </Card>
  );
}
