/** Mesmo limite do CatalogController e do PageController. */
export const BATCH = 12;

/** Ids do trecho [from, to) que ainda não chegaram nem foram pedidos. */
export const missingIds = (ids, from, to, loaded, pending = new Set()) =>
  ids.slice(Math.max(0, from), Math.max(0, to)).filter((id) => !(id in loaded) && !pending.has(id));

/** Quantos itens, do começo da lista, já podem aparecer sem deixar buraco. */
export const loadedCount = (ids, loaded) => {
  const missing = ids.findIndex((id) => !(id in loaded));
  return missing === -1 ? ids.length : missing;
};
