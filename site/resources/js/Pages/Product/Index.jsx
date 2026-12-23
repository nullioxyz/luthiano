import { Head } from '@inertiajs/react';
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout';
import AddButton from '@/Components/Buttons/AddButton/Index';
import List from '@/Components/Product/List';
import Pagination from '@/Components/Pagination/Index';
import useItemName from '@/hooks/useItemName';

export default function Index({ auth, products }) {
  const { Plural } = useItemName();

  return (
    <AuthenticatedLayout user={auth.user} header={<h2 className="text-xl font-semibold text-gray-800">{Plural}</h2>}>
      <Head title={Plural} />
      <div className="mx-auto max-w-7xl px-3 pb-6 sm:px-6 lg:px-8">
        <div className="mb-5 flex justify-end">
          <AddButton url={route('product.create')} />
        </div>
        <List items={products.data} firstPosition={products.from} />
        <Pagination meta={products} links={products.links} />
      </div>
    </AuthenticatedLayout>
  );
}
