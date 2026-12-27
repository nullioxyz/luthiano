import { Head } from '@inertiajs/react';
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout';
import BackButton from '@/Components/Buttons/BackButton/Index';
import DeleteButton from '@/Components/Buttons/DeleteButton/Index';
import SaveButton from '@/Components/Buttons/SaveButton';
import Form from '@/Components/Category/Form';

export default function Edit({ auth, category }) {
  return (
    <AuthenticatedLayout user={auth.user} header={<h2 className="text-xl font-semibold text-gray-800">Editar {category.title}</h2>}>
      <Head title="Editar categoria" />
      <div className="mx-auto max-w-7xl px-3 pb-6 sm:px-6 lg:px-8">
        <div className="mb-6 flex flex-wrap justify-end gap-3">
          <SaveButton />
          <DeleteButton deleteUrl={route('category.delete', category.slug)} />
          <BackButton url={route('category.index')} text="Voltar para a lista" />
        </div>
        <Form category={category} />
      </div>
    </AuthenticatedLayout>
  );
}
