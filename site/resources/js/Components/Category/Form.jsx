import { useForm } from '@inertiajs/react';
import { FORM_ID } from '@/Components/Buttons/SaveButton';
import FormCard from '@/Components/FormCard';
import FormCheckbox from '@/Components/FormCheckbox';
import FormField from '@/Components/FormField';
import PrimaryButton from '@/Components/PrimaryButton';
import { focusFirstError } from '@/helpers/form';

export default function Form({ category }) {
  const form = useForm({
    title: category?.title ?? '',
    order: category?.order ?? 0,
    active: category?.active ?? true,
  });

  const submit = (event) => {
    event.preventDefault();
    if (form.processing) return;
    form.post(category ? route('category.update', category.slug) : route('category.store'), { preserveScroll: true, onError: focusFirstError });
  };

  return (
    <form id={FORM_ID} onSubmit={submit} className="space-y-6">
      <FormCard title="Categoria">
        <FormField form={form} name="title" label="Título" required maxLength={100} />
        <FormField form={form} name="order" label="Ordem" type="number" min="0" />
        <FormCheckbox form={form} name="active" label="Ativa" hint="Desmarque para esconder a categoria do site." />
      </FormCard>
      <PrimaryButton disabled={form.processing}>Salvar</PrimaryButton>
    </form>
  );
}
