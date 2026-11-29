import { Router, Request, Response, NextFunction } from 'express';
import fs from 'node:fs';
import path from 'node:path';
import crypto from 'node:crypto';
import multer from 'multer';
import {
  db,
  nextId,
  hashPassword,
  aiFeatureEnabled,
  approveMembershipApplication,
  rejectMembershipApplication,
  markDbDirty,
} from '../db/store.js';

const router = Router();

const galleryUploadDir = path.resolve(process.cwd(), 'uploads/gallery');
fs.mkdirSync(galleryUploadDir, { recursive: true });

const galleryUpload = multer({
  storage: multer.diskStorage({
    destination: (_req, _file, cb) => cb(null, galleryUploadDir),
    filename: (_req, file, cb) => {
      const ext = path.extname(file.originalname).toLowerCase() || '.jpg';
      const ts = new Date().toISOString().replace(/[-:T.Z]/g, '').slice(0, 14);
      cb(null, `gallery-${ts}-${crypto.randomBytes(4).toString('hex')}${ext}`);
    },
  }),
});

function requireAdmin(req: Request, res: Response, next: NextFunction) {
  if (!req.session.user_id || req.session.user_role !== 'admin') {
    res.redirect('/frontend/pages/login.php');
    return;
  }
  next();
}

function adminBaseLocals(req: Request, currentPage: string) {
  const pendingCount = db.appointments.filter((a) => a.status === 'pending').length;
  const lowStockCount = db.inventory.filter((i) => i.quantity <= i.low_stock_threshold).length;
  const pendingMembership = db.user_memberships.filter((m) => m.status === 'pending').length;
  return {
    current_page: currentPage,
    pendingCount,
    lowStockCount,
    pendingMembership,
    user_name: req.session.user_name || 'Administrator',
    today_label: new Date().toLocaleDateString('en-US', { weekday: 'long', month: 'short', day: '2-digit', year: 'numeric' }),
  };
}

function adminRedirect(req: Request, res: Response, target: string) {
  const token = typeof res.locals.auth_token === 'string' ? res.locals.auth_token : '';
  if (token && !req.cookies?.['connect.sid'] && !target.includes('_auth=') && !target.includes('login.php')) {
    const sep = target.includes('?') ? '&' : '?';
    res.redirect(`${target}${sep}_auth=${encodeURIComponent(token)}`);
    return;
  }
  res.redirect(target);
}

router.use(requireAdmin);

router.get('/', (req: Request, res: Response) => adminRedirect(req, res, '/frontend/admin/index.php'));

router.get('/index.php', (req: Request, res: Response) => {
  const today = new Date().toISOString().slice(0, 10);
  const totalUsers = db.users.length;
  const totalAppointments = db.appointments.length;
  const totalRevenue = db.payments
    .filter((p) => p.payment_status === 'paid')
    .reduce((sum, p) => sum + Number(p.amount || 0), 0);
  const totalServices = db.services.length;
  const pendingAppointments = db.appointments.filter((a) => a.status === 'pending').length;
  const lowStock = db.inventory.filter((i) => i.quantity <= i.low_stock_threshold).length;
  const totalStaff = db.users.filter((u) => u.role === 'stylist' || u.role === 'receptionist').length;
  const activeUsers = db.users.filter((u) => u.is_active === 1).length;
  const confirmedAppointments = db.appointments.filter((a) => a.status === 'confirmed' || a.status === 'completed').length;
  const paidInvoices = db.payments.filter((p) => p.payment_status === 'paid').length;
  const activeServices = db.services.filter((s) => s.is_active === 1).length;

  const todayAppointments = db.appointments
    .filter((a) => a.appointment_date === today)
    .sort((a, b) => a.appointment_time.localeCompare(b.appointment_time))
    .slice(0, 10)
    .map((a) => ({
      ...a,
      customer: db.users.find((u) => u.id === a.customer_id)?.full_name || 'Customer',
      service: db.services.find((s) => s.id === a.service_id)?.name || 'Service',
    }));

  const recentActivities = [
    ...db.appointments.slice(-5).map((a) => ({
      type: 'appointment',
      id: a.id,
      created_at: a.created_at,
      user: db.users.find((u) => u.id === a.customer_id)?.full_name || 'Unknown',
      service: db.services.find((s) => s.id === a.service_id)?.name || 'service',
    })),
    ...db.users.slice(-3).map((u) => ({
      type: 'user',
      id: u.id,
      created_at: u.created_at,
      user: u.full_name,
      service: 'registered',
    })),
  ]
    .sort((a, b) => b.created_at.localeCompare(a.created_at))
    .slice(0, 8);

  res.render('admin/index', {
    ...adminBaseLocals(req, 'index.php'),
    totalUsers,
    totalAppointments,
    totalRevenue,
    totalServices,
    pendingAppointments,
    lowStock,
    totalStaff,
    activeUsers,
    confirmedAppointments,
    paidInvoices,
    activeServices,
    todayAppointments,
    recentActivities,
  });
});

