import { Link } from '@inertiajs/react';
import { PencilSquareIcon } from '@heroicons/react/24/solid';

export default function List({ items, roles }) {
  const label = (value) => roles.find((role) => role.value === value)?.label;

  return (
    <ul className="divide-y divide-slate-200 overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm">
      {items.map((item) => (
        <li key={item.id} className="flex flex-wrap items-center justify-between gap-3 p-5">
          <div className="min-w-0">
            <p className="text-sm font-medium text-slate-800">{item.name}</p>
            <p className="break-all text-sm text-slate-500">{item.email}</p>
            <p className="mt-1 text-xs text-slate-500">
              {label(item.role)}
              {item.must_change_password && <span className="ml-2 rounded-full bg-amber-100 px-2 py-0.5 font-medium text-amber-800">Senha provisória</span>}
            </p>
          </div>
          <Link
            href={route('user.edit', item.id)}
            className="inline-flex min-h-11 items-center gap-2 rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm font-medium text-slate-700"
          >
            <PencilSquareIcon className="h-4 w-4" />
            Editar
          </Link>
        </li>
      ))}
    </ul>
  );
}
