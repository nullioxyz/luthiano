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
import SpecsFields from '@/Components/Product/SpecsFields';
import useItemName from '@/hooks/useItemName';
import { focusFirstError } from '@/helpers/form';

export default function Form({ product, categories, position, total }) {
  const { Singular } = useItemName();
  const form = useForm({
    category_id: product?.category_id ?? '',
    title: product?.title ?? '',
    subtitle: product?.subtitle ?? '',
    brand: product?.brand ?? '',
    type: product?.type ?? '',
    description: product?.description ?? '',
    price: product?.price ?? '',
    specs: product?.specs ?? [],
    badges: (product?.badges ?? []).join(', '),
    max_installments: product?.max_installments ?? '',
    payment_note: product?.payment_note ?? '',
    active: product?.active ?? true,
    featured: product?.featured ?? false,
    sold: Boolean(product?.sold_at),
    position: position ?? '',
    files: [],
  });

  const submit = (event) => {
    event.preventDefault();
    if (form.processing) return;
    form.transform(({ position: wanted, ...data }) => ({
      ...data,
      // Só vai se mudou: a lista pode ter sido reordenada enquanto esta tela estava aberta.
      ...(wanted && Number(wanted) !== position && { position: wanted }),
      badges: data.badges.split(',').map((badge) => badge.trim()).filter(Boolean),
    }));
    form.post(product ? route('product.update', product.slug) : route('product.store'), { preserveScroll: true, onError: focusFirstError });
  };

  return (
    <form id={FORM_ID} onSubmit={submit} className="space-y-6">
      <FormCard title="Situação">
        <FormCheckbox form={form} name="active" label="No ar" hint="Desmarque para tirar do site." />
        <FormCheckbox form={form} name="sold" label="Vendido" hint="Continua no catálogo, com o aviso de vendido." />
        <FormCheckbox form={form} name="featured" label="Destaque" hint="Aparece no carrossel de abertura do site enquanto estiver à venda. Entram até 5, na ordem da lista." />
        {product && (
          <FormField
            form={form}
            name="position"
            label="Posição na lista"
            type="number"
            min="1"
            max={total}
            hint={`De 1 (início) a ${total} (fim). O resto da lista se ajusta sozinho.`}
          />
        )}
      </FormCard>

      <FormCard title={Singular}>
        <FormField form={form} name="title" label="Título" required maxLength={150} />
        <FormField form={form} name="subtitle" label="Subtítulo" maxLength={150} />
        <div>
          <InputLabel>Categoria</InputLabel>
          <SelectDefault
            options={categories}
            selected={form.data.category_id}
            handleCategory={(value) => form.setData('category_id', value)}
          />
          <InputError message={form.errors.category_id} className="mt-2" />
        </div>
        <FormField form={form} name="brand" label="Marca" maxLength={100} />
        <FormField form={form} name="type" label="Tipo" maxLength={60} hint="Ex.: Guitarra, Violão, Pedal" />
        <FormField form={form} name="badges" label="Selos" hint="Separe por vírgula. Ex.: Com case, Vintage" />
        <InputError message={Object.entries(form.errors).find(([key]) => key.startsWith('badges.'))?.[1]} />
        <FormField form={form} name="description" label="Descrição" multiline />
      </FormCard>

      <FormCard title="Preço e pagamento" description="Parcelas e observação em branco usam o padrão das configurações.">
        <FormField form={form} name="price" label="Preço (R$)" type="number" min="0" step="0.01" hint="Em branco, o site mostra “Consulte o valor”." />
        <FormField form={form} name="max_installments" label="Parcelas" type="number" min="1" max="24" />
        <FormField form={form} name="payment_note" label="Observação de pagamento" maxLength={255} wide />
      </FormCard>

      <SpecsFields form={form} />
      <PhotoFields form={form} media={product?.media} slug={product?.slug} removeRoute="product.removeFile" />
      <PrimaryButton disabled={form.processing}>Salvar</PrimaryButton>
    </form>
  );
}
