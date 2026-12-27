import Table from '@/Components/Category/Table';

export default function List({ items }) {

  return (
    <div className="overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm">
      {items.length === 0 ? (
        <p className="px-5 py-10 text-center text-sm text-slate-500">Nenhuma categoria cadastrada. Toque em Adicionar para criar a primeira.</p>
      ) : (
        <Table items={items} />
      )}
    </div>
  )
}
