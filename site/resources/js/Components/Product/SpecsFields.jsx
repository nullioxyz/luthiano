import FormCard from '@/Components/FormCard';
import InputError from '@/Components/InputError';
import SecondaryButton from '@/Components/SecondaryButton';
import TextInput from '@/Components/TextInput';

export default function SpecsFields({ form }) {
  const { specs } = form.data;
  const update = (index, field, value) => form.setData(
    'specs',
    specs.map((spec, position) => (position === index ? { ...spec, [field]: value } : spec)),
  );

  return (
    <FormCard title="Ficha técnica">
      <div className="space-y-4 sm:col-span-2">
        {specs.map((spec, index) => (
          <div key={index}>
            <div className="grid gap-2 sm:grid-cols-[1fr_2fr_auto]">
              <TextInput aria-label="Item" placeholder="Item. Ex.: Corpo" value={spec.label} onChange={(event) => update(index, 'label', event.target.value)} />
              <TextInput aria-label="Valor" placeholder="Valor. Ex.: Alder" value={spec.value} onChange={(event) => update(index, 'value', event.target.value)} />
              <SecondaryButton onClick={() => form.setData('specs', specs.filter((_, position) => position !== index))}>Remover</SecondaryButton>
            </div>
            <InputError message={form.errors[`specs.${index}.label`] || form.errors[`specs.${index}.value`]} className="mt-1" />
          </div>
        ))}
        <SecondaryButton onClick={() => form.setData('specs', [...specs, { label: '', value: '' }])}>Adicionar item</SecondaryButton>
      </div>
    </FormCard>
  );
}
