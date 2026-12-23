import assert from 'node:assert/strict';
import test from 'node:test';
import { compressVideo, isLight, targetSize } from '../../resources/js/helpers/compressVideo.js';
import { loadedCount, missingIds } from '../../resources/js/helpers/batches.js';

test('o lado menor do vídeo cai para 720, em pé ou deitado, sem nunca aumentar', () => {
  assert.deepEqual(targetSize(1080, 1920), { width: 720, height: 1280 });
  assert.deepEqual(targetSize(3840, 2160), { width: 1280, height: 720 });
  assert.deepEqual(targetSize(480, 854), { width: 480, height: 854 });
});

test('só vídeo leve e em H.264 é enviado como veio', () => {
  const video = { codec: 'avc', width: 720, height: 1280, bytes: 10_000_000, seconds: 30 };
  assert.equal(isLight(video), true);
  assert.equal(isLight({ ...video, codec: 'hevc' }), false);
  assert.equal(isLight({ ...video, bytes: 40_000_000 }), false);
  assert.equal(isLight({ ...video, width: 1080, height: 1920 }), false);
});

test('sem suporte do navegador, o arquivo segue como está', async () => {
  const file = {};
  assert.equal(await compressVideo(file), file);
});

test('só pede os vídeos do trecho que ainda não chegaram', () => {
  assert.deepEqual(missingIds([9, 8, 7, 6, 5], -2, 4, { 9: {}, 7: null }, new Set([6])), [8]);
});

test('a lista mostra só o começo contínuo do que já chegou', () => {
  assert.equal(loadedCount([9, 8, 7], { 9: {}, 7: {} }), 1);
  assert.equal(loadedCount([9, 8], { 9: {}, 8: null }), 2);
});
