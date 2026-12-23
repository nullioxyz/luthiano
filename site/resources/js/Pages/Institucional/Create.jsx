import { Head } from '@inertiajs/react';
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout';
import BackButton from '@/Components/Buttons/BackButton/Index';
import SaveButton from '@/Components/Buttons/SaveButton';
import Form from '@/Components/Institucional/Form';

export default function Create({ auth, sections }) {
  return (
    <AuthenticatedLayout user={auth.user} header={<h2 className="text-xl font-semibold text-gray-800">Novo conteúdo</h2>}>
      <Head title="Novo conteúdo" />
      <div className="mx-auto max-w-7xl px-3 pb-6 sm:px-6 lg:px-8">
        <div className="mb-6 flex flex-wrap justify-end gap-3">
          <SaveButton />
          <BackButton url={route('institucional.index')} text="Voltar para a lista" />
        </div>
        <Form sections={sections} />
      </div>
    </AuthenticatedLayout>
  );
}
