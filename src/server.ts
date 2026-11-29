import 'dotenv/config';
import express from 'express';
import session from 'express-session';
import cookieParser from 'cookie-parser';
import path from 'node:path';
import apiRouter from './routes/api.js';
import pagesRouter from './routes/pages.js';
import adminRouter from './routes/admin.js';
import { initializeDatabase } from './db/store.js';
import { createAuthToken, verifyAuthToken } from './helpers/auth-token.js';

const app = express();
const PORT = Number(process.env.PORT || 3000);
const HOST = '0.0.0.0';

app.set('trust proxy', 1);
app.set('view engine', 'ejs');
app.set('views', path.resolve(process.cwd(), 'src/views'));

app.use(cookieParser());
app.use(express.json({ limit: '5mb' }));
app.use(express.urlencoded({ extended: true, limit: '5mb' }));
app.use(
  session({
    secret: process.env.SESSION_SECRET || 'elegance-salon-dev-secret',
    proxy: true,
    resave: false,
    saveUninitialized: false,
    cookie: {
      httpOnly: true,
      sameSite: 'lax',
      maxAge: 1000 * 60 * 60 * 24 * 7,
    },
  })
);
app.use((req, res, next) => {
  const proto = String(req.get('x-forwarded-proto') || '').split(',')[0].trim().toLowerCase();
  if ((req.secure || proto === 'https') && req.session?.cookie) {
    req.session.cookie.sameSite = 'none';
    req.session.cookie.secure = true;
    (req.session.cookie as unknown as { partitioned?: boolean }).partitioned = true;
  }

  const rawToken =
    (typeof req.query._auth === 'string' && req.query._auth) ||
    req.get('x-auth-token') ||
    (typeof req.body?._auth === 'string' && req.body._auth) ||
    null;

  if (!req.session.user_id && rawToken) {
    const payload = verifyAuthToken(rawToken);
    if (payload) {
      req.session.user_id = payload.uid;
      req.session.user_role = payload.role;
      req.session.user_name = payload.name;
    }
  }

  if (req.session.user_id && req.session.user_role) {
    res.locals.auth_token = createAuthToken({
      id: req.session.user_id,
      role: req.session.user_role,
      full_name: req.session.user_name || 'User',
    });
  } else {
    res.locals.auth_token = '';
  }

  next();
});

app.use('/uploads', express.static(path.resolve(process.cwd(), 'uploads')));
app.use('/assets/images', express.static(path.resolve(process.cwd(), 'src/assets/images'), { maxAge: '7d' }));
app.use('/assets', express.static(path.resolve(process.cwd(), 'public/assets'), { maxAge: '7d' }));

app.use('/backend/api', apiRouter);
app.use('/api', apiRouter);
app.use('/frontend/pages', pagesRouter);
app.use('/frontend/admin', adminRouter);

app.get('/', (_req, res) => {
  res.redirect('/frontend/pages/index.php');
});

app.get('/welcome', (_req, res) => res.redirect('/frontend/pages/welcome.php'));
app.get('/services', (_req, res) => res.redirect('/frontend/pages/services.php'));
app.get('/gallery', (_req, res) => res.redirect('/frontend/pages/gallery.php'));
app.get('/book-appointment', (_req, res) => res.redirect('/frontend/pages/book-appointment.php'));
app.get('/our-team', (_req, res) => res.redirect('/frontend/pages/our-team.php'));
app.get('/membership', (_req, res) => res.redirect('/frontend/pages/membership.php'));
app.get('/contact', (_req, res) => res.redirect('/frontend/pages/contact.php'));
app.get('/login', (_req, res) => res.redirect('/frontend/pages/login.php'));
app.get('/signup', (_req, res) => res.redirect('/frontend/pages/signup.php'));
app.get('/admin', (_req, res) => res.redirect('/frontend/admin/index.php'));

initializeDatabase()
  .catch(() => false)
  .finally(() => {
    app.listen(PORT, HOST, () => {
      console.log(`Elegance Salon running at http://${HOST}:${PORT}`);
    });
  });
