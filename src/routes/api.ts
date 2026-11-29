import { Router, Request, Response } from 'express';
import fs from 'node:fs';
import path from 'node:path';
import crypto from 'node:crypto';
import multer from 'multer';
import {
  db,
  nextId,
  verifyPassword,
  hashPassword,
  getUserMembership,
  getUserPendingMembership,
  userIsPlatinum,
  userHasDashboardAccess,
  aiFeatureEnabled,
  membershipTierBenefits,
  markDbDirty,
  exportDbSnapshot,
  hydrateDbSnapshot,
} from '../db/store.js';
import { GeminiSalonService } from '../services/gemini.js';
import { setThemeCookie } from '../helpers/theme.js';
import { createAuthToken } from '../helpers/auth-token.js';
import { calculateBookingTotals, isDateNotInPast, isValidEmailAddress } from '../helpers/pricing.js';

const router = Router();

const aiUploadDir = path.resolve(process.cwd(), 'uploads/ai/originals');
const aiGenDir = path.resolve(process.cwd(), 'uploads/ai/generated');
fs.mkdirSync(aiUploadDir, { recursive: true });
fs.mkdirSync(aiGenDir, { recursive: true });

const aiUpload = multer({
  storage: multer.diskStorage({
    destination: (_req, _file, cb) => cb(null, aiUploadDir),
    filename: (req, file, cb) => {
      const uid = req.session?.user_id || 0;
      const ext = path.extname(file.originalname).toLowerCase() || '.jpg';
      cb(null, `orig_${uid}_${Math.floor(Date.now() / 1000)}_${crypto.randomBytes(4).toString('hex')}${ext}`);
    },
  }),
  limits: { fileSize: 10 * 1024 * 1024 },
});

router.get('/services.php', (req: Request, res: Response) => {
  const gender = String(req.query.gender || 'all');
  const categoryId = String(req.query.category_id || 'all');
  const category = String(req.query.category || '').trim();

  let list = db.services.filter((s) => s.is_active === 1);
  if (gender !== 'all') {
    list = list.filter((s) => s.gender_category === gender || s.gender_category === 'unisex');
  }
  if (category !== '' && category !== 'all') {
    const matchedCatIds = db.service_categories.filter((c) => c.name === category).map((c) => c.id);
    list = list.filter((s) => s.category === category || (s.category_id !== null && matchedCatIds.includes(s.category_id)));
  } else if (categoryId !== '' && categoryId !== 'all') {
    const cid = Number(categoryId);
    list = list.filter((s) => s.category_id === cid);
  }

  list = [...list].sort((a, b) => a.name.localeCompare(b.name));
  res.json(list);
});

router.get('/service-categories.php', (req: Request, res: Response) => {
  const gender = String(req.query.gender || 'female');
  const names = new Set<string>();
  const categories: { id: number; name: string; gender: string }[] = [];

  for (const s of db.services) {
    if (s.is_active !== 1 || !s.category) continue;
    if (gender !== 'all' && s.gender_category !== gender && s.gender_category !== 'unisex') continue;
    if (!names.has(s.category)) {
      names.add(s.category);
      categories.push({ id: s.id, name: s.category, gender });
    }
  }
  categories.sort((a, b) => a.name.localeCompare(b.name));
  res.json(categories);
});

router.get('/gallery.php', (req: Request, res: Response) => {
  const gender = String(req.query.gender || 'all');
  const items = db.gallery
    .filter((g) => g.status === 'active')
    .map((g) => {
      const svc = g.service_id ? db.services.find((s) => s.id === g.service_id) : undefined;
      return {
        ...g,
        service_name: svc?.name || null,
        gender_category: svc?.gender_category || null,
      };
    })
    .filter((g) => {
      if (gender === 'all') return true;
      return g.gender_category === gender || g.gender_category === 'unisex' || g.gender_category === null;
    })
    .sort((a, b) => b.is_featured - a.is_featured || b.created_at.localeCompare(a.created_at));

  res.setHeader('Cache-Control', 'no-store, no-cache, must-revalidate, max-age=0');
  res.json(items);
});