router.get('/appointments.php', (req: Request, res: Response) => {
  const statusFilterRaw = String(req.query.status || 'all');
  const allowed = ['all', 'pending', 'confirmed', 'completed', 'cancelled'];
  const statusFilter = allowed.includes(statusFilterRaw) ? statusFilterRaw : 'all';

  const appointments = db.appointments
    .filter((a) => statusFilter === 'all' || a.status === statusFilter)
    .map((a) => ({
      ...a,
      customer: db.users.find((u) => u.id === a.customer_id)?.full_name || 'Customer',
      service: db.services.find((s) => s.id === a.service_id)?.name || 'Service',
    }))
    .sort((a, b) => `${b.appointment_date}${b.appointment_time}`.localeCompare(`${a.appointment_date}${a.appointment_time}`));

  res.render('admin/appointments', {
    ...adminBaseLocals(req, 'appointments.php'),
    statusFilter,
    appointments,
  });
});

router.get('/update-status.php', (req: Request, res: Response) => {
  const id = Number(req.query.id);
  const status = String(req.query.status || '');
  const apt = db.appointments.find((a) => a.id === id);
  if (apt && ['pending', 'confirmed', 'completed', 'cancelled'].includes(status)) {
    apt.status = status as any;
    markDbDirty();
  }
  adminRedirect(req, res, req.get('referer') || '/frontend/admin/appointments.php');
});

router.get('/services.php', (req: Request, res: Response) => {
  const services = [...db.services].sort((a, b) => b.id - a.id);
  res.render('admin/services', {
    ...adminBaseLocals(req, 'services.php'),
    services,
  });
});

router.post('/add-service.php', (req: Request, res: Response) => {
  const name = String(req.body.name || '').trim();
  const price = Math.max(0, Number(req.body.price || 0));
  const duration = Math.max(5, Number(req.body.duration || 30));
  if (name) {
    db.services.push({
      id: nextId(db.services),
      category_id: null,
      name,
      description: String(req.body.description || ''),
      price,
      duration,
      category: String(req.body.category || ''),
      gender_category: (['male', 'female', 'unisex'].includes(String(req.body.gender_category))
        ? req.body.gender_category
        : 'unisex') as any,
      staff_role: String(req.body.staff_role || ''),
      products_used: String(req.body.products_used || ''),
      benefits: String(req.body.benefits || ''),
      image: String(req.body.image || ''),
      is_active: 1,
    });
    markDbDirty();
  }
  adminRedirect(req, res, '/frontend/admin/services.php');
});

router.get('/edit-service.php', (req: Request, res: Response) => {
  const id = Number(req.query.id);
  const service = db.services.find((s) => s.id === id);
  if (!service) {
    adminRedirect(req, res, '/frontend/admin/services.php');
    return;
  }
  res.render('admin/edit-service', {
    ...adminBaseLocals(req, 'services.php'),
    service,
  });
});

