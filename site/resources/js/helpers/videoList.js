/** Mesmo limite do PageController. */
export const BATCH = 12;

/** Ids do trecho [from, to) que ainda não chegaram nem foram pedidos. */
export const missingIds = (ids, from, to, loaded, pending = new Set()) =>
  ids.slice(Math.max(0, from), Math.max(0, to)).filter((id) => !(id in loaded) && !pending.has(id));

/** Se a pessoa chegou ao vídeo pela grade, "voltar" devolve a grade no mesmo ponto. */
export const visit = { fromGrid: false };
