import { Head } from '@inertiajs/react';
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout';
import AddButton from '@/Components/Buttons/AddButton/Index';
import List from '@/Components/Video/List';
import Pagination from '@/Components/Pagination/Index';

export default function Index({ auth, videos, title }) {
  return (
    <AuthenticatedLayout user={auth.user} header={<h2 className="text-xl font-semibold text-gray-800">Vídeos</h2>}>
      <Head title="Vídeos" />
      <div className="mx-auto max-w-7xl px-3 pb-6 sm:px-6 lg:px-8">
        <div className="mb-5 flex items-center justify-between gap-4">
          <p className="text-sm text-slate-500">Aparecem na página “{title}”, do mais novo para o mais antigo.</p>
          <AddButton url={route('video.create')} />
        </div>
        <List items={videos.data} />
        <Pagination meta={videos} links={videos.links} />
      </div>
    </AuthenticatedLayout>
  );
}
