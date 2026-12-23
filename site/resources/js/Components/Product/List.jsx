import { useCallback } from 'react';
import Table from '@/Components/Product/Table';
import { useReorder } from '@/hooks/useReorder';
import request from '@/Services/requests';

export default function List({ items }) {
  const onSave = useCallback((order) => request.post(route('product.sort'), { order }), []);
  const { items: rows, onDragEnd, direction } = useReorder(items, { onSave });

  return (
    <div className="overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm">
      {rows.length === 0 ? (
        <p className="px-5 py-10 text-center text-sm text-slate-500">Nenhuma peça cadastrada. Toque em Adicionar para criar a primeira.</p>
      ) : (
        <Table items={rows} onDragEnd={onDragEnd} direction={direction} />
      )}
    </div>
  );
}
