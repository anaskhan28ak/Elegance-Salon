import 'express-session';
import type { GenderTheme, UserRole } from '../db/store.js';

declare module 'express-session' {
  interface SessionData {
    user_id?: number;
    user_name?: string;
    user_role?: UserRole;
    selected_theme?: GenderTheme;
    error?: string;
    success?: string;
    membership_notice?: string;
  }
}