router.get('/team.php', (req: Request, res: Response) => {
  const gender = String(req.query.gender || 'all');
  const team = db.team
    .map((t) => {
      const user = db.users.find((u) => u.id === t.user_id);
      if (!user || user.role !== 'stylist' || user.is_active !== 1) return null;
      if (gender === 'male' && user.gender !== 'male') return null;
      if (gender === 'female' && user.gender !== 'female') return null;
      return {
        ...user,
        password: '',
        specialization: t.specialization,
        experience_years: t.experience_years,
      };
    })
    .filter(Boolean);

  res.json(team);
});

router.post('/auth-process.php', (req: Request, res: Response) => {
  const action = String(req.query.action || '');

  if (action === 'login') {
    const email = String(req.body.email || '').trim();
    const password = String(req.body.password || '');

    if (!email || !password) {
      req.session.error = 'Email and password are required.';
      res.redirect('/frontend/pages/login.php');
      return;
    }

    const user = db.users.find((u) => u.email.toLowerCase() === email.toLowerCase());
    if (!user || !verifyPassword(password, user.password)) {
      req.session.error = 'Invalid email or password.';
      res.redirect('/frontend/pages/login.php');
      return;
    }

    if (user.is_active !== 1) {
      req.session.error = 'Your account is disabled. Contact support.';
      res.redirect('/frontend/pages/login.php');
      return;
    }

    req.session.user_id = user.id;
    req.session.user_name = user.full_name;
    req.session.user_role = user.role;

    const token = createAuthToken(user);
    const activeTheme = req.session.selected_theme || req.cookies?.selected_theme || 'female';
    const targetUrl =
      user.role === 'admin'
        ? `/frontend/admin/index.php?_auth=${encodeURIComponent(token)}`
        : `/frontend/pages/index.php?theme=${encodeURIComponent(activeTheme)}&_auth=${encodeURIComponent(token)}`;

    req.session.save(() => {
      res.redirect(targetUrl);
    });
    return;
  }

  if (action === 'signup') {
    const name = String(req.body.full_name || '').trim();
    const email = String(req.body.email || '').trim();
    const rawPassword = String(req.body.password || '');
    const confirmPassword = String(req.body.confirm_password || '');
    const phone = String(req.body.phone || '');
    const gender = (['male', 'female', 'other'].includes(String(req.body.gender)) ? req.body.gender : 'female') as 'male' | 'female' | 'other';

    if (!name || !email) {
      req.session.error = 'Name and email are required.';
      res.redirect('/frontend/pages/signup.php');
      return;
    }
    if (!rawPassword || rawPassword.length < 6) {
      req.session.error = 'Password must be at least 6 characters.';
      res.redirect('/frontend/pages/signup.php');
      return;
    }
    if (confirmPassword && rawPassword !== confirmPassword) {
      req.session.error = 'Passwords do not match.';
      res.redirect('/frontend/pages/signup.php');
      return;
    }
    if (db.users.some((u) => u.email.toLowerCase() === email.toLowerCase())) {
      req.session.error = 'Email already exists.';
      res.redirect('/frontend/pages/signup.php');
      return;
    }

    db.users.push({
      id: nextId(db.users),
      full_name: name,
      email,
      password: hashPassword(rawPassword),
      phone: phone || null,
      gender,
      role: 'user',
      profile_picture: null,
      is_active: 1,
      created_at: new Date().toISOString().slice(0, 19).replace('T', ' '),
    });
    markDbDirty();

    req.session.success = 'Account created successfully. Please login.';
    res.redirect('/frontend/pages/login.php');
    return;
  }

  res.status(400).send('Invalid action.');
});

