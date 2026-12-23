import { useEffect, useRef, useState } from 'react';
import FormCard from '@/Components/FormCard';
import InputError from '@/Components/InputError';
import InputLabel from '@/Components/InputLabel';
import { fileUrl } from '@/helpers/images';
import { captureFrame } from '@/helpers/video';

const button = 'inline-flex min-h-11 cursor-pointer items-center justify-center rounded-lg border border-slate-300 bg-white px-4 text-sm font-medium text-slate-700 transition hover:bg-slate-100 focus-within:ring-2 focus-within:ring-indigo-500';

/** Endereço temporário de um arquivo escolhido, liberado quando ele muda. */
function useObjectUrl(file) {
  const [url, setUrl] = useState(null);

  useEffect(() => {
    if (!file) {
      setUrl(null);
      return undefined;
    }
    const next = URL.createObjectURL(file);
    setUrl(next);
    return () => URL.revokeObjectURL(next);
  }, [file]);

  return url;
}

function FilePicker({ id, accept, label, onPick }) {
  return (
    <label className={button}>
      {label}
      <input
        id={id}
        type="file"
        accept={accept}
        className="sr-only"
        onChange={(event) => {
          const [file] = event.target.files;
          event.target.value = '';
          if (file) onPick(file);
        }}
      />
    </label>
  );
}

/** Vídeo e capa. A capa sai do próprio vídeo, no navegador, e pode ser trocada. */
export default function FileFields({ form, video, maxMb }) {
  const player = useRef(null);
  const automatic = useRef(false);
  const { file, cover } = form.data;
  const fileUrlPicked = useObjectUrl(file);
  const coverPicked = useObjectUrl(cover);
  const videoSrc = fileUrlPicked ?? (video?.file && fileUrl(video.file.uuid));
  const coverSrc = coverPicked ?? (video?.cover && fileUrl(video.cover.uuid, { size: 'sm' }));

  const pick = (picked) => {
    if (picked.size > maxMb * 1024 * 1024) {
      form.setError('file', `O vídeo pode ter no máximo ${maxMb} MB. Este tem ${Math.ceil(picked.size / 1024 / 1024)} MB.`);
      return;
    }
    form.clearErrors('file', 'cover');
    automatic.current = true;
    form.setData((data) => ({ ...data, file: picked }));
  };

  const useFrame = async () => {
    const image = await captureFrame(player.current);
    if (image) {
      form.clearErrors('cover');
      form.setData((data) => ({ ...data, cover: image }));
    } else {
      form.setError('cover', 'Não foi possível tirar a capa deste vídeo. Envie uma imagem.');
    }
  };

  return (
    <FormCard title="Vídeo" description={`De preferência em pé, como no Reels. MP4 ou MOV, até ${maxMb} MB.`}>
      <div>
        <InputLabel htmlFor="file">Arquivo</InputLabel>
        {videoSrc && (
          <video
            key={videoSrc}
            ref={player}
            src={videoSrc}
            controls
            playsInline
            preload="auto"
            className="mb-3 mt-1 max-h-[420px] w-full rounded-lg bg-black"
            // A primeira imagem costuma sair preta; um segundo depois já há cena.
            onLoadedMetadata={({ target }) => {
              if (automatic.current) target.currentTime = Math.min(1, target.duration / 2);
            }}
            onSeeked={() => {
              if (!automatic.current) return;
              automatic.current = false;
              useFrame();
            }}
          />
        )}
        <div className="flex flex-wrap gap-3">
          <FilePicker id="file" accept="video/mp4,video/quicktime,.mp4,.mov" label={videoSrc ? 'Trocar vídeo' : 'Escolher vídeo'} onPick={pick} />
          {file && <button type="button" className={button} onClick={useFrame}>Usar este momento como capa</button>}
        </div>
        <InputError message={form.errors.file} className="mt-2" />
      </div>

      <div>
        <InputLabel htmlFor="cover">Capa</InputLabel>
        {coverSrc ? (
          <img src={coverSrc} alt="Capa do vídeo" className="mb-3 mt-1 max-h-[420px] rounded-lg bg-slate-100" />
        ) : (
          <p className="mb-3 mt-1 text-xs text-slate-500">Sai do próprio vídeo assim que você escolher o arquivo.</p>
        )}
        <FilePicker id="cover" accept="image/jpeg,image/png" label="Enviar outra imagem" onPick={(image) => form.setData((data) => ({ ...data, cover: image }))} />
        <InputError message={form.errors.cover} className="mt-2" />
      </div>
    </FormCard>
  );
}
