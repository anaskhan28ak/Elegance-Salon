import { Router, Request, Response } from 'express';
import {
  db,
  GenderTheme,
  getUserMembership,
  getUserPendingMembership,
  userHasDashboardAccess,
} from '../db/store.js';
import {
  getThemeDetails,
  getBrandName,
  getThemeHighlights,
  getGalleryFilters,
  getThemeCssVars,
  setThemeCookie,
} from '../helpers/theme.js';

const router = Router();

function resolveTheme(req: Request): GenderTheme | null {
  const queryTheme = req.query?.theme;
  const sessTheme = req.session?.selected_theme;
  const cookieTheme = req.cookies?.selected_theme;
  const candidate = queryTheme || sessTheme || cookieTheme || null;
  if (candidate === 'male' || candidate === 'female') return candidate;
  return null;
}

function renderContext(req: Request, activePage: string, selectedTheme: GenderTheme) {
  const themeDetails = getThemeDetails(selectedTheme);
  const cssVars = getThemeCssVars(selectedTheme, themeDetails);
  const error = req.session.error || null;
  const success = req.session.success || null;
  const membershipNotice = req.session.membership_notice || null;
  delete req.session.error;
  delete req.session.success;
  delete req.session.membership_notice;

  const currentUser = req.session.user_id
    ? db.users.find((u) => u.id === req.session.user_id) || null
    : null;
  const activeMembership = req.session.user_id ? getUserMembership(req.session.user_id) : null;
  const siteSettings = {
    salon_name: db.site_settings.get('salon_name') || 'Elegance Salon',
    address: db.site_settings.get('address') || 'ABC Salon, Gulshan-e-Iqbal, Karachi',
    phone: db.site_settings.get('phone') || '+92 300 1234567',
    email: db.site_settings.get('email') || 'info@abcsalon.com',
    weekday_hours: db.site_settings.get('weekday_hours') || 'Monday - Saturday: 10:00 AM - 10:00 PM',
    sunday_hours: db.site_settings.get('sunday_hours') || 'Sunday: 12:00 PM - 8:00 PM',
  };

  return {
    selected_theme: selectedTheme,
    theme_details: themeDetails,
    brand_name: getBrandName(selectedTheme),
    highlights: getThemeHighlights(selectedTheme),
    gallery_filters: getGalleryFilters(selectedTheme),
    css_vars: cssVars,
    active_page: activePage,
    is_logged_in: Boolean(req.session.user_id),
    is_admin: req.session.user_role === 'admin',
    session: req.session,
    current_user: currentUser
      ? {
          full_name: currentUser.full_name,
          email: currentUser.email,
          phone: currentUser.phone || '',
          gender: currentUser.gender,
        }
      : null,
    active_membership: activeMembership,
    site_settings: siteSettings,
    error,
    success,
    membership_notice: membershipNotice,
    current_year: new Date().getFullYear(),
  };
}

function ensureThemeOrRedirect(req: Request, res: Response): GenderTheme | null {
  const theme = resolveTheme(req);
  if (!theme) {
    res.redirect('/frontend/pages/welcome.php');
    return null;
  }
  if (req.query?.theme === 'male' || req.query?.theme === 'female') {
    req.session.selected_theme = theme;
    setThemeCookie(req, res, theme);
  }
  return theme;
}

router.get('/welcome.php', (req: Request, res: Response) => {
  if (req.query.select !== undefined) {
    const theme: GenderTheme = req.query.select === 'male' ? 'male' : 'female';
    req.session.selected_theme = theme;
    setThemeCookie(req, res, theme);
    res.redirect(`/frontend/pages/index.php?theme=${theme}`);
    return;
  }
  res.render('pages/welcome');
});

router.get('/index.php', (req: Request, res: Response) => {
  const theme = ensureThemeOrRedirect(req, res);
  if (!theme) return;
  res.render('pages/index', renderContext(req, 'home', theme));
});

router.get('/services.php', (req: Request, res: Response) => {
  const theme = ensureThemeOrRedirect(req, res);
  if (!theme) return;
  res.render('pages/services', renderContext(req, 'services', theme));
});