router.post('/edit-service.php', (req: Request, res: Response) => {
  const id = Number(req.query.id);
  const service = db.services.find((s) => s.id === id);
  if (service) {
    service.name = String(req.body.name || service.name);
    service.description = String(req.body.description || '');
    service.price = Number(req.body.price || 0);
    service.duration = Number(req.body.duration || 30);
    service.category = String(req.body.category || '');
    service.gender_category = (req.body.gender_category || 'unisex') as any;
    service.staff_role = String(req.body.staff_role || '');
    service.products_used = String(req.body.products_used || '');
    service.benefits = String(req.body.benefits || '');
    service.image = String(req.body.image || '');
    service.is_active = req.body.is_active ? 1 : 0;
    markDbDirty();
  }
  adminRedirect(req, res, '/frontend/admin/services.php');
});

router.get('/delete-service.php', (req: Request, res: Response) => {
  const id = Number(req.query.id);
  db.services = db.services.filter((s) => s.id !== id);
  markDbDirty();
  adminRedirect(req, res, '/frontend/admin/services.php');
});

const galleryCategories = [
  "Men's Haircuts",
  'Beard Styling',
  "Women's Hairstyles",
  'Hair Coloring',
  'Makeup',
  'Nail Art',
  'Manicure & Pedicure',
  'Before & After Transformations',
  'Bridal Services',
  'Salon Interior',
  'Hair Services',
  'Face Care',
  'Waxing',
  'Hand & Foot Care',
];

function renderAdminGallery(req: Request, res: Response, message = '', error = '') {
  const editId = req.query.edit ? Number(req.query.edit) : null;
  const editItem = editId ? db.gallery.find((g) => g.id === editId) || null : null;
  const gallery = db.gallery
    .map((g) => {
      const svc = g.service_id ? db.services.find((s) => s.id === g.service_id) : null;
      return {
        ...g,
        service_name: svc?.name || null,
        gender_category: svc?.gender_category || null,
      };
    })
    .sort((a, b) => b.created_at.localeCompare(a.created_at) || b.id - a.id);

  res.render('admin/gallery', {
    ...adminBaseLocals(req, 'gallery.php'),
    categories: galleryCategories,
    services: [...db.services].sort((a, b) => a.name.localeCompare(b.name)),
    gallery,
    editItem,
    message,
    error,
  });
}

router.get('/gallery.php', (req: Request, res: Response) => {
  renderAdminGallery(req, res);
});

router.post('/gallery.php', galleryUpload.single('image_file'), (req: Request, res: Response) => {
  let message = '';
  let error = '';
  try {
    const action = String(req.body.action || '');
    if (action === 'delete') {
      const id = Number(req.body.id);
      db.gallery = db.gallery.filter((g) => g.id !== id);
      markDbDirty();
      message = 'Gallery item deleted.';
    } else if (action === 'save') {
      const id = req.body.id ? Number(req.body.id) : null;
      const serviceId = req.body.service_id ? Number(req.body.service_id) : null;
      const title = String(req.body.title || '').trim();
      const category = String(req.body.category || '').trim();
      const description = String(req.body.description || '').trim();
      const status = req.body.status === 'inactive' ? 'inactive' : 'active';
      const isFeatured = req.body.is_featured ? 1 : 0;

      let image = String(req.body.current_image || '').trim();
      if (req.file) {
        image = `/uploads/gallery/${req.file.filename}`;
      } else if (!image && String(req.body.image_url || '').trim()) {
        image = String(req.body.image_url || '').trim();
      }

      if (!title || !category || !image) {
        throw new Error('Title, category, and image are required.');
      }

      if (id) {
        const item = db.gallery.find((g) => g.id === id);
        if (item) {
          item.service_id = serviceId;
          item.title = title;
          item.category = category;
          item.description = description;
          item.image = image;
          item.status = status;
          item.is_featured = isFeatured;
        }
        message = 'Gallery item updated.';
      } else {
        db.gallery.push({
          id: nextId(db.gallery),
          service_id: serviceId,
          title,
          description,
          image,
          category,
          status,
          is_featured: isFeatured,
          created_at: new Date().toISOString().slice(0, 19).replace('T', ' '),
        });
        message = 'Gallery item added.';
      }

      if (serviceId && req.body.sync_service_image) {
        const svc = db.services.find((s) => s.id === serviceId);
        if (svc) {
          svc.image = image;
          svc.category = category;
        }
      }
      markDbDirty();
    }
  } catch (err: any) {
    error = err?.message || 'Error saving gallery item.';
  }
  renderAdminGallery(req, res, message, error);
});

