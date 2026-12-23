import { useCallback, useRef, useState } from 'react';
import { useRemember } from '@inertiajs/react';
import request from '@/Services/requests';
import { BATCH, missingIds } from '@/helpers/batches';

/**
 * Itens que chegam aos poucos. A página traz todos os ids e os primeiros itens; `load` busca os
 * que faltam num trecho, na rota `routeName`, que recebe os ids. Com `key`, o que já chegou volta junto no "voltar" do navegador; não use em
 * página que muda o próprio endereço, porque o Inertia o desfaz ao guardar o estado.
 */
export default function useBatches(ids, initial, routeName, key) {
  const first = Object.fromEntries(initial.map((item) => [item.id, item]));
  const [loaded, setLoaded] = key ? useRemember(first, key) : useState(first);
  const [failed, setFailed] = useState(false);
  const pending = useRef(new Set());

  const load = useCallback(async (from, to) => {
    const wanted = missingIds(ids, from, to, loaded, pending.current).slice(0, BATCH);
    if (!wanted.length) return;

    wanted.forEach((id) => pending.current.add(id));
    try {
      const { data } = await request.get(route(routeName, wanted.join(',')));
      // O que não voltou saiu do ar depois que a página abriu; null evita pedir de novo.
      const received = Object.fromEntries([...wanted.map((id) => [id, null]), ...data.map((item) => [item.id, item])]);
      setLoaded((current) => ({ ...current, ...received }));
      setFailed(false);
    } catch {
      setFailed(true);
    } finally {
      wanted.forEach((id) => pending.current.delete(id));
    }
  }, [ids, loaded, routeName, setLoaded, setFailed]);

  return { loaded, load, failed };
}
