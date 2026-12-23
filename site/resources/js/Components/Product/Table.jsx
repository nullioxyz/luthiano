import { DragDropContext, Draggable, Droppable } from '@hello-pangea/dnd';
import TableRow from '@/Components/Product/TableRow';
import useItemName from '@/hooks/useItemName';

export default function Table({ items, firstPosition, onDragEnd, direction }) {
  const { Singular } = useItemName();

  return (
    <DragDropContext onDragEnd={onDragEnd}>
      <div className="overflow-x-auto">
        <table className="w-full md:min-w-[680px] text-left text-sm text-slate-600">
          <thead className="bg-slate-50 text-xs uppercase tracking-wide text-slate-500">
            <tr>
              <th scope="col" className="px-2 py-3 md:px-6"><div className="sr-only md:not-sr-only">Ordem</div></th>
              <th scope="col" className="px-2 py-3 md:px-6">{Singular}</th>
              <th scope="col" className="hidden px-2 py-3 md:table-cell md:px-6">Categoria</th>
              <th scope="col" className="hidden px-2 py-3 md:table-cell md:px-6">Preço</th>
              <th scope="col" className="hidden px-2 py-3 md:table-cell md:px-6">Situação</th>
              <th scope="col" className="px-2 py-3 md:px-6">Ações</th>
            </tr>
          </thead>
          <Droppable droppableId="product-table" direction={direction}>
            {(droppable) => (
              <tbody ref={droppable.innerRef} {...droppable.droppableProps}>
                {items.map((item, index) => (
                  <Draggable key={item.id} draggableId={String(item.id)} index={index}>
                    {(draggable) => (
                      <TableRow
                        ref={draggable.innerRef}
                        dragProps={draggable.draggableProps}
                        dragHandleProps={draggable.dragHandleProps}
                        item={item}
                        position={firstPosition + index}
                      />
                    )}
                  </Draggable>
                ))}
                {droppable.placeholder}
              </tbody>
            )}
          </Droppable>
        </table>
      </div>
    </DragDropContext>
  );
}
