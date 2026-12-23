import { Head } from '@inertiajs/react';
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout';
import AddButton from '@/Components/Buttons/AddButton/Index';
import List from '@/Components/Product/List';
import Pagination from '@/Components/Pagination/Index';

export default function Index({ auth, products }) {
  return (
    <AuthenticatedLayout user={auth.user} header={<h2 className="text-xl font-semibold text-gray-800">Peças</h2>}>
      <Head title="Peças" />
      <div className="mx-auto max-w-7xl px-3 pb-6 sm:px-6 lg:px-8">
        <div className="mb-5 flex justify-end">
          <AddButton url={route('product.create')} />
        </div>
        <List items={products.data} />
        <Pagination meta={products} links={products.links} />
      </div>
    </AuthenticatedLayout>
  );
}
