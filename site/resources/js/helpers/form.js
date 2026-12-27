/** Leva a pessoa até o primeiro campo com erro, que pode estar longe do botão Salvar. */
export function focusFirstError(errors) {
  const field = Object.keys(errors).map((name) => document.getElementById(name)).find(Boolean);

  field?.focus({ preventScroll: true });
  field?.scrollIntoView({ block: 'center' });
}
