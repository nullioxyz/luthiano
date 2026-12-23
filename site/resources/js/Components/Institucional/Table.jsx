import TableRow from '@/Components/Institucional/TableRow';
import { Link } from '@inertiajs/react';
import { PencilSquareIcon } from '@heroicons/react/24/solid';

export default function Table({ items, sections }) {

  return (
    <>
      <div className="hidden overflow-x-auto md:block">
        <table className="w-full text-left text-sm text-slate-600">
          <thead className="bg-slate-50 text-xs uppercase tracking-wide text-slate-500">
            <tr>
              <th scope="col" className="px-6 py-3">Seção</th>
              <th scope="col" className="px-6 py-3">Título</th>
              <th scope="col" className="px-6 py-3">Ações</th>
            </tr>
          </thead>
          <tbody>
            {items.map((item) => (
              <TableRow item={item} section={sections[item.section]} key={item.id ?? item.slug} />
            ))}
          </tbody>
        </table>
      </div>

      <div className="divide-y divide-slate-200 md:hidden">
        {items.map((item) => (
          <div key={item.id ?? item.slug} className="space-y-4 p-5">
            <div className="flex items-center justify-between gap-3">
              <p className="text-xs uppercase tracking-wide text-slate-500">{sections[item.section]}</p>
              <Link
                href={route('institucional.edit', item.slug)}
                className="inline-flex h-9 w-9 items-center justify-center rounded-lg border border-slate-300 bg-white text-slate-700"
              >
                <PencilSquareIcon className="h-4 w-4" />
              </Link>
            </div>
            <p className="text-sm font-medium text-slate-800">{item.title}</p>
          </div>
        ))}
      </div>
    </>
  );
}
