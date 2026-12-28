import { useEffect, useRef, useState } from 'react';
import Icon from '@theme/Components/Icon';
import { productAlt } from '@/helpers/catalog';
import { photoAttrs, photoPlaceholder } from '@/helpers/images';
import useDragScroll from '@/hooks/useDragScroll';

const SWIPE = 45;

const calm = () => window.matchMedia('(prefers-reduced-motion: reduce)').matches;

/** Fotos da peça: a principal corre para os lados e a fileira de miniaturas acompanha. */
export default function Gallery({ product, sold, sizes }) {
  const photos = product.media || [];
  const track = useRef(null);
  const strip = useRef(null);
  const [current, setCurrent] = useState(0);
  // Depois da primeira foto, as vizinhas já baixam; as outras, quando a pessoa chega perto delas.
  const [ready, setReady] = useState(false);
  const [wanted, setWanted] = useState(() => new Set([0]));
  const want = (index) => setWanted((all) => (all.has(index) ? all : new Set(all).add(index)));
  const isLoaded = (index) => wanted.has(index) || (ready && Math.abs(index - current) <= 2);

  const goTo = (index) => {
    const target = Math.max(0, Math.min(photos.length - 1, index));
    const node = track.current;
    const distance = Math.abs(target * node.clientWidth - node.scrollLeft);
    want(target);
    node.scrollTo({
      left: target * node.clientWidth,
      // Para uma foto distante, vai direto, sem passar por todas.
      behavior: calm() || distance > node.clientWidth * 1.5 ? 'instant' : 'smooth',
    });
  };

  const follow = () => {
    const index = Math.round(track.current.scrollLeft / track.current.clientWidth);
    want(index);
    setCurrent(index);
  };

  useDragScroll(track, (distance, startLeft) => {
    const from = Math.round(startLeft / track.current.clientWidth);
    goTo(from + (Math.abs(distance) < SWIPE ? 0 : -Math.sign(distance)));
  });
  useDragScroll(strip);

  useEffect(() => {
    const thumb = strip.current?.children[current];
    if (!thumb) return;
    strip.current.scrollTo({
      left: thumb.offsetLeft - (strip.current.clientWidth - thumb.clientWidth) / 2,
      behavior: calm() ? 'instant' : 'smooth',
    });
  }, [current]);

  if (!photos.length) return null;
  const several = photos.length > 1;

  return (
    <div className={`galeria ${sold ? 'galeria--vendido' : ''}`}>
      <div className="galeria__principal">
        <ul className="galeria__trilho" ref={track} onScroll={follow} aria-label="Fotos da peça">
          {photos.map((photo, index) => (
            <li key={photo.uuid} aria-hidden={index !== current} style={index > 0 ? photoPlaceholder(photo) : undefined}>
              {isLoaded(index) && (
                <img
                  {...photoAttrs(photo, sizes)}
                  alt={index > 0 ? `${productAlt(product)}, foto ${index + 1}` : productAlt(product)}
                  fetchpriority={index === 0 ? 'high' : undefined}
                  draggable="false"
                  onLoad={() => setReady(true)}
                  onError={() => setReady(true)}
                />
              )}
            </li>
          ))}
        </ul>
        {sold && <span className="tag tag--vendido">Vendido</span>}
        {several && (
          <>
            <button className="seta galeria__seta" type="button" aria-label="Foto anterior" disabled={current === 0} onClick={() => goTo(current - 1)}>
              <Icon name="left" />
            </button>
            <button className="seta galeria__seta galeria__seta--proxima" type="button" aria-label="Próxima foto" disabled={current === photos.length - 1} onClick={() => goTo(current + 1)}>
              <Icon name="right" />
            </button>
            <p className="galeria__conta" aria-live="polite"><span className="sr-only">Foto </span>{current + 1} / {photos.length}</p>
          </>
        )}
      </div>
      {several && (
        <ul className="miniaturas" ref={strip}>
          {photos.map((photo, index) => (
            <li key={photo.uuid}>
              <button
                type="button"
                className="mini"
                aria-current={index === current}
                aria-label={`Ver foto ${index + 1} de ${photos.length}`}
                onPointerEnter={() => want(index)}
                onClick={() => goTo(index)}
              >
                <img {...photoAttrs(photo, '62px')} alt="" loading="lazy" draggable="false" />
              </button>
            </li>
          ))}
        </ul>
      )}
    </div>
  );
}
