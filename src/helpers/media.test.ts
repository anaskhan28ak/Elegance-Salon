import test from 'node:test';
import assert from 'node:assert/strict';
import { repairMediaUrl } from './media.js';

test('repairMediaUrl replaces known 404 Unsplash URLs with local salon assets', () => {
  const hairColor = repairMediaUrl('https://images.unsplash.com/photo-1622286342621-4bd786c24465?w=800');
  assert.equal(hairColor.changed, true);
  assert.equal(hairColor.url, '/assets/images/salon_hair_color_men_1795945036793.jpg');

  const bridal = repairMediaUrl('https://images.unsplash.com/photo-1519419161489-e2c8a87b2f4f?w=800');
  assert.equal(bridal.changed, true);
  assert.equal(bridal.url, '/assets/images/salon_bridal_makeup_1795945035982.jpg');

  const facial = repairMediaUrl('https://images.unsplash.com/photo-1558618666-fcd25c85f2e8?w=800');
  assert.equal(facial.changed, true);
  assert.equal(facial.url, '/assets/images/salon_men_facial_1795945036545.jpg');
});

test('repairMediaUrl fills empty URLs with fallback and preserves healthy URLs', () => {
  const empty = repairMediaUrl('', '/assets/images/hero_men_salon_1795945037809.jpg');
  assert.equal(empty.changed, true);
  assert.equal(empty.url, '/assets/images/hero_men_salon_1795945037809.jpg');

  const healthy = repairMediaUrl('/uploads/custom-look.jpg', '/assets/images/hero_women_salon_1795945037737.jpg');
  assert.equal(healthy.changed, false);
  assert.equal(healthy.url, '/uploads/custom-look.jpg');
});
