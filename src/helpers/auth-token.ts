import crypto from 'node:crypto';
import type { UserRole } from '../db/store.js';

const AUTH_SECRET =
  process.env.SESSION_SECRET ||
  crypto.createHash('sha256').update('elegance-salon-token-key-' + process.cwd()).digest('hex');

export interface AuthTokenPayload {
  uid: number;
  role: UserRole;
  name: string;
  exp: number;
}

export function createAuthToken(user: { id: number; role: UserRole; full_name: string }): string {
  const payload: AuthTokenPayload = {
    uid: user.id,
    role: user.role,
    name: user.full_name,
    exp: Date.now() + 1000 * 60 * 60 * 24 * 7,
  };
  const data = Buffer.from(JSON.stringify(payload)).toString('base64url');
  const sig = crypto.createHmac('sha256', AUTH_SECRET).update(data).digest('base64url');
  return `${data}.${sig}`;
}

export function verifyAuthToken(token: string | undefined | null): AuthTokenPayload | null {
  if (!token || typeof token !== 'string') return null;
  const parts = token.split('.');
  if (parts.length !== 2) return null;
  const [data, sig] = parts;
  if (!data || !sig) return null;
  const expected = crypto.createHmac('sha256', AUTH_SECRET).update(data).digest('base64url');
  const a = Buffer.from(sig);
  const b = Buffer.from(expected);
  if (a.length !== b.length || !crypto.timingSafeEqual(a, b)) return null;
  try {
    const payload = JSON.parse(Buffer.from(data, 'base64url').toString('utf8')) as AuthTokenPayload;
    if (!payload.uid || !payload.role || !payload.exp || payload.exp < Date.now()) return null;
    return payload;
  } catch {
    return null;
  }
}
