import { Link } from '@inertiajs/react';
import { PencilSquareIcon, VideoCameraIcon } from '@heroicons/react/24/solid';
import DeleteButton from '@/Components/Buttons/DeleteButton/Index';
import { fileUrl } from '@/helpers/images';

export default function List({ items }) {
  if (items.length === 0) {
    return (
      <p className="rounded-2xl border border-slate-200 bg-white px-5 py-10 text-center text-sm text-slate-500 shadow-sm">
        Nenhum vídeo ainda. A página aparece no menu do site quando o primeiro for publicado.
      </p>
    );
  }

  return (
    <ul className="divide-y divide-slate-200 overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm">
      {items.map((video) => (
        <li key={video.id} className="flex items-center gap-3 px-3 py-3 md:px-6">
          <Link href={route('video.edit', video.slug)} className="flex min-w-0 flex-1 items-center gap-4">
            <span className="flex h-20 w-[45px] shrink-0 items-center justify-center overflow-hidden rounded-md bg-slate-100">
              {video.cover
                ? <img src={fileUrl(video.cover.uuid, { size: 'sm', format: 'webp' })} alt="" loading="lazy" className="h-full w-full object-cover" />
                : <VideoCameraIcon className="h-5 w-5 text-slate-400" />}
            </span>
            <span className="min-w-0">
              <span className="block text-sm font-medium leading-snug text-slate-700">{video.title}</span>
              <span className="block text-xs text-slate-500">{video.active ? 'No ar' : 'Fora do ar'}</span>
            </span>
          </Link>
          <Link
            href={route('video.edit', video.slug)}
            aria-label="Editar"
            className="inline-flex h-9 w-9 shrink-0 items-center justify-center rounded-lg border border-slate-200 bg-white text-slate-600 transition hover:bg-slate-100"
          >
            <PencilSquareIcon className="h-5 w-5" />
          </Link>
          <DeleteButton compact deleteUrl={route('video.delete', video.slug)} />
        </li>
      ))}
    </ul>
  );
}
