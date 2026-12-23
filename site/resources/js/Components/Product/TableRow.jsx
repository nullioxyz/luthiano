import { forwardRef } from 'react';
import { Link } from '@inertiajs/react';
import { Bars3Icon, PencilSquareIcon } from '@heroicons/react/24/solid';
import DeleteButton from '@/Components/Buttons/DeleteButton/Index';
import { formatPrice, productName } from '@/helpers/catalog';

const TableRow = forwardRef(function TableRow({ item, dragProps, dragHandleProps }, ref) {
  const status = [
    item.active ? 'No ar' : 'Fora do ar',
    item.sold_at && 'Vendida',
    item.featured && 'Destaque',
  ].filter(Boolean).join(' · ');

  return (
    <tr ref={ref} {...dragProps} className="border-b border-slate-200 bg-white">
      <td className="cursor-grab px-3 py-4 md:px-6" {...dragHandleProps} title="Arraste para ordenar">
        <Bars3Icon className="h-5 w-5 text-slate-400" />
      </td>
      <td className="px-3 py-4 md:px-6 font-medium text-slate-700">
        <Link href={route('product.edit', item.slug)}>{productName(item)}</Link>
      </td>
      <td className="hidden px-3 py-4 md:table-cell md:px-6">{item.category?.title}</td>
      <td className="hidden whitespace-nowrap px-3 py-4 md:table-cell md:px-6">{formatPrice(item.price)}</td>
      <td className="px-3 py-4 md:px-6">{status}</td>
      <td className="px-3 py-4 md:px-6">
        <div className="flex gap-2">
          <Link
            href={route('product.edit', item.slug)}
            aria-label="Editar"
            className="inline-flex h-9 w-9 items-center justify-center rounded-lg border border-slate-200 bg-white text-slate-600 transition hover:bg-slate-100"
          >
            <PencilSquareIcon className="h-5 w-5" />
          </Link>
          <DeleteButton compact deleteUrl={route('product.delete', item.slug)} />
        </div>
      </td>
    </tr>
  );
});

export default TableRow;
