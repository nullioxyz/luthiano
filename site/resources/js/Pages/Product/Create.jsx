import { Head } from '@inertiajs/react';
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout';
import BackButton from '@/Components/Buttons/BackButton/Index';
import Form from '@/Components/Product/Form';

export default function Create({ auth, categories }) {
  return (
    <AuthenticatedLayout user={auth.user} header={<h2 className="text-xl font-semibold text-gray-800">Nova peça</h2>}>
      <Head title="Nova peça" />
      <div className="mx-auto max-w-7xl px-3 pb-6 sm:px-6 lg:px-8">
        <div className="mb-6 flex flex-wrap justify-end gap-3">
          <BackButton url={route('product.index')} text="Voltar para a lista" />
        </div>
        <Form categories={categories} />
      </div>
    </AuthenticatedLayout>
  );
}
