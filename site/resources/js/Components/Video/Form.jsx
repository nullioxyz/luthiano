import { useState } from 'react';
import { useForm } from '@inertiajs/react';
import { FORM_ID } from '@/Components/Buttons/SaveButton';
import FormCard from '@/Components/FormCard';
import FormCheckbox from '@/Components/FormCheckbox';
import FormField from '@/Components/FormField';
import PrimaryButton from '@/Components/PrimaryButton';
import FileFields from '@/Components/Video/FileFields';
import { focusFirstError } from '@/helpers/form';

export default function Form({ video, maxMb }) {
  const form = useForm({
    title: video?.title ?? '',
    description: video?.description ?? '',
    active: video?.active ?? true,
    file: null,
    cover: null,
  });
  // Porcentagem da redução do vídeo; null quando não há nenhuma em andamento.
  const [preparing, setPreparing] = useState(null);
  const percentage = form.progress?.percentage;

  const submit = (event) => {
    event.preventDefault();
    if (form.processing) return;
    if (preparing !== null) {
      form.setError('file', 'Espere o vídeo terminar de ser preparado e salve de novo.');
      return;
    }
    form.post(video ? route('video.update', video.slug) : route('video.store'), {
      preserveScroll: true,
      forceFormData: true,
      onError: focusFirstError,
    });
  };

  return (
    <form id={FORM_ID} onSubmit={submit} className="space-y-6">
      <FileFields form={form} video={video} maxMb={maxMb} progress={preparing} onProgress={setPreparing} />
      <FormCard title="Texto">
        <FormField form={form} name="title" label="Título" required maxLength={255} wide />
        <FormField form={form} name="description" label="Legenda (opcional)" multiline maxLength={2000} />
        <FormCheckbox form={form} name="active" label="No ar" hint="Desmarque para tirar do site." />
      </FormCard>
      <PrimaryButton disabled={form.processing}>Salvar</PrimaryButton>

      {form.processing && form.data.file && (
        <div role="status" className="fixed inset-x-3 bottom-3 z-50 mx-auto max-w-md rounded-xl border border-slate-200 bg-white p-4 shadow-lg">
          <p className="text-sm font-medium text-slate-700">
            {percentage < 100 ? `Enviando o vídeo: ${Math.round(percentage)}%` : 'Guardando o vídeo. Não feche esta página.'}
          </p>
          <div className="mt-2 h-2 overflow-hidden rounded-full bg-slate-200">
            <div className="h-full bg-slate-900 transition-all" style={{ width: `${percentage ?? 0}%` }} />
          </div>
        </div>
      )}
    </form>
  );
}
