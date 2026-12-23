import { Head } from '@inertiajs/react';
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout';
import AddButton from '@/Components/Buttons/AddButton/Index';
import List from '@/Components/Institucional/List';
import Pagination from '@/Components/Pagination/Index';

export default function Index({ auth, institucionals, sections }) {
  return (
    <AuthenticatedLayout user={auth.user} header={<h2 className="text-xl font-semibold text-gray-800">Conteúdo do site</h2>}>
      <Head title="Conteúdo do site" />
      <div className="mx-auto max-w-7xl px-3 pb-6 sm:px-6 lg:px-8">
        <div className="mb-5 flex justify-end">
          <AddButton url={route('institucional.create')} />
        </div>
        <List items={institucionals.data} sections={sections} />
        <Pagination meta={institucionals} links={institucionals.links} />
      </div>
    </AuthenticatedLayout>
  );
}
