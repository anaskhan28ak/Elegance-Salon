export const BROKEN_IMAGE_REPLACEMENTS: Array<[RegExp, string]> = [
  [/photo-1519419161489-e2c8a87b2f4f/i, '/assets/images/salon_bridal_makeup_1795945035982.jpg'],
  [/photo-1558618666-fcd25c85f2e8/i, '/assets/images/salon_men_facial_1795945036545.jpg'],
  [/photo-1622286342621-4bd786c24465/i, '/assets/images/salon_hair_color_men_1795945036793.jpg'],
];

export function repairMediaUrl(
  url: string | null | undefined,
  fallback = '',
): { url: string; changed: boolean } {
  const val = String(url || '').trim();
  if (!val) {
    return { url: fallback, changed: Boolean(fallback) };
  }
  for (const [pattern, replacement] of BROKEN_IMAGE_REPLACEMENTS) {
    if (pattern.test(val)) {
      return { url: replacement, changed: true };
    }
  }
  return { url: val, changed: false };
}
