import { useCallback, useRef, useState } from 'react';
import { useRemember } from '@inertiajs/react';
import request from '@/Services/requests';
import { BATCH, missingIds } from '@/helpers/videoList';

/**
 * Vídeos que chegam aos poucos. A página traz todos os ids e os primeiros vídeos; `load` busca os
 * que faltam num trecho. Com `key`, o que já chegou volta junto no "voltar" do navegador; não use em
 * página que muda o próprio endereço, porque o Inertia o desfaz ao guardar o estado.
 */
export default function useVideos(ids, initial, key) {
  const first = Object.fromEntries(initial.map((video) => [video.id, video]));
  const [loaded, setLoaded] = key ? useRemember(first, key) : useState(first);
  const [failed, setFailed] = useState(false);
  const pending = useRef(new Set());

  const load = useCallback(async (from, to) => {
    const wanted = missingIds(ids, from, to, loaded, pending.current).slice(0, BATCH);
    if (!wanted.length) return;

    wanted.forEach((id) => pending.current.add(id));
    try {
      const { data } = await request.get(route('site.videos.batch', wanted.join(',')));
      // O que não voltou saiu do ar depois que a página abriu; null evita pedir de novo.
      const received = Object.fromEntries([...wanted.map((id) => [id, null]), ...data.map((video) => [video.id, video])]);
      setLoaded((current) => ({ ...current, ...received }));
      setFailed(false);
    } catch {
      setFailed(true);
    } finally {
      wanted.forEach((id) => pending.current.delete(id));
    }
  }, [ids, loaded, setLoaded, setFailed]);

  return { loaded, load, failed };
}
