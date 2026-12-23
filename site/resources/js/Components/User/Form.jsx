import { useForm } from '@inertiajs/react';
import { FORM_ID } from '@/Components/Buttons/SaveButton';
import FormCard from '@/Components/FormCard';
import FormField from '@/Components/FormField';
import InputError from '@/Components/InputError';
import InputLabel from '@/Components/InputLabel';
import PrimaryButton from '@/Components/PrimaryButton';
import SelectDefault from '@/Components/SelectDefault';
import { focusFirstError } from '@/helpers/form';

export default function Form({ account, roles, own = false }) {
  const form = useForm({
    name: account?.name ?? '',
    email: account?.email ?? '',
    role: account?.role ?? 'admin',
  });

  const submit = (event) => {
    event.preventDefault();
    if (form.processing) return;
    form.post(account ? route('user.update', account.id) : route('user.store'), { preserveScroll: true, onError: focusFirstError });
  };

  return (
    <form id={FORM_ID} onSubmit={submit} className="space-y-6">
      <FormCard title="Conta">
        <FormField form={form} name="name" label="Nome" required maxLength={255} autoComplete="off" />
        <FormField form={form} name="email" label="E-mail" type="email" required maxLength={255} autoComplete="off" hint="Usado para entrar no painel." />
        {!own && (
          <div>
            <InputLabel>Acesso</InputLabel>
            <SelectDefault options={roles} selected={form.data.role} handleCategory={(value) => form.setData('role', value)} />
            <p className="mt-1 text-xs text-slate-500">Só o suporte técnico cria contas e senhas provisórias.</p>
            <InputError message={form.errors.role} className="mt-2" />
          </div>
        )}
      </FormCard>
      {!account && <p className="text-sm text-slate-500">Ao salvar, aparece uma senha provisória para você enviar à pessoa.</p>}
      <PrimaryButton disabled={form.processing}>Salvar</PrimaryButton>
    </form>
  );
}
