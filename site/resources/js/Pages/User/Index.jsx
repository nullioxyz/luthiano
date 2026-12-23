import { Head } from '@inertiajs/react';
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout';
import AddButton from '@/Components/Buttons/AddButton/Index';
import List from '@/Components/User/List';
import Pagination from '@/Components/Pagination/Index';

export default function Index({ auth, users, roles }) {
  return (
    <AuthenticatedLayout user={auth.user} header={<h2 className="text-xl font-semibold text-gray-800">Contas</h2>}>
      <Head title="Contas" />
      <div className="mx-auto max-w-7xl px-3 pb-6 sm:px-6 lg:px-8">
        <div className="mb-5 flex justify-end">
          <AddButton url={route('user.create')} />
        </div>
        <List items={users.data} roles={roles} />
        <Pagination meta={users} links={users.links} />
      </div>
    </AuthenticatedLayout>
  );
}
