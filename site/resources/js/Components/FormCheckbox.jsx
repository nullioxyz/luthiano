import Checkbox from '@/Components/Checkbox';

export default function FormCheckbox({ form, name, label, hint }) {
  return (
    <label className="flex min-h-11 items-start gap-3 text-sm text-slate-700">
      <Checkbox className="mt-0.5" checked={form.data[name]} onChange={(event) => form.setData(name, event.target.checked)} />
      <span>
        <span className="font-medium">{label}</span>
        {hint && <span className="block text-xs text-slate-500">{hint}</span>}
      </span>
    </label>
  );
}
