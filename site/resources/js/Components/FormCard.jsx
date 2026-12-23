export default function FormCard({ title, description, children }) {
  return (
    <section className="overflow-hidden rounded-xl border border-slate-200 bg-white shadow-sm">
      <div className="border-b border-slate-200 bg-slate-50 px-5 py-3.5">
        <h3 className="text-sm font-semibold text-slate-700">{title}</h3>
        {description && <p className="text-xs text-slate-500">{description}</p>}
      </div>
      <div className="grid gap-5 p-5 sm:grid-cols-2 sm:p-7">{children}</div>
    </section>
  );
}