router.post('/book-appointment.php', (req: Request, res: Response) => {
  if (!req.session.user_id) {
    res.status(401).json({ error: 'Login required' });
    return;
  }

  const serviceId = Number(req.body.service_id);
  const date = String(req.body.date || '').trim();
  const time = String(req.body.time || '').trim();

  if (!serviceId || !date || !time) {
    res.status(422).json({ error: 'Service, date, and time are required' });
    return;
  }
  if (!isDateNotInPast(date)) {
    res.status(422).json({ error: 'Please choose today or a future appointment date.' });
    return;
  }

  const svc = db.services.find((s) => s.id === serviceId && s.is_active === 1);
  if (!svc) {
    res.status(404).json({ error: 'Selected service was not found or is inactive.' });
    return;
  }

  const isAdmin = req.session.user_role === 'admin';
  const allowedStatuses = ['pending', 'confirmed', 'completed', 'cancelled'] as const;
  const reqStatus = String(req.body.status || 'pending');
  const status = (isAdmin && allowedStatuses.includes(reqStatus as any) ? reqStatus : 'pending') as typeof allowedStatuses[number];
  const staffId = req.body.staff_id ? Number(req.body.staff_id) : null;
  const notes = String(req.body.notes || '').trim();
  const source = String(req.body.source || 'website').trim() || 'website';

  const appointmentId = nextId(db.appointments);
  const now = new Date().toISOString().slice(0, 19).replace('T', ' ');
  db.appointments.push({
    id: appointmentId,
    customer_id: req.session.user_id,
    service_id: serviceId,
    staff_id: staffId,
    appointment_date: date,
    appointment_time: time.length === 5 ? `${time}:00` : time,
    status,
    notes,
    booking_source: source,
    created_at: now,
  });

  const activeMembership = getUserMembership(req.session.user_id);
  const totals = calculateBookingTotals({
    basePrice: svc.price,
    requestedDiscountPercent: isAdmin ? Number(req.body.discount || 0) : 0,
    membershipDiscountPercent: activeMembership?.discount_percent || 0,
  });

  if (totals.basePrice > 0) {
    const dateTag = new Date().toISOString().slice(0, 10).replace(/-/g, '');
    const invoice = `INV-${dateTag}-${String(appointmentId).padStart(4, '0')}`;
    const pm = ['cash', 'card', 'online'].includes(String(req.body.payment_method))
      ? (req.body.payment_method as 'cash' | 'card' | 'online')
      : 'cash';
    const ps = isAdmin && ['paid', 'unpaid', 'partial'].includes(String(req.body.payment_status))
      ? (req.body.payment_status as 'paid' | 'unpaid' | 'partial')
      : 'unpaid';
    db.payments.push({
      id: nextId(db.payments),
      user_id: req.session.user_id,
      appointment_id: appointmentId,
      invoice_number: invoice,
      amount: totals.totalAmount,
      discount: totals.discountAmount,
      total_amount: totals.totalAmount,
      payment_method: pm,
      payment_status: ps,
      payment_date: now,
      created_at: now,
    });
  }

  markDbDirty();
  res.json({ message: 'Appointment booked successfully!', total: totals.totalAmount });
});

router.post('/chatbot.php', async (req: Request, res: Response) => {
  const originalMessage = String(req.body?.message || '').trim();
  const theme = String(req.body?.theme || 'female');

  if (!originalMessage) {
    res.status(400).json({ error: 'No message provided' });
    return;
  }

  try {
    const client = new GeminiSalonService();
    const reply = await client.generateChatReply(originalMessage, theme);
    res.json({ reply });
  } catch (err: any) {
    res.status(500).json({ error: err?.message || 'Gemini assistant failed to respond.' });
  }
});

router.get('/membership.php', (_req: Request, res: Response) => {
  const plans = db.membership_plans
    .filter((p) => p.is_active === 1)
    .map((p) => {
      const featureText = p.features || p.benefits || '';
      const features = featureText.split(',').map((s) => s.trim()).filter(Boolean);
      return {
        ...p,
        features: JSON.stringify(features),
        benefits: features.join(', '),
      };
    });
  res.json(plans);
});

