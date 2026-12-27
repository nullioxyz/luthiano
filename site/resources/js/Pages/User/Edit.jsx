import { Head } from '@inertiajs/react';
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout';
import BackButton from '@/Components/Buttons/BackButton/Index';
import DeleteButton from '@/Components/Buttons/DeleteButton/Index';
import SaveButton from '@/Components/Buttons/SaveButton';
import Form from '@/Components/User/Form';
import PasswordCard from '@/Components/User/PasswordCard';

export default function Edit({ auth, account, roles, temporaryPassword }) {
  const own = account.id === auth.user.id;

  return (
    <AuthenticatedLayout user={auth.user} header={<h2 className="text-xl font-semibold text-gray-800">Editar {account.name}</h2>}>
      <Head title="Editar conta" />
      <div className="mx-auto max-w-7xl px-3 pb-6 sm:px-6 lg:px-8">
        <div className="mb-6 flex flex-wrap justify-end gap-3">
          <SaveButton />
          {!own && <DeleteButton deleteUrl={route('user.delete', account.id)} text="A pessoa perde o acesso ao painel. O catálogo não muda." />}
          <BackButton url={route('user.index')} text="Voltar para a lista" />
        </div>
        {!own && <PasswordCard account={account} temporaryPassword={temporaryPassword} />}
        <Form account={account} roles={roles} own={own} />
      </div>
    </AuthenticatedLayout>
  );
}