router.all('/users.php', (req: Request, res: Response) => {
  let message = '';
  let error = '';
  if (req.method === 'POST') {
    try {
      const action = String(req.body.action || 'save');
      const id = req.body.id ? Number(req.body.id) : null;
      if (action === 'delete' && id) {
        if (id === req.session.user_id) {
          throw new Error('You cannot deactivate your own admin account.');
        }
        const u = db.users.find((x) => x.id === id);
        if (u) u.is_active = 0;
        message = 'User deactivated.';
      } else {
        const full_name = String(req.body.full_name || '').trim();
        const email = String(req.body.email || '').trim();
        const phone = String(req.body.phone || '').trim();
        if (!full_name || !email) {
          throw new Error('Full name and email are required.');
        }
        const gender = (['male', 'female', 'other'].includes(String(req.body.gender)) ? req.body.gender : 'female') as any;
        const role = (['admin', 'receptionist', 'stylist', 'customer', 'user'].includes(String(req.body.role)) ? req.body.role : 'customer') as any;
        const is_active = id === req.session.user_id ? 1 : (req.body.is_active ? 1 : 0);

        if (id) {
          if (db.users.some((x) => x.email.toLowerCase() === email.toLowerCase() && x.id !== id)) {
            throw new Error('Email already used by another user.');
          }
          const u = db.users.find((x) => x.id === id);
          if (u) {
            u.full_name = full_name;
            u.email = email;
            u.phone = phone;
            u.gender = gender;
            u.role = role;
            u.is_active = is_active;
            if (req.body.password) u.password = hashPassword(String(req.body.password));
          }
        } else {
          if (db.users.some((x) => x.email.toLowerCase() === email.toLowerCase())) {
            throw new Error('Email already exists.');
          }
          db.users.push({
            id: nextId(db.users),
            full_name,
            email,
            password: hashPassword(String(req.body.password || 'password')),
            phone,
            gender,
            role,
            profile_picture: null,
            is_active,
            created_at: new Date().toISOString().slice(0, 19).replace('T', ' '),
          });
        }
        message = 'User saved successfully.';
      }
      markDbDirty();
    } catch (err: any) {
      error = err?.message || 'Error';
    }
  }
  const editId = req.query.edit ? Number(req.query.edit) : null;
  const edit = editId ? db.users.find((u) => u.id === editId) || null : null;
  const users = [...db.users].sort((a, b) => b.id - a.id);
  res.render('admin/users', { ...adminBaseLocals(req, 'users.php'), message, error, edit, users });
});