router.get('/membership-status.php', (req: Request, res: Response) => {
  if (!req.session.user_id) {
    res.json({
      logged_in: false,
      tier: 'free',
      is_platinum: false,
      can_use_ai: false,
      has_dashboard: false,
    });
    return;
  }

  const userId = req.session.user_id;
  const role = req.session.user_role || 'user';
  const membership = getUserMembership(userId);
  const pending = getUserPendingMembership(userId);
  const tier = membership?.tier || 'free';
  const isPlatinum = userIsPlatinum(userId, role);
  const hasDashboard = userHasDashboardAccess(userId, role);
  const aiEnabled = aiFeatureEnabled();

  res.json({
    logged_in: true,
    tier,
    plan_name: membership?.plan_name || null,
    discount_percent: membership?.discount_percent || 0,
    end_date: membership?.end_date || null,
    is_platinum: isPlatinum,
    has_dashboard: hasDashboard,
    can_use_ai: aiEnabled && isPlatinum,
    ai_enabled: aiEnabled,
    pending_application: pending,
    benefits: membership ? membershipTierBenefits(tier) : [],
    user_name: req.session.user_name || '',
  });
});

router.post('/membership-payment.php', (req: Request, res: Response) => {
  if (!req.session.user_id) {
    res.status(401).json({ error: 'Please login to apply for membership.' });
    return;
  }

  const planId = Number(req.body.plan_id);
  const paymentMethod = String(req.body.payment_method || 'cash').trim();
  if (!planId) {
    res.status(422).json({ error: 'Please select a membership plan.' });
    return;
  }

  const plan = db.membership_plans.find((p) => p.id === planId && p.is_active === 1);
  if (!plan) {
    res.status(404).json({ error: 'Membership plan not found.' });
    return;
  }

  const userId = req.session.user_id;
  const active = getUserMembership(userId);
  if (active && active.plan_id === planId) {
    res.json({
      success: false,
      error: `You already have an active ${active.plan_name} membership.`,
    });
    return;
  }

  const pending = getUserPendingMembership(userId);
  if (pending) {
    res.json({
      success: false,
      error: `You already have a pending application for ${pending.plan_name}. Please wait for admin approval.`,
      pending: true,
    });
    return;
  }

  const id = nextId(db.user_memberships);
  db.user_memberships.push({
    id,
    user_id: userId,
    plan_id: planId,
    start_date: null,
    end_date: null,
    payment_method: paymentMethod,
    payment_status: 'pending',
    status: 'pending',
    admin_note: null,
    approved_at: null,
    created_at: new Date().toISOString().slice(0, 19).replace('T', ' '),
  });
  markDbDirty();

  res.json({
    success: true,
    application_id: id,
    plan_name: plan.name,
    message: `Your membership application for ${plan.name} has been submitted successfully. Admin will review and activate your membership soon.`,
  });
});

router.get('/gallery-user-state.php', (req: Request, res: Response) => {
  if (!req.session.user_id) {
    res.json({ liked: [], saved: [] });
    return;
  }

  const uid = req.session.user_id;
  const liked: number[] = [];
  const saved: number[] = [];
  for (const key of db.gallery_likes) {
    const [u, g] = key.split(':').map(Number);
    if (u === uid) liked.push(g);
  }
  for (const key of db.gallery_saves) {
    const [u, g] = key.split(':').map(Number);
    if (u === uid) saved.push(g);
  }
  res.json({ liked, saved });
});

router.post('/gallery-interact.php', (req: Request, res: Response) => {
  if (!req.session.user_id) {
    res.status(401).json({ error: 'Login required' });
    return;
  }

  const uid = req.session.user_id;
  const galleryId = Number(req.body.gallery_id || 0);
  const action = String(req.body.action || '');
  if (galleryId <= 0 || !['like', 'unlike', 'save', 'unsave'].includes(action)) {
    res.status(400).json({ error: 'Invalid request' });
    return;
  }

  const key = `${uid}:${galleryId}`;
  if (action === 'like') db.gallery_likes.add(key);
  if (action === 'unlike') db.gallery_likes.delete(key);
  if (action === 'save') db.gallery_saves.add(key);
  if (action === 'unsave') db.gallery_saves.delete(key);
  markDbDirty();

  res.json({
    success: true,
    liked: db.gallery_likes.has(key),
    saved: db.gallery_saves.has(key),
  });
});

