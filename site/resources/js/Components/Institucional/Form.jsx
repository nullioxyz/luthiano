import { useForm } from '@inertiajs/react';
import { FORM_ID } from '@/Components/Buttons/SaveButton';
import FormCard from '@/Components/FormCard';
import FormCheckbox from '@/Components/FormCheckbox';
import FormField from '@/Components/FormField';
import InputError from '@/Components/InputError';
import InputLabel from '@/Components/InputLabel';
import PhotoFields from '@/Components/Files/PhotoFields';
import PrimaryButton from '@/Components/PrimaryButton';
import SelectDefault from '@/Components/SelectDefault';
import { focusFirstError } from '@/helpers/form';

export default function Form({ institucional, sections }) {
  const form = useForm({
    section: institucional?.section ?? '',
    title: institucional?.title ?? '',
    description: institucional?.description ?? '',
    description_secondary: institucional?.description_secondary ?? '',
    order: institucional?.order ?? 0,
    active: institucional?.active ?? true,
    files: [],
  });

  const submit = (event) => {
    event.preventDefault();
    if (form.processing) return;
    form.post(
      institucional ? route('institucional.update', institucional.slug) : route('institucional.store'),
      { preserveScroll: true, onError: focusFirstError },
    );
  };

  return (
    <form id={FORM_ID} onSubmit={submit} className="space-y-6">
      <FormCard title="Conteúdo">
        <div>
          <InputLabel>Seção</InputLabel>
          <SelectDefault
            options={Object.entries(sections).map(([value, label]) => ({ value, label }))}
            selected={form.data.section}
            handleCategory={(value) => form.setData('section', value)}
          />
          <InputError message={form.errors.section} className="mt-2" />
        </div>
        <FormField form={form} name="order" label="Ordem" type="number" min="0" />
        <FormField form={form} name="title" label="Título" required maxLength={255} wide />
        <FormField form={form} name="description" label="Texto" multiline />
        <FormField form={form} name="description_secondary" label="Segundo texto (opcional)" multiline />
        <FormCheckbox form={form} name="active" label="Ativo" hint="Desmarque para esconder do site." />
      </FormCard>
      <PhotoFields form={form} media={institucional?.media} slug={institucional?.slug} removeRoute="institucional.removeFile" />
      <PrimaryButton disabled={form.processing}>Salvar</PrimaryButton>
    </form>
  );
}
