import { useState } from 'react';
import Swal from 'sweetalert2';
import FormCard from '@/Components/FormCard';
import InputError from '@/Components/InputError';
import Dropfile from '@/Components/Files/Dropfile';
import { Gallery } from '@/Components/Files/Gallery';
import request from '@/Services/requests';

/** Envio, ordenação e remoção de fotos. `removeRoute` recebe (fileId, slug). */
export default function PhotoFields({ form, media = [], slug, removeRoute }) {
  const [existing, setExisting] = useState(media);
  const fileErrors = Object.entries(form.errors).filter(([key]) => key.startsWith('files'));

  const remove = async (fileId) => {
    const { isConfirmed } = await Swal.fire({
      title: 'Remover esta foto?',
      text: 'Não dá para desfazer.',
      icon: 'warning',
      showCancelButton: true,
      confirmButtonColor: '#b91c1c',
      cancelButtonColor: '#475569',
      confirmButtonText: 'Remover',
      cancelButtonText: 'Cancelar',
    });
    if (!isConfirmed) return;

    try {
      await request.delete(route(removeRoute, [fileId, slug]));
      setExisting((photos) => photos.filter((photo) => photo.id !== fileId));
    } catch {
      Swal.fire({ title: 'Não foi possível remover a foto', icon: 'error' });
    }
  };

  const reorder = async (order, photos) => {
    const previous = existing;
    setExisting(photos);

    try {
      await request.post(route('media.sort'), { order });
    } catch {
      setExisting(previous);
      Swal.fire({ title: 'Não foi possível salvar a ordem das fotos', icon: 'error' });
    }
  };

  return (
    <FormCard title="Fotos" description="A primeira foto é a capa. Use as setas para mudar a ordem.">
      <div className="sm:col-span-2">
        {existing.length > 0 && <Gallery files={existing} onDelete={remove} onReorder={reorder} />}
        <Dropfile
          uploadedFiles={form.data.files}
          onUpload={(files) => form.setData('files', [...form.data.files, ...files])}
          onDelete={(index) => form.setData('files', form.data.files.filter((_, position) => position !== index))}
          count={10}
          formats={['jpg', 'jpeg', 'png']}
        />
        {fileErrors.map(([key, message]) => <InputError key={key} message={message} className="mt-2" />)}
      </div>
    </FormCard>
  );
}