router.post('/contact-submit.php', (req: Request, res: Response) => {
  const name = String(req.body.full_name || req.body.name || '').trim();
  const phone = String(req.body.phone || '').trim();
  const email = String(req.body.email || '').trim();
  const subject = String(req.body.subject || '').trim();
  const message = String(req.body.message || '').trim();
  const preferred = String(req.body.preferred_contact || '').trim();

  if (!name || !phone || !email || !subject || !message) {
    res.status(422).json({ error: 'Please fill all required fields.' });
    return;
  }
  if (!isValidEmailAddress(email)) {
    res.status(422).json({ error: 'Please enter a valid email address.' });
    return;
  }

  db.contact_messages.push({
    id: nextId(db.contact_messages),
    name,
    email,
    phone,
    subject,
    message,
    preferred_contact: preferred,
    status: 'new',
    created_at: new Date().toISOString().slice(0, 19).replace('T', ' '),
  });
  markDbDirty();

  res.json({ success: true, message: 'Message sent successfully.' });
});

router.post('/feedback-submit.php', (req: Request, res: Response) => {
  const name = String(req.body.customer_name || '').trim();
  const contact = String(req.body.contact_info || '').trim();
  const serviceId = req.body.service_id ? Number(req.body.service_id) : null;
  const staffId = req.body.staff_id ? Number(req.body.staff_id) : null;
  const rating = Number(req.body.rating || 0);
  const comments = String(req.body.comments || '').trim();
  const visitDate = req.body.visit_date ? String(req.body.visit_date) : null;
  const recommend = req.body.recommend === 'yes' || req.body.recommend === 'no' ? req.body.recommend : null;

  if (!name || !serviceId || rating < 1 || rating > 5 || !comments) {
    res.status(422).json({ error: 'Please complete the required feedback fields.' });
    return;
  }

  db.feedback_submissions.push({
    id: nextId(db.feedback_submissions),
    customer_name: name,
    contact_info: contact,
    service_id: serviceId,
    staff_id: staffId,
    rating,
    comments,
    visit_date: visitDate,
    recommend,
    status: 'new',
    created_at: new Date().toISOString().slice(0, 19).replace('T', ' '),
  });
  markDbDirty();

  res.json({ success: true, message: 'Feedback submitted successfully.' });
});

router.post('/update-profile.php', (req: Request, res: Response) => {
  if (!req.session.user_id) {
    res.status(401).json({ error: 'Login required' });
    return;
  }
  const user = db.users.find((u) => u.id === req.session.user_id);
  if (!user) {
    res.status(404).json({ error: 'User not found' });
    return;
  }

  user.full_name = String(req.body.full_name || user.full_name).trim();
  user.phone = String(req.body.phone || '');
  user.gender = (['male', 'female', 'other'].includes(String(req.body.gender)) ? req.body.gender : user.gender) as any;
  req.session.user_name = user.full_name;
  markDbDirty();
  res.json({ success: true });
});

router.get('/admin-stats.php', (req: Request, res: Response) => {
  if (!req.session.user_id || req.session.user_role !== 'admin') {
    res.json({ error: 'Access denied' });
    return;
  }
  res.json({
    users: db.users.length,
    appointments: db.appointments.length,
    pending: db.appointments.filter((a) => a.status === 'pending').length,
    low_stock: db.inventory.filter((i) => i.quantity <= i.low_stock_threshold).length,
    revenue: db.payments
      .filter((p) => p.payment_status === 'paid')
      .reduce((sum, p) => sum + Number(p.amount || 0), 0),
    services: db.services.length,
  });
});

