import test from 'node:test';
import assert from 'node:assert/strict';
import {
  calculateBookingTotals,
  clampDiscountPercent,
  isValidEmailAddress,
  isDateNotInPast,
} from './pricing.js';

test('clampDiscountPercent bounds negative, NaN, and >100 inputs', () => {
  assert.equal(clampDiscountPercent(-15), 0);
  assert.equal(clampDiscountPercent(Number.NaN), 0);
  assert.equal(clampDiscountPercent(150), 100);
  assert.equal(clampDiscountPercent(25), 25);
});

test('calculateBookingTotals applies highest valid discount accurately', () => {
  const res = calculateBookingTotals({
    basePrice: 2000,
    requestedDiscountPercent: 10,
    membershipDiscountPercent: 25,
  });
  assert.equal(res.basePrice, 2000);
  assert.equal(res.discountPercent, 25);
  assert.equal(res.discountAmount, 500);
  assert.equal(res.totalAmount, 1500);
});

test('calculateBookingTotals clamps invalid negative prices safely', () => {
  const res = calculateBookingTotals({
    basePrice: -500,
    requestedDiscountPercent: 10,
  });
  assert.equal(res.basePrice, 0);
  assert.equal(res.totalAmount, 0);
});

test('email and appointment date validation work deterministically', () => {
  assert.equal(isValidEmailAddress('admin@elegancesalon.com'), true);
  assert.equal(isValidEmailAddress('bad-email'), false);
  assert.equal(isDateNotInPast('2026-12-01', '2026-11-29'), true);
  assert.equal(isDateNotInPast('2026-11-29', '2026-11-29'), true);
  assert.equal(isDateNotInPast('2026-11-28', '2026-11-29'), false);
  assert.equal(isDateNotInPast('invalid-date', '2026-11-29'), false);
});
