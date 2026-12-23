import { Head } from '@inertiajs/react';
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout';
import BackButton from '@/Components/Buttons/BackButton/Index';
import DeleteButton from '@/Components/Buttons/DeleteButton/Index';
import Form from '@/Components/Product/Form';
import useItemName from '@/hooks/useItemName';

export default function Edit({ auth, product, categories }) {
  const { singular } = useItemName();

  return (
    <AuthenticatedLayout user={auth.user} header={<h2 className="text-xl font-semibold text-gray-800">Editar {product.title}</h2>}>
      <Head title={`Editar ${singular}`} />
      <div className="mx-auto max-w-7xl px-3 pb-6 sm:px-6 lg:px-8">
        <div className="mb-6 flex flex-wrap justify-end gap-3">
          <DeleteButton deleteUrl={route('product.delete', product.slug)} />
          <BackButton url={route('product.index')} text="Voltar para a lista" />
        </div>
        <Form product={product} categories={categories} />
      </div>
    </AuthenticatedLayout>
  );
}
