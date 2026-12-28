import { useEffect, useRef } from 'react';

const THRESHOLD = 6;

/**
 * Deixa o mouse arrastar uma faixa com rolagem lateral; no toque, o navegador já faz isso.
 * Durante o gesto a faixa ganha `data-arrastando`, para o CSS soltar o encaixe (scroll-snap).
 * `onDrop` recebe quanto o mouse andou e onde a faixa estava, e pode rolar até o ponto final.
 */
export default function useDragScroll(ref, onDrop) {
  const drop = useRef(onDrop);
  drop.current = onDrop;

  useEffect(() => {
    const node = ref.current;
    if (!node) return undefined;

    let start = null;
    let dragged = false;
    let timer = null;
    const settle = () => {
      clearTimeout(timer);
      if (start === null) delete node.dataset.arrastando;
    };
    const down = (event) => {
      dragged = false;
      if (event.pointerType !== 'mouse' || event.button !== 0) return;
      start = { x: event.clientX, left: node.scrollLeft };
    };
    const move = (event) => {
      if (!start) return;
      const distance = event.clientX - start.x;
      if (!dragged && Math.abs(distance) < THRESHOLD) return;
      dragged = true;
      node.dataset.arrastando = '';
      node.scrollLeft = start.left - distance;
    };
    const up = (event) => {
      if (!start) return;
      const { x, left } = start;
      const distance = event.clientX - x;
      start = null;
      if (!dragged) return;
      drop.current?.(distance, left);
      // O encaixe só volta quando a rolagem termina; antes, cortaria o movimento.
      timer = setTimeout(settle, 600);
    };
    // Soltar o mouse em cima de um botão da faixa não conta como clique.
    const click = (event) => {
      if (!dragged) return;
      dragged = false;
      event.preventDefault();
      event.stopPropagation();
    };

    node.addEventListener('pointerdown', down);
    node.addEventListener('scrollend', settle);
    node.addEventListener('click', click, true);
    window.addEventListener('pointermove', move);
    window.addEventListener('pointerup', up);
    window.addEventListener('pointercancel', up);
    return () => {
      clearTimeout(timer);
      node.removeEventListener('pointerdown', down);
      node.removeEventListener('scrollend', settle);
      node.removeEventListener('click', click, true);
      window.removeEventListener('pointermove', move);
      window.removeEventListener('pointerup', up);
      window.removeEventListener('pointercancel', up);
    };
  }, [ref]);
}
