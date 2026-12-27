import { Head, Link, useForm } from '@inertiajs/react';
import FormField from '@/Components/FormField';
import PrimaryButton from '@/Components/PrimaryButton';
import { focusFirstError } from '@/helpers/form';
import GuestLayout from '@/Layouts/GuestLayout';

export default function NewPassword() {
  const form = useForm({ password: '', password_confirmation: '' });

  const submit = (event) => {
    event.preventDefault();
    form.put(route('password.define'), { onError: focusFirstError });
  };

  return (
    <GuestLayout>
      <Head title="Crie a sua senha" />
      <h1 className="text-lg font-semibold text-gray-900">Crie a sua senha</h1>
      <p className="mb-5 mt-1 text-sm text-gray-600">
        Você entrou com uma senha provisória. Escolha a sua para continuar, com pelo menos 8 caracteres.
      </p>
      <form onSubmit={submit} className="space-y-4">
        <FormField form={form} name="password" label="Nova senha" type="password" autoComplete="new-password" className="block w-full" autoFocus />
        <FormField form={form} name="password_confirmation" label="Repita a nova senha" type="password" autoComplete="new-password" className="block w-full" />
        <div className="flex items-center justify-between">
          <Link href={route('logout')} method="post" as="button" className="py-2 text-sm text-gray-600 underline">Sair</Link>
          <PrimaryButton disabled={form.processing}>Salvar e entrar</PrimaryButton>
        </div>
      </form>
    </GuestLayout>
  );
}