router.all('/staff.php', (req: Request, res: Response) => {
  let message = '';
  let error = '';
  if (req.method === 'POST') {
    try {
      const action = String(req.body.action || 'save');
      let userId = req.body.user_id ? Number(req.body.user_id) : null;
      if (action === 'fire' && userId) {
        const u = db.users.find((x) => x.id === userId);
        if (u) u.is_active = 0;
        message = 'Staff member deactivated.';
      } else {
        const full_name = String(req.body.full_name || '').trim();
        const email = String(req.body.email || '').trim();
        const phone = String(req.body.phone || '').trim();
        const role = req.body.role === 'receptionist' ? 'receptionist' : 'stylist';
        const gender = req.body.gender === 'male' ? 'male' : 'female';

        if (userId) {
          if (db.users.some((x) => x.email === email && x.id !== userId)) {
            throw new Error('This email is already used by another user.');
          }
          const u = db.users.find((x) => x.id === userId);
          if (u) {
            u.full_name = full_name;
            u.email = email;
            u.phone = phone;
            u.role = role;
            u.is_active = req.body.is_active ? 1 : 0;
          }
        } else {
          const existing = db.users.find((x) => x.email === email);
          if (existing) {
            userId = existing.id;
            existing.full_name = full_name;
            existing.phone = phone;
            existing.role = role;
            existing.gender = gender;
            existing.is_active = 1;
          } else {
            userId = nextId(db.users);
            db.users.push({
              id: userId,
              full_name,
              email,
              phone,
              password: hashPassword(String(req.body.password || 'password')),
              role,
              gender,
              profile_picture: null,
              is_active: 1,
              created_at: new Date().toISOString().slice(0, 19).replace('T', ' '),
            });
          }
        }

        const teamRec = db.team.find((t) => t.user_id === userId);
        const specialization = String(req.body.specialization || '').trim();
        const experience_years = Number(req.body.experience_years || 0);
        const salary = Number(req.body.salary || 0);
        const commission_rate = Number(req.body.commission_rate || 0);
        const shift_start = String(req.body.shift_start || '09:00');
        const shift_end = String(req.body.shift_end || '18:00');

        if (teamRec) {
          teamRec.specialization = specialization;
          teamRec.experience_years = experience_years;
          teamRec.salary = salary;
          teamRec.commission_rate = commission_rate;
          teamRec.shift_start = shift_start;
          teamRec.shift_end = shift_end;
        } else {
          db.team.push({
            id: nextId(db.team),
            user_id: userId,
            specialization,
            experience_years,
            salary,
            commission_rate,
            shift_start,
            shift_end,
            bio: '',
          });
        }
        message = 'Staff saved successfully.';
      }
      markDbDirty();
    } catch (err: any) {
      error = err?.message || 'Error';
    }
  }

  const editUser = req.query.edit ? Number(req.query.edit) : null;
  let edit: any = null;
  if (editUser) {
    const u = db.users.find((x) => x.id === editUser);
    const t = db.team.find((x) => x.user_id === editUser);
    if (u) edit = { ...u, ...t, id: u.id };
  }

  const staff = db.users
    .filter((u) => u.role === 'stylist' || u.role === 'receptionist')
    .map((u) => {
      const t = db.team.find((x) => x.user_id === u.id);
      return { ...u, ...t, id: u.id };
    })
    .sort((a, b) => b.is_active - a.is_active || a.full_name.localeCompare(b.full_name));

  res.render('admin/staff', { ...adminBaseLocals(req, 'staff.php'), message, error, edit, staff });
});

router.all('/payments.php', (req: Request, res: Response) => {
  let message = '';
  let error = '';
  if (req.method === 'POST') {
    try {
      const action = String(req.body.action || 'save');
      const id = req.body.id ? Number(req.body.id) : null;
      if (action === 'delete' && id) {
        db.payments = db.payments.filter((p) => p.id !== id);
        message = 'Payment deleted.';
      } else {
        const user_id = Number(req.body.user_id);
        const amount = Number(req.body.amount || 0);
        if (!user_id || !db.users.some((u) => u.id === user_id)) {
          throw new Error('Please select a valid user.');
        }
        if (!Number.isFinite(amount) || amount <= 0) {
          throw new Error('Payment amount must be greater than 0.');
        }
        const payment_method = (['cash', 'card', 'online'].includes(String(req.body.payment_method)) ? req.body.payment_method : 'cash') as any;
        const payment_status = (['paid', 'unpaid', 'partial'].includes(String(req.body.payment_status)) ? req.body.payment_status : 'unpaid') as any;
        const invoice_number = String(req.body.invoice_number || '').trim() || `INV-${Date.now()}`;
        if (id) {
          const p = db.payments.find((x) => x.id === id);
          if (p) {
            p.user_id = user_id;
            p.invoice_number = invoice_number;
            p.amount = amount;
            p.total_amount = amount;
            p.payment_method = payment_method;
            p.payment_status = payment_status;
          }
        } else {
          const now = new Date().toISOString().slice(0, 19).replace('T', ' ');
          db.payments.push({
            id: nextId(db.payments),
            user_id,
            appointment_id: null,
            invoice_number,
            amount,
            discount: 0,
            total_amount: amount,
            payment_method,
            payment_status,
            payment_date: now,
            created_at: now,
          });
        }
        message = 'Payment saved.';
      }
      markDbDirty();
    } catch (err: any) {
      error = err?.message || 'Error';
    }
  }
  const editId = req.query.edit ? Number(req.query.edit) : null;
  const edit = editId ? db.payments.find((p) => p.id === editId) || null : null;
  const payments = db.payments
    .map((p) => ({ ...p, user: db.users.find((u) => u.id === p.user_id)?.full_name || 'User' }))
    .sort((a, b) => b.id - a.id);

  res.render('admin/payments', {
    ...adminBaseLocals(req, 'payments.php'),
    message,
    error,
    edit,
    users: db.users,
    payments,
  });
});

