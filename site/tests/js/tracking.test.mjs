import assert from 'node:assert/strict';
import test from 'node:test';

const calls = [];
const eventId = 'fef0d98e-3a8f-4af3-bf5c-f1e9cad53c55';

globalThis.window = {
  trackAnalyticsEvent: (...args) => calls.push(['action', ...args]),
  trackLeadConversion: (...args) => calls.push(['lead', ...args]),
};

const tracking = await import('../../resources/js/helpers/tracking.js');

test('passes the same event ID to the Lead browser event', () => {
  tracking.trackLeadConversion({ content_name: 'Example', ignored: null }, eventId);

  assert.deepEqual(calls.at(-1), [
    'lead',
    { content_name: 'Example' },
    eventId,
  ]);
});

test('normalizes custom event names before sending them to the runtime', () => {
  tracking.trackActionEvent('Photo Opened!!!', { photo: 2 });

  assert.deepEqual(calls.at(-1), [
    'action',
    'photo_opened',
    { photo: 2 },
  ]);
});
