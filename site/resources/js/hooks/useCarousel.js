import { useEffect, useState } from 'react';
import { nextDelay } from '@/helpers/carousel';

const SWIPE = 45;

const prefersStill = () => window.matchMedia('(prefers-reduced-motion: reduce)').matches;

/**
 * Rodízio de slides. Só o botão de pausa para de vez; trocar à mão apenas adia o próximo avanço.
 * Foco do teclado, aba oculta ou carrossel fora da tela seguram. O mouse em cima não segura: a
 * abertura ocupa quase a tela toda. Com movimento reduzido, começa parado.
 */
export function useCarousel(root, count) {
  const [index, setIndex] = useState(0);
  const [seen, setSeen] = useState(() => new Set([0]));
  const [playing, setPlaying] = useState(() => !prefersStill());
  const [touched, setTouched] = useState(false);
  const [focused, setFocused] = useState(false);
  const [onScreen, setOnScreen] = useState(true);

  const show = (target) => {
    const next = (target + count) % count;
    setIndex(next);
    setSeen((current) => new Set(current).add(next));
  };
  const goTo = (target) => {
    setTouched(true);
    show(target);
  };

  useEffect(() => {
    let visible = true;
    const update = () => setOnScreen(visible && !document.hidden);
    const observer = new IntersectionObserver(([entry]) => {
      visible = entry.isIntersecting;
      update();
    }, { threshold: 0.2 });

    observer.observe(root.current);
    document.addEventListener('visibilitychange', update);
    return () => {
      observer.disconnect();
      document.removeEventListener('visibilitychange', update);
    };
  }, [root]);

  useEffect(() => {
    const delay = nextDelay({ count, playing, focused, onScreen, touched });
    if (delay === null) return undefined;

    const timer = setTimeout(() => {
      setTouched(false);
      show(index + 1);
    }, delay);
    return () => clearTimeout(timer);
  }, [count, index, playing, focused, onScreen, touched]);

  // O gesto usa toque ou mouse; `touch-action: pan-y` deixa a rolagem vertical com o navegador.
  useEffect(() => {
    if (count < 2) return undefined;

    const node = root.current;
    let start = null;
    let dragged = false;
    const down = (event) => {
      start = event.isPrimary && event.button === 0 ? event.clientX : null;
      dragged = false;
    };
    const up = (event) => {
      if (start === null) return;
      const distance = event.clientX - start;
      start = null;
      if (Math.abs(distance) < SWIPE) return;
      dragged = true;
      goTo(index + (distance < 0 ? 1 : -1));
    };
    const cancel = () => { start = null; };
    // Arrastar em cima do botão não pode abrir a peça.
    const click = (event) => {
      if (!dragged) return;
      dragged = false;
      event.preventDefault();
      event.stopPropagation();
    };

    node.addEventListener('pointerdown', down);
    window.addEventListener('pointerup', up);
    window.addEventListener('pointercancel', cancel);
    node.addEventListener('click', click, true);
    return () => {
      node.removeEventListener('pointerdown', down);
      window.removeEventListener('pointerup', up);
      window.removeEventListener('pointercancel', cancel);
      node.removeEventListener('click', click, true);
    };
  }, [root, count, index]);

  const handlers = {
    // Só o foco do teclado segura; o do clique ficaria preso no botão.
    onFocus: (event) => event.target.matches(':focus-visible') && setFocused(true),
    onBlur: (event) => !event.currentTarget.contains(event.relatedTarget) && setFocused(false),
    onKeyDown: (event) => {
      if (count < 2) return;
      if (event.key === 'ArrowRight') goTo(index + 1);
      if (event.key === 'ArrowLeft') goTo(index - 1);
    },
  };

  return {
    index,
    playing,
    goTo,
    toggle: () => setPlaying(!playing),
    // A próxima foto já fica carregada; as outras só baixam quando chega a vez delas.
    isLoaded: (slide) => seen.has(slide) || slide === (index + 1) % count,
    handlers,
  };
}
