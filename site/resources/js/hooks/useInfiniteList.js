import { useEffect, useRef } from 'react';
import { BATCH, loadedCount } from '@/helpers/batches';
import useBatches from '@/hooks/useBatches';

/**
 * Lista que cresce com a rolagem. Coloque `end` no elemento logo depois da lista, enquanto houver
 * `more`; se `failed`, mostre ali um botão que chame `retry`.
 */
export default function useInfiniteList(ids, initial, routeName, key) {
  const { loaded, load, failed } = useBatches(ids, initial, routeName, key);
  const end = useRef(null);
  const count = loadedCount(ids, loaded);
  const more = count < ids.length;

  useEffect(() => {
    if (!more || failed) return undefined;
    // Pede os próximos antes de a pessoa chegar ao fim.
    const observer = new IntersectionObserver(([entry]) => entry.isIntersecting && load(count, count + BATCH), { rootMargin: '900px' });
    observer.observe(end.current);
    return () => observer.disconnect();
  }, [count, failed, load, more]);

  return {
    items: ids.slice(0, count).map((id) => loaded[id]).filter(Boolean),
    more,
    failed,
    end,
    retry: () => load(count, count + BATCH),
  };
}