router.all('/inventory.php', (req: Request, res: Response) => {
  if (req.method === 'POST') {
    const action = String(req.body.action || 'save');
    const id = req.body.id ? Number(req.body.id) : null;
    if (action === 'delete' && id) {
      db.inventory = db.inventory.filter((i) => i.id !== id);
    } else {
      const data = {
        product_name: String(req.body.product_name || '').trim(),
        category: String(req.body.category || '').trim(),
        quantity: Number(req.body.quantity || 0),
        low_stock_threshold: Number(req.body.low_stock_threshold || 5),
        unit_price: Number(req.body.unit_price || 0),
        supplier: String(req.body.supplier || '').trim(),
        last_restocked: req.body.last_restocked ? String(req.body.last_restocked) : null,
      };
      if (id) {
        const item = db.inventory.find((i) => i.id === id);
        if (item) Object.assign(item, data);
      } else {
        db.inventory.push({ id: nextId(db.inventory), ...data });
      }
    }
    markDbDirty();
  }
  const editId = req.query.edit ? Number(req.query.edit) : null;
  const edit = editId ? db.inventory.find((i) => i.id === editId) || null : null;
  const items = [...db.inventory].sort((a, b) => a.quantity - b.quantity);
  res.render('admin/inventory', { ...adminBaseLocals(req, 'inventory.php'), edit, items });
});

router.all('/Feedback.php', (req: Request, res: Response) => {
  let alertMsg = '';
  if (req.method === 'POST') {
    const action = String(req.body.action || '');
    const id = Number(req.body.id || 0);
    if (action === 'toggle_review' && id) {
      const review = db.feedback.find((f) => f.id === id);
      if (review) {
        review.is_approved = review.is_approved ? 0 : 1;
        markDbDirty();
        alertMsg = 'Customer review visibility updated.';
      }
    } else if (action === 'update_submission' && id) {
      const sub = db.feedback_submissions.find((s) => s.id === id);
      const nextStatus = String(req.body.status || '');
      if (sub && ['new', 'approved', 'hidden'].includes(nextStatus)) {
        sub.status = nextStatus as 'new' | 'approved' | 'hidden';
        markDbDirty();
        alertMsg = 'Feedback submission status updated.';
      }
    } else if (action === 'update_contact' && id) {
      const msg = db.contact_messages.find((c) => c.id === id);
      const nextStatus = String(req.body.status || '');
      if (msg && ['new', 'read', 'replied', 'closed'].includes(nextStatus)) {
        msg.status = nextStatus as 'new' | 'read' | 'replied' | 'closed';
        markDbDirty();
        alertMsg = 'Contact inquiry status updated.';
      }
    }
  }

  const feedback = db.feedback
    .map((f) => {
      const u = db.users.find((x) => x.id === f.user_id);
      return {
        ...f,
        full_name: u?.full_name || 'Customer',
        email: u?.email || '',
      };
    })
    .sort((a, b) => b.created_at.localeCompare(a.created_at));

  const feedbackSubmissions = db.feedback_submissions
    .map((s) => ({
      ...s,
      service_name: s.service_id ? db.services.find((svc) => svc.id === s.service_id)?.name || 'Service' : '-',
      staff_name: s.staff_id ? db.users.find((u) => u.id === s.staff_id)?.full_name || 'Staff' : 'Any',
    }))
    .sort((a, b) => b.created_at.localeCompare(a.created_at) || b.id - a.id);

  const contactMessages = [...db.contact_messages].sort(
    (a, b) => b.created_at.localeCompare(a.created_at) || b.id - a.id
  );

  res.render('admin/feedback', {
    ...adminBaseLocals(req, 'Feedback.php'),
    alertMsg,
    feedback,
    feedbackSubmissions,
    contactMessages,
  });
});