router.get('/gallery.php', (req: Request, res: Response) => {
  const theme = ensureThemeOrRedirect(req, res);
  if (!theme) return;
  res.render('pages/gallery', renderContext(req, 'gallery', theme));
});

router.get('/book-appointment.php', (req: Request, res: Response) => {
  const theme = ensureThemeOrRedirect(req, res);
  if (!theme) return;
  const galleryId = req.query.gallery_id ? Number(req.query.gallery_id) : null;
  const galleryItem = galleryId ? db.gallery.find((g) => g.id === galleryId) : null;
  res.render('pages/book-appointment', {
    ...renderContext(req, 'book', theme),
    preselected_gallery_service_id: galleryItem?.service_id || null,
  });
});

router.get('/our-team.php', (req: Request, res: Response) => {
  const theme = ensureThemeOrRedirect(req, res);
  if (!theme) return;
  res.render('pages/our-team', renderContext(req, 'team', theme));
});

router.get('/membership.php', (req: Request, res: Response) => {
  const theme = ensureThemeOrRedirect(req, res);
  if (!theme) return;
  res.render('pages/membership', renderContext(req, 'membership', theme));
});

router.get('/contact.php', (req: Request, res: Response) => {
  const theme = ensureThemeOrRedirect(req, res);
  if (!theme) return;
  res.render('pages/contact', renderContext(req, 'contact', theme));
});

router.get('/login.php', (req: Request, res: Response) => {
  const theme = resolveTheme(req) || 'female';
  res.render('pages/login', renderContext(req, 'login', theme));
});

router.get('/signup.php', (req: Request, res: Response) => {
  const theme = resolveTheme(req) || 'female';
  res.render('pages/signup', renderContext(req, 'signup', theme));
});

router.get('/logout.php', (req: Request, res: Response) => {
  const theme = resolveTheme(req);
  req.session.destroy(() => {
    const q = theme ? `?theme=${theme}&logged_out=1` : '?logged_out=1';
    res.redirect(`/frontend/pages/login.php${q}`);
  });
});

router.get('/profile.php', (req: Request, res: Response) => {
  const theme = ensureThemeOrRedirect(req, res);
  if (!theme) return;
  if (!req.session.user_id) {
    res.redirect('/frontend/pages/login.php');
    return;
  }
  const user = db.users.find((u) => u.id === req.session.user_id);
  if (!user) {
    res.redirect('/frontend/pages/login.php');
    return;
  }
  const avatarBg = theme === 'male' ? 'f5c76a' : 'ff6b8b';
  res.render('pages/profile', {
    ...renderContext(req, 'profile', theme),
    user,
    avatarBg,
  });
});

router.get('/dashboard.php', (req: Request, res: Response) => {
  const theme = ensureThemeOrRedirect(req, res);
  if (!theme) return;
  if (!req.session.user_id) {
    res.redirect('/frontend/pages/login.php');
    return;
  }
  if (req.session.user_role === 'admin') {
    const token = typeof res.locals.auth_token === 'string' ? res.locals.auth_token : '';
    const adminUrl = token ? `/frontend/admin/index.php?_auth=${encodeURIComponent(token)}` : '/frontend/admin/index.php';
    res.redirect(adminUrl);
    return;
  }
  const uid = req.session.user_id;
  if (!userHasDashboardAccess(uid, req.session.user_role)) {
    req.session.membership_notice = 'Customer dashboard is available for active Gold and Platinum members after admin approval.';
    res.redirect('/frontend/pages/membership.php');
    return;
  }

  const membership = getUserMembership(uid);
  const pending = getUserPendingMembership(uid);
  const appointments = db.appointments
    .filter((a) => a.customer_id === uid)
    .map((a) => ({
      ...a,
      service_name: db.services.find((s) => s.id === a.service_id)?.name || 'Service',
      staff_name: db.users.find((u) => u.id === a.staff_id)?.full_name || 'Any Stylist',
    }));

  res.render('pages/dashboard', {
    ...renderContext(req, 'dashboard', theme),
    membership,
    pending,
    appointments,
  });
});

export default router;
