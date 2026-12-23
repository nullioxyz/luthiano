import { useEffect } from 'react';

/** Revela os cards conforme entram na tela. Sem suporte ou com movimento reduzido, nada fica oculto. */
export function useReveal(ref, key) {
  useEffect(() => {
    if (!('IntersectionObserver' in window) || window.matchMedia('(prefers-reduced-motion: reduce)').matches) return undefined;

    const observer = new IntersectionObserver((entries) => {
      entries.filter((entry) => entry.isIntersecting).forEach(({ target }) => {
        target.classList.add('is-in');
        observer.unobserve(target);
      });
    }, { rootMargin: '0px 0px -5% 0px', threshold: 0.05 });

    ref.current?.querySelectorAll('.card').forEach((card) => {
      card.classList.add('rv');
      observer.observe(card);
    });

    return () => observer.disconnect();
  }, [ref, key]);
}