router.all('/membership.php', (req: Request, res: Response) => {
  let alertHtml = '';
  if (req.method === 'POST') {
    const action = String(req.body.action || 'save');
    const id = req.body.id ? Number(req.body.id) : null;
    if (action === 'approve_app' && id) {
      approveMembershipApplication(id, String(req.body.admin_note || '').trim() || null);
      alertHtml = '<div class="alert alert-success">Membership application approved and activated.</div>';
    } else if (action === 'reject_app' && id) {
      rejectMembershipApplication(id, String(req.body.admin_note || '').trim() || null);
      alertHtml = '<div class="alert alert-warning">Membership application rejected.</div>';
    } else if (action === 'delete' && id) {
      const plan = db.membership_plans.find((p) => p.id === id);
      if (plan) plan.is_active = 0;
    } else {
      const features = String(req.body.features || '').trim();
      const data = {
        name: String(req.body.name || '').trim(),
        description: String(req.body.description || '').trim(),
        price: Number(req.body.price || 0),
        duration_months: Number(req.body.duration_months || 1),
        features,
        benefits: features,
        discount_percent: Number(req.body.discount_percent || 0),
        offer_title: String(req.body.offer_title || '').trim() || null,
        offer_valid_until: req.body.offer_valid_until ? String(req.body.offer_valid_until) : null,
        is_active: req.body.is_active ? 1 : 0,
      };
      if (id) {
        const p = db.membership_plans.find((x) => x.id === id);
        if (p) Object.assign(p, data);
      } else {
        db.membership_plans.push({ id: nextId(db.membership_plans), ...data });
      }
    }
    markDbDirty();
  }

  const editId = req.query.edit ? Number(req.query.edit) : null;
  const edit = editId ? db.membership_plans.find((p) => p.id === editId) || null : null;
  const plans = [...db.membership_plans].sort((a, b) => b.is_active - a.is_active || b.id - a.id);
  const applications = db.user_memberships
    .filter((m) => m.status === 'pending')
    .map((m) => {
      const u = db.users.find((x) => x.id === m.user_id);
      const p = db.membership_plans.find((x) => x.id === m.plan_id);
      return {
        ...m,
        full_name: u?.full_name || 'User',
        email: u?.email || '',
        phone: u?.phone || '-',
        plan_name: p?.name || 'Plan',
        price: p?.price || 0,
        duration_months: p?.duration_months || 1,
      };
    });

  const activeMembers = db.user_memberships
    .filter((m) => m.status === 'active')
    .map((m) => {
      const u = db.users.find((x) => x.id === m.user_id);
      const p = db.membership_plans.find((x) => x.id === m.plan_id);
      return {
        ...m,
        full_name: u?.full_name || 'User',
        email: u?.email || '',
        plan_name: p?.name || 'Plan',
      };
    });

  res.render('admin/membership', {
    ...adminBaseLocals(req, 'membership.php'),
    alertHtml,
    edit,
    plans,
    applications,
    activeMembers,
    pendingAppCount: applications.length,
  });
});

