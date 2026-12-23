import { Head } from '@inertiajs/react';
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout';
import Form from '@/Components/SiteSetting/Form';

export default function Edit({ auth, setting }) {
  return (
    <AuthenticatedLayout user={auth.user} header={<h2 className="text-xl font-semibold text-gray-800">Configurações</h2>}>
      <Head title="Configurações" />
      <div className="mx-auto max-w-7xl px-3 pb-6 sm:px-6 lg:px-8">
        <Form setting={setting} />
      </div>
    </AuthenticatedLayout>
  );
}
