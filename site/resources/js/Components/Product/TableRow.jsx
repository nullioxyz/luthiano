import { forwardRef } from 'react';
import { Link } from '@inertiajs/react';
import { Bars3Icon, PencilSquareIcon, PhotoIcon } from '@heroicons/react/24/solid';
import DeleteButton from '@/Components/Buttons/DeleteButton/Index';
import { formatPrice, productName } from '@/helpers/catalog';
import { fileUrl } from '@/helpers/images';

const TableRow = forwardRef(function TableRow({ item, position, dragProps, dragHandleProps }, ref) {
  const status = [
    item.active ? 'No ar' : 'Fora do ar',
    item.sold_at && 'Vendido',
    item.featured && 'Destaque',
  ].filter(Boolean).join(' · ');

  const cover = item.media?.[0];

  return (
    <tr ref={ref} {...dragProps} className="border-b border-slate-200 bg-white">
      <td className="cursor-grab px-2 py-4 md:px-6" {...dragHandleProps} title="Arraste para ordenar">
        <div className="flex flex-col items-center gap-0.5 md:flex-row md:gap-2">
          <Bars3Icon className="h-5 w-5 text-slate-400" />
          <span className="text-xs tabular-nums text-slate-500">{position}</span>
        </div>
      </td>
      <td className="px-2 py-4 md:px-6 font-medium text-slate-700">
        <Link href={route('product.edit', item.slug)} className="flex items-center gap-3">
          <span className="flex h-14 w-11 shrink-0 items-center justify-center overflow-hidden rounded-md bg-slate-100">
            {cover ? (
              <img
                src={fileUrl(cover.uuid, { size: 'sm', format: 'webp' })}
                alt=""
                loading="lazy"
                draggable={false}
                className="h-full w-full object-cover"
              />
            ) : (
              <PhotoIcon className="h-5 w-5 text-slate-400" />
            )}
          </span>
          <span className="leading-snug">
            {productName(item)}
            <span className="mt-0.5 block text-xs font-normal text-slate-500 md:hidden">{status}</span>
          </span>
        </Link>
      </td>
      <td className="hidden px-2 py-4 md:table-cell md:px-6">{item.category?.title}</td>
      <td className="hidden whitespace-nowrap px-2 py-4 md:table-cell md:px-6">{formatPrice(item.price)}</td>
      <td className="hidden px-2 py-4 md:table-cell md:px-6">{status}</td>
      <td className="px-2 py-4 md:px-6">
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
