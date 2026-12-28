import { Head } from '@inertiajs/react';
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout';
import BackButton from '@/Components/Buttons/BackButton/Index';
import DeleteButton from '@/Components/Buttons/DeleteButton/Index';
import SaveButton from '@/Components/Buttons/SaveButton';
import Form from '@/Components/Institucional/Form';

export default function Edit({ auth, institucional, sections }) {
  return (
    <AuthenticatedLayout user={auth.user} header={<h2 className="text-xl font-semibold text-gray-800">Editar {institucional.title}</h2>}>
      <Head title="Editar conteúdo" />
      <div className="mx-auto max-w-7xl px-3 pb-6 sm:px-6 lg:px-8">
        <div className="mb-6 flex flex-wrap justify-end gap-3">
          <SaveButton />
          {auth.user.role === 'super_admin' && <DeleteButton deleteUrl={route('institucional.delete', institucional.slug)} />}
          <BackButton url={route('institucional.index')} text="Voltar para a lista" />
        </div>
        <Form institucional={institucional} sections={sections} />
      </div>
    </AuthenticatedLayout>
  );
}
