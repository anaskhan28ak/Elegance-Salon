import test from 'node:test';
import assert from 'node:assert/strict';
import { createAuthToken, verifyAuthToken } from './auth-token.js';

test('createAuthToken and verifyAuthToken round-trip valid payload', () => {
  const token = createAuthToken({ id: 1, role: 'admin', full_name: 'Admin User' });
  const payload = verifyAuthToken(token);
  assert.ok(payload);
  assert.equal(payload.uid, 1);
  assert.equal(payload.role, 'admin');
  assert.equal(payload.name, 'Admin User');
  assert.ok(payload.exp > Date.now());
});

test('verifyAuthToken rejects tampered or malformed tokens', () => {
  const token = createAuthToken({ id: 2, role: 'user', full_name: 'Ayesha Khan' });
  const tampered = `${token.slice(0, -4)}xxxx`;
  assert.equal(verifyAuthToken(tampered), null);
  assert.equal(verifyAuthToken('not-a-valid-token'), null);
  assert.equal(verifyAuthToken(''), null);
  assert.equal(verifyAuthToken(null), null);
});
