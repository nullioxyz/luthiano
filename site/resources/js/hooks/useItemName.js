import { usePage } from '@inertiajs/react';

const capitalize = (text) => text.charAt(0).toUpperCase() + text.slice(1);

/**
 * Como o painel chama o que está no catálogo, conforme config('site.item').
 * Escreva frases que sirvam para os dois gêneros: "Adicionar peça", e não "Nova peça".
 */
export default function useItemName() {
  const { singular, plural } = usePage().props.itemName;

  return { singular, plural, Singular: capitalize(singular), Plural: capitalize(plural) };
}
