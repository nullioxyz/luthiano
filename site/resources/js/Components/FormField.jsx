import InputError from '@/Components/InputError';
import InputLabel from '@/Components/InputLabel';
import TextArea from '@/Components/TextArea';
import TextInput from '@/Components/TextInput';

/** Campo de texto ligado a um useForm do Inertia. */
export default function FormField({ form, name, label, hint, multiline = false, wide = false, ...props }) {
  const Input = multiline ? TextArea : TextInput;

  return (
    <div className={wide || multiline ? 'sm:col-span-2' : ''}>
      <InputLabel htmlFor={name}>{label}</InputLabel>
      <Input
        id={name}
        name={name}
        value={form.data[name] ?? ''}
        onChange={(event) => form.setData(name, event.target.value)}
        {...props}
      />
      {hint && <p className="mt-1 text-xs text-slate-500">{hint}</p>}
      <InputError message={form.errors[name]} className="mt-2" />
    </div>
  );
}
