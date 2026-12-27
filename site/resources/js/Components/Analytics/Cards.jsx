export const formatNumber = (value) => new Intl.NumberFormat('pt-BR').format(value || 0);

export function Card({ title, icon: Icon, children }) {
  return (
    <section className="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm">
      <div className="mb-4 flex items-center justify-between gap-3">
        <h3 className="text-lg font-semibold text-slate-800">{title}</h3>
        {Icon && <Icon className="h-5 w-5 shrink-0 text-slate-400" />}
      </div>
      {children}
    </section>
  );
}

/** Número em destaque, com texto opcional embaixo. */
export function Stat({ label, value, icon: Icon, tone = 'text-slate-900', children }) {
  return (
    <div className="rounded-xl border border-slate-200 bg-slate-50 p-4">
      <div className="flex items-center justify-between gap-2">
        <p className="text-xs font-semibold uppercase tracking-wide text-slate-500">{label}</p>
        {Icon && <Icon className="h-4 w-4 shrink-0 text-slate-500" />}
      </div>
      <p className={`mt-2 text-2xl font-bold ${tone}`}>{value}</p>
      {children}
    </div>
  );
}

/** Lista de {label, total} com barras proporcionais ao maior valor. */
export function BarList({ title, icon, items = [], empty, translate = (label) => label }) {
  const max = Math.max(1, ...items.map(({ total }) => Number(total)));

  return (
    <Card title={title} icon={icon}>
      <div className="space-y-3">
        {items.length === 0 && <p className="rounded-lg bg-slate-50 p-3 text-sm text-slate-500">{empty}</p>}
        {items.map(({ label, total }) => (
          <div key={label}>
            <div className="mb-1 flex items-center justify-between gap-2">
              <p className="truncate text-sm font-medium text-slate-700">{translate(label)}</p>
              <span className="text-xs font-semibold text-slate-500">{formatNumber(total)}</span>
            </div>
            <div className="h-2 rounded-full bg-slate-100">
              <div className="h-full rounded-full bg-slate-700" style={{ width: total > 0 ? `${Math.max((total / max) * 100, 4)}%` : 0 }} />
            </div>
          </div>
        ))}
      </div>
    </Card>
  );
}
