import assert from 'node:assert/strict';
import test from 'node:test';
import { INTERVAL, INTERVAL_AFTER_TOUCH, nextDelay } from '../../resources/js/helpers/carousel.js';

const running = { count: 6, playing: true, focused: false, onScreen: true, touched: false };

test('o carrossel avança sozinho a cada 7,5 segundos', () => {
  assert.equal(INTERVAL, 7500);
  assert.equal(nextDelay(running), INTERVAL);
});

test('uma troca à mão só adia o próximo avanço', () => {
  assert.equal(nextDelay({ ...running, touched: true }), INTERVAL_AFTER_TOUCH);
});

test('pausa, foco do teclado, fora da tela ou slide único param o rodízio', () => {
  for (const state of [{ playing: false }, { focused: true }, { onScreen: false }, { count: 1 }]) {
    assert.equal(nextDelay({ ...running, ...state }), null);
  }
});
