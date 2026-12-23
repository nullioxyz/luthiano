import Table from '@/Components/Institucional/Table';

export default function List({ items, sections }) {
    
    return (
        <div className="overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm">
            {items.length === 0 ? (
        <p className="px-5 py-10 text-center text-sm text-slate-500">Nenhum conteúdo cadastrado. Toque em Adicionar para criar o primeiro.</p>
      ) : (
        <Table items={items} sections={sections}/>
      )}
        </div>
    )
}