router.post('/ai-generate.php', aiUpload.single('photo'), async (req: Request, res: Response) => {
  if (!req.session.user_id) {
    res.status(401).json({ error: 'Please login to use AI Try-On.' });
    return;
  }

  const userId = req.session.user_id;
  const role = req.session.user_role || 'user';
  if (!aiFeatureEnabled()) {
    res.status(403).json({ error: 'AI features are temporarily disabled.' });
    return;
  }
  if (!userIsPlatinum(userId, role)) {
    res.status(403).json({
      error: 'platinum_required',
      message: 'Upgrade to Platinum Membership to access AI Hairstyle Visualization.',
    });
    return;
  }

  if (!req.file) {
    res.status(400).json({ error: 'Please upload a clear front-facing photo (JPG, PNG, or WEBP).' });
    return;
  }

  const gender = String(req.body.gender || 'female');
  const faceShape = String(req.body.face_shape || 'oval');
  const hairLength = String(req.body.hair_length || 'medium');
  const styleName = String(req.body.style_name || 'Salon Style').trim();
  const galleryId = req.body.gallery_id ? Number(req.body.gallery_id) : null;
  const styleId = req.body.style_id ? Number(req.body.style_id) : null;
  const customPrompt = String(req.body.prompt || '').trim();
  const styleImageUrl = String(req.body.style_image || '').trim();
  const prompt = customPrompt || `Salon-quality ${styleName} preview for ${gender} client with ${faceShape} face and ${hairLength} hair.`;

  try {
    const client = new GeminiSalonService();
    const generatedBuf = await client.generateHairstylePreview({
      userImagePath: req.file.path,
      styleImageUrl,
      prompt,
      gender,
      faceShape,
      hairLength,
      styleName,
    });

    const genName = `gen_${userId}_${Math.floor(Date.now() / 1000)}_${crypto.randomBytes(4).toString('hex')}.png`;
    await fs.promises.writeFile(path.join(aiGenDir, genName), generatedBuf);

    const originalWeb = `/uploads/ai/originals/${req.file.filename}`;
    const generatedWeb = `/uploads/ai/generated/${genName}`;
    const membership = getUserMembership(userId);
    const generationId = nextId(db.ai_generations);

    db.ai_generations.push({
      id: generationId,
      user_id: userId,
      membership_id: membership?.membership_id || null,
      style_id: styleId,
      gallery_id: galleryId,
      original_image: originalWeb,
      generated_image: generatedWeb,
      prompt,
      gender,
      face_shape: faceShape,
      hair_length: hairLength,
      style_name: styleName,
      created_at: new Date().toISOString().slice(0, 19).replace('T', ' '),
    });
    markDbDirty();

    res.json({
      success: true,
      generation_id: generationId,
      original_image: originalWeb,
      generated_image: generatedWeb,
      style_name: styleName,
    });
  } catch (err: any) {
    res.status(500).json({ error: err?.message || 'Gemini AI generation failed.' });
  }
});

router.all('/set-theme.php', (req: Request, res: Response) => {
  const theme = (req.query.theme || req.body?.theme) === 'male' ? 'male' : 'female';
  req.session.selected_theme = theme;
  setThemeCookie(req, res, theme);
  res.json({ success: true, theme });
});

router.get('/db/snapshot', (_req: Request, res: Response) => {
  res.json(exportDbSnapshot());
});

router.post('/db/hydrate', (req: Request, res: Response) => {
  const hydrated = hydrateDbSnapshot(req.body?.collections || {});
  res.json({ hydrated, snapshot: exportDbSnapshot() });
});

router.get('/appointments.php', (_req: Request, res: Response) => res.json(db.appointments));
router.get('/users.php', (_req: Request, res: Response) => res.json(db.users.map((u) => ({ ...u, password: '' }))));
router.get('/payments.php', (_req: Request, res: Response) => res.json(db.payments));
router.get('/inventory.php', (_req: Request, res: Response) => res.json(db.inventory));
router.get('/feedback.php', (_req: Request, res: Response) => res.json(db.feedback));

export default router;
