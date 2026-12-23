import { useForm } from '@inertiajs/react';
import FormCard from '@/Components/FormCard';
import FormCheckbox from '@/Components/FormCheckbox';
import FormField from '@/Components/FormField';
import PrimaryButton from '@/Components/PrimaryButton';
import useItemName from '@/hooks/useItemName';

export default function Form({ setting }) {
  const { singular } = useItemName();
  const form = useForm({
    hero_title: setting.hero_title ?? '',
    hero_description: setting.hero_description ?? '',
    whatsapp: setting.whatsapp ?? '',
    instagram: setting.instagram ?? '',
    address: setting.address ?? '',
    business_hours: setting.business_hours ?? '',
    max_installments: setting.max_installments,
    interest_free: setting.interest_free,
    payment_note: setting.payment_note ?? '',
    warranty_months: setting.warranty_months ?? '',
    meta_title: setting.meta_title ?? '',
    meta_description: setting.meta_description ?? '',
  });

  const submit = (event) => {
    event.preventDefault();
    form.post(route('site.setting.update'), { preserveScroll: true });
  };

  return (
    <form onSubmit={submit} className="space-y-6">
      <FormCard title="Abertura da página inicial">
        <FormField form={form} name="hero_title" label="Título" maxLength={150} wide />
        <FormField form={form} name="hero_description" label="Texto breve" multiline />
      </FormCard>
      <FormCard title="Contato">
        <FormField form={form} name="whatsapp" label="WhatsApp" type="tel" hint="Com DDD. Ex.: (67) 99999-9999. O 55 do Brasil entra sozinho." />
        <FormField form={form} name="instagram" label="Instagram" hint="Ex.: @perfil" />
        <FormField form={form} name="address" label="Endereço" multiline />
        <FormField form={form} name="business_hours" label="Horário de funcionamento" multiline />
      </FormCard>
      <FormCard title="Condições padrão" description={`Cada ${singular} pode ter condição própria.`}>
        <FormField form={form} name="max_installments" label="Parcelas" type="number" min="1" max="24" required />
        <FormField form={form} name="warranty_months" label="Garantia (meses)" type="number" min="0" />
        <FormField form={form} name="payment_note" label="Observação de pagamento" maxLength={255} wide />
        <FormCheckbox form={form} name="interest_free" label="Sem juros" />
      </FormCard>
      <FormCard title="Buscadores (SEO)">
        <FormField form={form} name="meta_title" label="Título" maxLength={255} wide />
        <FormField form={form} name="meta_description" label="Descrição" multiline maxLength={500} />
      </FormCard>
      <PrimaryButton disabled={form.processing}>Salvar</PrimaryButton>
    </form>
  );
}
