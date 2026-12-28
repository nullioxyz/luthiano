import { ArrowLeftIcon, ArrowRightIcon, TrashIcon } from '@heroicons/react/24/solid';
import { fileUrl } from '@/helpers/images';

const buttonClass = 'inline-flex h-11 w-11 items-center justify-center rounded-lg border border-slate-200 bg-white text-slate-600 transition hover:bg-slate-100 disabled:opacity-30';

/** Fotos já enviadas. A ordem muda por botões, que funcionam no toque e em várias linhas. */
export function Gallery({ files, onDelete, onReorder }) {
  const move = (from, to) => {
    const photos = [...files];
    photos.splice(to, 0, ...photos.splice(from, 1));
    onReorder(photos.map(({ id }, index) => ({ id, order_column: index + 1 })), photos);
  };

  return (
    <ul className="mb-5 grid grid-cols-2 gap-4 sm:grid-cols-4">
      {files.map(({ id, uuid, name }, index) => (
        <li key={id}>
          <div className="relative">
            <img className="h-40 w-full rounded-lg bg-slate-100 object-cover" src={fileUrl(uuid, { size: 'xs', format: 'webp' })} alt={name || 'Foto'} />
            {index === 0 && <span className="absolute left-2 top-2 rounded bg-slate-900 px-2 py-0.5 text-xs text-white">Capa</span>}
          </div>
          <div className="mt-2 flex justify-between">
            <button type="button" className={buttonClass} aria-label="Mover foto para antes" disabled={index === 0} onClick={() => move(index, index - 1)}>
              <ArrowLeftIcon className="h-5 w-5" />
            </button>
            <button type="button" className={`${buttonClass} text-red-700`} aria-label="Remover foto" onClick={() => onDelete(id)}>
              <TrashIcon className="h-5 w-5" />
            </button>
            <button type="button" className={buttonClass} aria-label="Mover foto para depois" disabled={index === files.length - 1} onClick={() => move(index, index + 1)}>
              <ArrowRightIcon className="h-5 w-5" />
            </button>
          </div>
        </li>
      ))}
    </ul>
  );
}
