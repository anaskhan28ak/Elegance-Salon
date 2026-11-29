export interface BookingCalculationInput {
  basePrice: number;
  requestedDiscountPercent?: number;
  membershipDiscountPercent?: number;
}

export interface BookingCalculationResult {
  basePrice: number;
  discountPercent: number;
  discountAmount: number;
  totalAmount: number;
}

export function clampDiscountPercent(value: number): number {
  if (!Number.isFinite(value) || Number.isNaN(value)) return 0;
  return Math.max(0, Math.min(100, Number(value.toFixed(2))));
}

export function calculateBookingTotals(input: BookingCalculationInput): BookingCalculationResult {
  const basePrice = Math.max(0, Number.isFinite(input.basePrice) ? Number(input.basePrice) : 0);
  const requested = clampDiscountPercent(input.requestedDiscountPercent ?? 0);
  const membership = clampDiscountPercent(input.membershipDiscountPercent ?? 0);
  const discountPercent = Math.max(requested, membership);
  const discountAmount = Number(((basePrice * discountPercent) / 100).toFixed(2));
  const totalAmount = Number(Math.max(0, basePrice - discountAmount).toFixed(2));
  return {
    basePrice: Number(basePrice.toFixed(2)),
    discountPercent,
    discountAmount,
    totalAmount,
  };
}

export function isValidEmailAddress(email: string): boolean {
  return /^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(email.trim());
}

export function isDateNotInPast(dateStr: string, todayIso?: string): boolean {
  if (!/^\d{4}-\d{2}-\d{2}$/.test(dateStr)) return false;
  const today = todayIso || new Date().toISOString().slice(0, 10);
  return dateStr >= today;
}
