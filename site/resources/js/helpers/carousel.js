export const INTERVAL = 7500;
/** Depois de uma troca à mão, a pessoa ganha mais tempo antes de o rodízio seguir. */
export const INTERVAL_AFTER_TOUCH = 12000;

/** Milissegundos até o próximo slide, ou null quando o rodízio está parado. */
export const nextDelay = ({ count, playing, focused, onScreen, touched }) => {
  if (count < 2 || !playing || focused || !onScreen) return null;

  return touched ? INTERVAL_AFTER_TOUCH : INTERVAL;
};