router.all('/ai-studio.php', (req: Request, res: Response) => {
  let alertMsg = '';
  if (req.method === 'POST' && req.body.ai_enabled !== undefined) {
    db.site_settings.set('ai_enabled', req.body.ai_enabled === '1' ? '1' : '0');
    if (req.body.gemini_image_model) {
      db.site_settings.set('gemini_image_model', String(req.body.gemini_image_model).trim());
    }
    if (req.body.gemini_chat_model) {
      db.site_settings.set('gemini_chat_model', String(req.body.gemini_chat_model).trim());
    }
    markDbDirty();
    alertMsg = 'Gemini AI settings updated.';
  }

  const aiEnabled = aiFeatureEnabled();
  const model = db.site_settings.get('gemini_image_model') || process.env.GEMINI_IMAGE_MODEL || 'gemini-3.1-flash-lite-image';
  const chatModel = db.site_settings.get('gemini_chat_model') || process.env.GEMINI_CHAT_MODEL || 'gemini-4-hydrogen';
  const today = new Date().toISOString().slice(0, 10);

  const stats = {
    total: db.ai_generations.length,
    today: db.ai_generations.filter((g) => g.created_at.startsWith(today)).length,
    platinum_users: db.user_memberships.filter((m) => {
      if (m.status !== 'active') return false;
      const p = db.membership_plans.find((x) => x.id === m.plan_id);
      return p?.name.toLowerCase().includes('platinum');
    }).length,
  };

  const generations = db.ai_generations
    .map((g) => {
      const u = db.users.find((x) => x.id === g.user_id);
      return { ...g, full_name: u?.full_name || 'User', email: u?.email || '' };
    })
    .slice(-50)
    .reverse();

  res.render('admin/ai-studio', {
    ...adminBaseLocals(req, 'ai-studio.php'),
    alertMsg,
    aiEnabled,
    model,
    chatModel,
    stats,
    generations,
  });
});

router.get('/reports.php', (req: Request, res: Response) => {
  const monthCounts = new Map<string, number>();
  for (const a of db.appointments) {
    const m = a.created_at.slice(0, 7);
    monthCounts.set(m, (monthCounts.get(m) || 0) + 1);
  }
  const monthly = Array.from(monthCounts.entries())
    .map(([month, count]) => ({ month, count }))
    .sort((a, b) => b.month.localeCompare(a.month))
    .slice(0, 6);

  const maxMonthlyCount = monthly.length ? Math.max(...monthly.map((m) => m.count)) : 1;

  const svcCounts = new Map<number, number>();
  for (const a of db.appointments) {
    svcCounts.set(a.service_id, (svcCounts.get(a.service_id) || 0) + 1);
  }
  const popular = Array.from(svcCounts.entries())
    .map(([sid, count]) => ({
      name: db.services.find((s) => s.id === sid)?.name || 'Service',
      count,
    }))
    .sort((a, b) => b.count - a.count)
    .slice(0, 5);
  const maxCount = popular.length ? Math.max(...popular.map((p) => p.count)) : 1;
  const totalRevenue = db.payments
    .filter((p) => p.payment_status === 'paid')
    .reduce((sum, p) => sum + Number(p.amount || 0), 0);
  const statusSummary = {
    pending: db.appointments.filter((a) => a.status === 'pending').length,
    confirmed: db.appointments.filter((a) => a.status === 'confirmed').length,
    completed: db.appointments.filter((a) => a.status === 'completed').length,
    cancelled: db.appointments.filter((a) => a.status === 'cancelled').length,
  };

  res.render('admin/reports', {
    ...adminBaseLocals(req, 'reports.php'),
    monthly,
    maxMonthlyCount,
    popular,
    maxCount,
    totalRevenue,
    statusSummary,
  });
});

router.all('/settings.php', (req: Request, res: Response) => {
  let saved = false;
  const keys = ['salon_name', 'address', 'phone', 'email', 'weekday_hours', 'sunday_hours'];
  if (req.method === 'POST') {
    for (const k of keys) {
      if (req.body[k] !== undefined) {
        db.site_settings.set(k, String(req.body[k]));
      }
    }
    markDbDirty();
    saved = true;
  }

  const settings: Record<string, string> = {};
  for (const k of keys) {
    settings[k] = db.site_settings.get(k) || '';
  }
  res.render('admin/settings', {
    ...adminBaseLocals(req, 'settings.php'),
    saved,
    settings,
  });
});

export default router;
