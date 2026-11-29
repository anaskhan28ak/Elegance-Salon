import bcrypt from 'bcryptjs';
import crypto from 'node:crypto';
import { initMysqlStore, isMysqlActive, scheduleMysqlSync } from './mysql.js';
import { repairMediaUrl } from '../helpers/media.js';

export type GenderTheme = 'male' | 'female';
export type GenderCategory = 'male' | 'female' | 'unisex';
export type UserRole = 'admin' | 'user' | 'stylist' | 'receptionist' | 'customer';

export interface User {
  id: number;
  full_name: string;
  email: string;
  password: string;
  phone: string | null;
  gender: 'male' | 'female' | 'other';
  role: UserRole;
  profile_picture: string | null;
  is_active: number;
  created_at: string;
}

export interface ServiceCategory {
  id: number;
  name: string;
  gender: GenderCategory;
}

export interface Service {
  id: number;
  category_id: number | null;
  name: string;
  description: string;
  price: number;
  duration: number;
  category: string;
  gender_category: GenderCategory;
  staff_role: string;
  products_used: string;
  benefits: string;
  image: string;
  is_active: number;
}

export interface TeamMember {
  id: number;
  user_id: number;
  specialization: string;
  experience_years: number;
  salary: number;
  commission_rate: number;
  shift_start: string;
  shift_end: string;
  bio: string;
}

export interface Appointment {
  id: number;
  customer_id: number;
  service_id: number;
  staff_id: number | null;
  appointment_date: string;
  appointment_time: string;
  status: 'pending' | 'confirmed' | 'completed' | 'cancelled' | 'rescheduled';
  notes: string;
  booking_source: string;
  created_at: string;
}

export interface Payment {
  id: number;
  user_id: number;
  appointment_id: number | null;
  invoice_number: string;
  amount: number;
  discount: number;
  total_amount: number;
  payment_method: 'cash' | 'card' | 'online';
  payment_status: 'paid' | 'unpaid' | 'partial';
  payment_date: string;
  created_at: string;
}

export interface InventoryItem {
  id: number;
  product_name: string;
  category: string;
  quantity: number;
  low_stock_threshold: number;
  unit_price: number;
  supplier: string;
  last_restocked: string | null;
}

export interface MembershipPlan {
  id: number;
  name: string;
  description: string;
  price: number;
  duration_months: number;
  discount_percent: number;
  features: string;
  benefits: string;
  offer_title: string | null;
  offer_valid_until: string | null;
  is_active: number;
}

export interface UserMembership {
  id: number;
  user_id: number;
  plan_id: number;
  start_date: string | null;
  end_date: string | null;
  payment_method: string;
  payment_status: 'pending' | 'paid' | 'failed';
  status: 'pending' | 'active' | 'rejected' | 'expired' | 'cancelled';
  admin_note: string | null;
  approved_at: string | null;
  created_at: string;
}

export interface GalleryItem {
  id: number;
  service_id: number | null;
  title: string;
  description: string;
  image: string;
  category: string;
  status: 'active' | 'inactive';
  is_featured: number;
  created_at: string;
}

export interface FeedbackItem {
  id: number;
  user_id: number;
  rating: number;
  comment: string;
  is_approved: number;
  created_at: string;
}

export interface FeedbackSubmission {
  id: number;
  customer_name: string;
  contact_info: string;
  service_id: number | null;
  staff_id: number | null;
  rating: number;
  comments: string;
  visit_date: string | null;
  recommend: 'yes' | 'no' | null;
  status: 'new' | 'approved' | 'hidden';
  created_at: string;
}

export interface ContactMessage {
  id: number;
  name: string;
  email: string;
  phone: string;
  subject: string;
  message: string;
  preferred_contact: string;
  status: 'new' | 'read' | 'replied' | 'closed';
  created_at: string;
}

export interface AiGeneration {
  id: number;
  user_id: number;
  membership_id: number | null;
  style_id: number | null;
  gallery_id: number | null;
  original_image: string;
  generated_image: string;
  prompt: string;
  gender: string;
  face_shape: string;
  hair_length: string;
  style_name: string;
  created_at: string;
}

export interface ThemeConfig {
  id: number;
  name: string;
  gender_category: GenderTheme;
  primary_color: string;
  secondary_color: string;
  logo: string;
  banner_image: string;
  description: string;
}

function isoDateOffset(daysOffset: number): string {
  const d = new Date();
  d.setDate(d.getDate() + daysOffset);
  return d.toISOString().slice(0, 10);
}

function nowIso(): string {
  return new Date().toISOString().slice(0, 19).replace('T', ' ');
}

const DEFAULT_HASH = bcrypt.hashSync('password', 10);

export const db = {
  themes: [
    {
      id: 1,
      name: 'Men Salon',
      gender_category: 'male' as const,
      primary_color: '#f5c76a',
      secondary_color: '#151515',
      logo: 'bi-scissors',
      banner_image: '/assets/images/hero_men_salon_1795945037809.jpg',
      description: 'Precision grooming and styling for the modern gentleman.',
    },
    {
      id: 2,
      name: 'Women Salon',
      gender_category: 'female' as const,
      primary_color: '#ff6b8b',
      secondary_color: '#9b59b6',
      logo: 'bi-flower2',
      banner_image: '/assets/images/hero_women_salon_1795945037737.jpg',
      description: 'Luxury hair, makeup, and beauty care treatments tailored just for you.',
    },
  ] as ThemeConfig[],

  users: [
    {
      id: 1,
      full_name: 'Admin User',
      email: 'admin@elegancesalon.com',
      password: DEFAULT_HASH,
      phone: '0300-0000001',
      gender: 'female',
      role: 'admin',
      profile_picture: null,
      is_active: 1,
      created_at: nowIso(),
    },
    {
      id: 2,
      full_name: 'Ayesha Khan',
      email: 'ayesha@example.com',
      password: DEFAULT_HASH,
      phone: '0300-0000002',
      gender: 'female',
      role: 'user',
      profile_picture: null,
      is_active: 1,
      created_at: nowIso(),
    },
    {
      id: 3,
      full_name: 'Sara Stylist',
      email: 'sara@elegancesalon.com',
      password: DEFAULT_HASH,
      phone: '0300-0000003',
      gender: 'female',
      role: 'stylist',
      profile_picture: null,
      is_active: 1,
      created_at: nowIso(),
    },
    {
      id: 4,
      full_name: 'Ali Barber',
      email: 'ali@elegancesalon.com',
      password: DEFAULT_HASH,
      phone: '0300-0000004',
      gender: 'male',
      role: 'stylist',
      profile_picture: null,
      is_active: 1,
      created_at: nowIso(),
    },
    {
      id: 5,
      full_name: 'Reception Desk',
      email: 'reception@elegancesalon.com',
      password: DEFAULT_HASH,
      phone: '0300-0000005',
      gender: 'female',
      role: 'receptionist',
      profile_picture: null,
      is_active: 1,
      created_at: nowIso(),
    },
  ] as User[],

  service_categories: [
    { id: 1, name: 'Hair Services', gender: 'unisex' },
    { id: 2, name: 'Skin Care', gender: 'unisex' },
    { id: 3, name: 'Makeup Services', gender: 'female' },
    { id: 4, name: 'Beard Services', gender: 'male' },
    { id: 5, name: 'Nails', gender: 'female' },
    { id: 6, name: 'Waxing', gender: 'female' },
  ] as ServiceCategory[],

  services: [
    { id: 1, category_id: 1, name: 'Hair Cut', description: 'Professional haircut tailored to your style.', price: 500, duration: 45, category: 'Hair Services', gender_category: 'male', staff_role: 'Barber', products_used: 'Shampoo, Hair Gel', benefits: 'Clean and stylish appearance', image: 'https://images.unsplash.com/photo-1503951914875-452162b0f3f1?w=600', is_active: 1 },
    { id: 2, category_id: 3, name: 'Bridal Makeup', description: 'Complete bridal makeover with premium products.', price: 25000, duration: 180, category: 'Makeup', gender_category: 'female', staff_role: 'Beautician', products_used: 'Professional Makeup Products', benefits: 'Long-lasting bridal look', image: '/assets/images/salon_bridal_makeup_1795945035982.jpg', is_active: 1 },
    { id: 3, category_id: 4, name: 'Beard Trim', description: 'Beard shaping and precision trimming.', price: 300, duration: 20, category: 'Beard & Shaving', gender_category: 'male', staff_role: 'Barber', products_used: 'Beard Oil, Trimmer', benefits: 'Neat beard appearance', image: 'https://images.unsplash.com/photo-1585747860715-2ba37e788b70?w=600', is_active: 1 },
    { id: 4, category_id: 2, name: 'Facial', description: 'Deep cleansing and rejuvenating facial treatment.', price: 1500, duration: 60, category: 'Face Care', gender_category: 'male', staff_role: 'Barber', products_used: 'Facial Kit', benefits: 'Fresh and glowing skin', image: '/assets/images/salon_men_facial_1795945036545.jpg', is_active: 1 },
    { id: 5, category_id: 5, name: 'Manicure', description: 'Hand cleaning and creative nail art.', price: 2000, duration: 45, category: 'Hand & Foot Care', gender_category: 'female', staff_role: 'Nail Technician', products_used: 'Scrub, Lotion', benefits: 'Healthy and beautiful nails', image: 'https://images.unsplash.com/photo-1595476108010-b4d1f102b1b1?w=600', is_active: 1 },
    { id: 6, category_id: 6, name: 'Full Arms Wax', description: 'Hair removal from both arms.', price: 1500, duration: 30, category: 'Waxing', gender_category: 'female', staff_role: 'Beautician', products_used: 'Wax, Aloe Gel', benefits: 'Smooth skin', image: 'https://images.unsplash.com/photo-1570172619644-dfd03ed5d881?w=600', is_active: 1 },
    { id: 7, category_id: 1, name: 'Hair Styling', description: 'Styling hair using professional products.', price: 800, duration: 30, category: 'Hair Services', gender_category: 'male', staff_role: 'Barber', products_used: 'Hair Wax, Gel, Spray', benefits: 'Trendy look', image: 'https://images.unsplash.com/photo-1621605815971-fbc98d665033?w=600', is_active: 1 },
    { id: 8, category_id: 1, name: 'Hair Spa', description: 'Restorative hair spa with deep conditioning.', price: 2500, duration: 90, category: 'Hair Services', gender_category: 'female', staff_role: 'Hair Specialist', products_used: 'Spa Treatment Kit', benefits: 'Shiny and manageable hair', image: 'https://images.unsplash.com/photo-1522337360788-8b13dee7a37e?w=600', is_active: 1 },
    { id: 9, category_id: 3, name: 'Party Makeup', description: 'Makeup for parties and special events.', price: 5000, duration: 90, category: 'Makeup', gender_category: 'female', staff_role: 'Makeup Artist', products_used: 'Foundation, Eyeshadow, Lipstick', benefits: 'Event-ready glamorous look', image: 'https://images.unsplash.com/photo-1512496015851-a90fb38ba796?w=600', is_active: 1 },
    { id: 10, category_id: 5, name: 'Pedicure', description: 'Foot cleaning and nail care treatment.', price: 2500, duration: 60, category: 'Hand & Foot Care', gender_category: 'female', staff_role: 'Nail Technician', products_used: 'Foot Scrub, Cream', benefits: 'Soft and healthy feet', image: 'https://images.unsplash.com/photo-1519014816548-bf5fe059798b?w=600', is_active: 1 },
    { id: 11, category_id: 1, name: 'Hair Cut', description: 'Elegant haircut and styling for women.', price: 1000, duration: 50, category: 'Hair Services', gender_category: 'female', staff_role: 'Stylist', products_used: 'Shampoo, Serum', benefits: 'Fresh stylish look', image: 'https://images.unsplash.com/photo-1560066984-138dadb4c035?w=600', is_active: 1 },
    { id: 12, category_id: 1, name: 'Hair Color', description: 'Professional hair coloring and highlights.', price: 2500, duration: 120, category: 'Hair Services', gender_category: 'male', staff_role: 'Barber', products_used: 'Hair Color Cream', benefits: 'Bold new look', image: '/assets/images/salon_hair_color_men_1795945036793.jpg', is_active: 1 },
    { id: 13, category_id: 1, name: 'Hair Coloring', description: 'Premium hair coloring for women.', price: 3500, duration: 120, category: 'Hair Services', gender_category: 'female', staff_role: 'Hair Specialist', products_used: 'Color Cream, Toner', benefits: 'Vibrant beautiful color', image: '/assets/images/salon_hair_color_women_1795945038145.jpg', is_active: 1 },
    { id: 14, category_id: 4, name: 'Hot Towel Shave', description: 'Classic hot towel straight razor shave.', price: 700, duration: 30, category: 'Beard & Shaving', gender_category: 'male', staff_role: 'Barber', products_used: 'Razor, Hot Towel', benefits: 'Smooth clean shave', image: 'https://images.unsplash.com/photo-1599351431202-1e0f0137899a?w=600', is_active: 1 },
  ] as Service[],

  team: [
    { id: 1, user_id: 3, specialization: 'Hair, makeup, and bridal styling', experience_years: 6, salary: 45000, commission_rate: 15, shift_start: '10:00:00', shift_end: '19:00:00', bio: 'Senior stylist focused on bridal and event looks.' },
    { id: 2, user_id: 4, specialization: 'Men grooming and beard styling', experience_years: 5, salary: 40000, commission_rate: 12.5, shift_start: '09:00:00', shift_end: '18:00:00', bio: 'Barber specializing in modern cuts and grooming.' },
    { id: 3, user_id: 5, specialization: 'Front desk and customer support', experience_years: 2, salary: 30000, commission_rate: 0, shift_start: '09:00:00', shift_end: '17:00:00', bio: 'Reception and appointment coordination.' },
  ] as TeamMember[],

  appointments: [
    { id: 1, customer_id: 2, service_id: 1, staff_id: 3, appointment_date: isoDateOffset(0), appointment_time: '11:00:00', status: 'pending', notes: 'First visit.', booking_source: 'website', created_at: nowIso() },
    { id: 2, customer_id: 2, service_id: 4, staff_id: 3, appointment_date: isoDateOffset(1), appointment_time: '14:00:00', status: 'confirmed', notes: 'Sensitive skin.', booking_source: 'website', created_at: nowIso() },
  ] as Appointment[],

  payments: [
    { id: 1, user_id: 2, appointment_id: 1, invoice_number: 'INV-1001', amount: 500, discount: 0, total_amount: 500, payment_method: 'cash', payment_status: 'unpaid', payment_date: nowIso(), created_at: nowIso() },
    { id: 2, user_id: 2, appointment_id: 2, invoice_number: 'INV-1002', amount: 1500, discount: 0, total_amount: 1500, payment_method: 'card', payment_status: 'paid', payment_date: nowIso(), created_at: nowIso() },
  ] as Payment[],

  inventory: [
    { id: 1, product_name: 'Keratin Shampoo', category: 'Hair Care', quantity: 18, low_stock_threshold: 5, unit_price: 12, supplier: 'Beauty Supply Co', last_restocked: null },
    { id: 2, product_name: 'Hair Color Cream', category: 'Hair Color', quantity: 4, low_stock_threshold: 6, unit_price: 8.5, supplier: 'ColorPro', last_restocked: null },
    { id: 3, product_name: 'Facial Cleanser', category: 'Skin Care', quantity: 12, low_stock_threshold: 5, unit_price: 10, supplier: 'Glow Labs', last_restocked: null },
    { id: 4, product_name: 'Nail Polish Set', category: 'Nails', quantity: 3, low_stock_threshold: 5, unit_price: 18, supplier: 'Nail House', last_restocked: null },
  ] as InventoryItem[],

  membership_plans: [
    { id: 1, name: 'Silver Glow', description: 'Basic monthly salon care plan.', price: 49, duration_months: 1, discount_percent: 10, features: 'One haircut, 10% off services, priority booking', benefits: 'One haircut, 10% off services, priority booking', offer_title: null, offer_valid_until: null, is_active: 1 },
    { id: 2, name: 'Gold Elegance', description: 'Best value for regular customers.', price: 99, duration_months: 1, discount_percent: 15, features: 'Two services, 15% off products, priority booking, dashboard access', benefits: 'Two services, 15% off products, priority booking, dashboard access', offer_title: null, offer_valid_until: null, is_active: 1 },
    { id: 3, name: 'Platinum Elite', description: 'Ultimate luxury with AI hairstyle visualization.', price: 199, duration_months: 1, discount_percent: 25, features: 'AI Try-On, VIP booking, 25% off services, priority stylists, dashboard access', benefits: 'AI Try-On, VIP booking, 25% off services, priority stylists, dashboard access', offer_title: null, offer_valid_until: null, is_active: 1 },
    { id: 4, name: 'Bridal Premium', description: 'Premium event preparation package.', price: 249, duration_months: 3, discount_percent: 20, features: 'Trial makeup, bridal consultation, 20% off add-ons', benefits: 'Trial makeup, bridal consultation, 20% off add-ons', offer_title: null, offer_valid_until: null, is_active: 1 },
  ] as MembershipPlan[],

  user_memberships: [] as UserMembership[],

  gallery: [
    { id: 1, service_id: 2, title: 'Bridal Makeup Look', description: 'Soft glam bridal transformation.', image: '/assets/images/salon_bridal_makeup_1795945035982.jpg', category: 'Makeup', status: 'active', is_featured: 1, created_at: nowIso() },
    { id: 2, service_id: 3, title: 'Beard Styling', description: 'Precision beard and haircut combo.', image: 'https://images.unsplash.com/photo-1585747860715-2ba37e788b70?w=600', category: 'Beard Styling', status: 'active', is_featured: 1, created_at: nowIso() },
    { id: 3, service_id: 1, title: 'Men Haircut', description: 'Classic modern men haircut.', image: 'https://images.unsplash.com/photo-1503951914875-452162b0f3f1?w=600', category: "Men's Haircuts", status: 'active', is_featured: 1, created_at: nowIso() },
    { id: 4, service_id: 5, title: 'Nail Art & Beauty Care', description: 'Luxury nail art session.', image: 'https://images.unsplash.com/photo-1595476108010-b4d1f102b1b1?w=600', category: 'Manicure & Pedicure', status: 'active', is_featured: 1, created_at: nowIso() },
    { id: 5, service_id: 11, title: 'Women Hairstyle', description: 'Elegant layered hairstyle.', image: 'https://images.unsplash.com/photo-1522337360788-8b13dee7a37e?w=600', category: 'Hairstyles', status: 'active', is_featured: 1, created_at: nowIso() },
    { id: 6, service_id: 12, title: 'Hair Color Transformation', description: 'Bold hair color for men.', image: '/assets/images/salon_hair_color_men_1795945036793.jpg', category: 'Hair Coloring', status: 'active', is_featured: 0, created_at: nowIso() },
    { id: 7, service_id: 13, title: 'Women Hair Coloring', description: 'Premium hair color result.', image: '/assets/images/salon_hair_color_women_1795945038145.jpg', category: 'Hair Coloring', status: 'active', is_featured: 0, created_at: nowIso() },
    { id: 8, service_id: 9, title: 'Party Makeup Glam', description: 'Glamorous party makeup look.', image: 'https://images.unsplash.com/photo-1512496015851-a90fb38ba796?w=600', category: 'Makeup', status: 'active', is_featured: 0, created_at: nowIso() },
  ] as GalleryItem[],

  gallery_likes: new Set<string>(),
  gallery_saves: new Set<string>(),

  feedback: [
    { id: 1, user_id: 2, rating: 5, comment: 'Lovely service and friendly staff.', is_approved: 1, created_at: nowIso() },
  ] as FeedbackItem[],

  feedback_submissions: [] as FeedbackSubmission[],
  contact_messages: [] as ContactMessage[],
  ai_generations: [] as AiGeneration[],

  site_settings: new Map<string, string>([
    ['salon_name', 'Elegance Salon'],
    ['address', 'ABC Salon, Gulshan-e-Iqbal, Karachi'],
    ['phone', '+92 300 1234567'],
    ['email', 'info@abcsalon.com'],
    ['weekday_hours', 'Monday - Saturday: 10:00 AM - 10:00 PM'],
    ['sunday_hours', 'Sunday: 12:00 PM - 8:00 PM'],
    ['ai_enabled', '1'],
    ['gemini_image_model', process.env.GEMINI_IMAGE_MODEL || 'gemini-3.1-flash-lite-image'],
    ['gemini_chat_model', process.env.GEMINI_CHAT_MODEL || 'gemini-4-hydrogen'],
  ]),
};

export const dbMeta = {
  instanceId: crypto.randomUUID(),
  revision: 0,
  hydratedFromClient: false,
};

export function markDbDirty(): void {
  dbMeta.revision += 1;
  scheduleMysqlSync(db);
}

export function repairLegacyMediaUrls(): boolean {
  let changed = false;
  const fixUrl = (url: string | null | undefined, fallback = ''): string => {
    const res = repairMediaUrl(url, fallback);
    if (res.changed) changed = true;
    return res.url;
  };

  for (const t of db.themes) {
    if (t.gender_category === 'male' && /unsplash\.com/i.test(t.banner_image || '')) {
      t.banner_image = '/assets/images/hero_men_salon_1795945037809.jpg';
      changed = true;
    } else if (t.gender_category === 'female' && /unsplash\.com/i.test(t.banner_image || '')) {
      t.banner_image = '/assets/images/hero_women_salon_1795945037737.jpg';
      changed = true;
    }
  }
  for (const s of db.services) {
    s.image = fixUrl(s.image, s.gender_category === 'male' ? '/assets/images/hero_men_salon_1795945037809.jpg' : '/assets/images/hero_women_salon_1795945037737.jpg');
  }
  for (const g of db.gallery) {
    g.image = fixUrl(g.image, '/assets/images/salon_hair_color_women_1795945038145.jpg');
  }
  return changed;
}

export async function initializeDatabase(): Promise<boolean> {
  const mysql = await initMysqlStore(db);
  if (repairLegacyMediaUrls() && mysql) {
    scheduleMysqlSync(db);
  }
  return mysql;
}

export function exportDbSnapshot() {
  return {
    instanceId: dbMeta.instanceId,
    revision: dbMeta.revision,
    mysqlActive: isMysqlActive(),
    collections: {
      themes: db.themes,
      users: db.users.map(({ password: _password, ...safe }) => safe),
      service_categories: db.service_categories,
      services: db.services,
      team: db.team,
      appointments: db.appointments,
      payments: db.payments,
      inventory: db.inventory,
      membership_plans: db.membership_plans,
      user_memberships: db.user_memberships,
      gallery: db.gallery,
      gallery_likes: Array.from(db.gallery_likes),
      gallery_saves: Array.from(db.gallery_saves),
      feedback: db.feedback,
      feedback_submissions: db.feedback_submissions,
      contact_messages: db.contact_messages,
      ai_generations: db.ai_generations,
      site_settings: Array.from(db.site_settings.entries()),
    },
  };
}

export function hydrateDbSnapshot(collections: Record<string, any>): boolean {
  if (!collections || dbMeta.revision > 0 || dbMeta.hydratedFromClient || isMysqlActive()) {
    return false;
  }

  if (Array.isArray(collections.services) && collections.services.length) {
    db.services = collections.services;
  }
  if (Array.isArray(collections.service_categories) && collections.service_categories.length) {
    db.service_categories = collections.service_categories;
  }
  if (Array.isArray(collections.team) && collections.team.length) {
    db.team = collections.team;
  }
  if (Array.isArray(collections.appointments)) {
    db.appointments = collections.appointments;
  }
  if (Array.isArray(collections.payments)) {
    db.payments = collections.payments;
  }
  if (Array.isArray(collections.inventory) && collections.inventory.length) {
    db.inventory = collections.inventory;
  }
  if (Array.isArray(collections.membership_plans) && collections.membership_plans.length) {
    db.membership_plans = collections.membership_plans;
  }
  if (Array.isArray(collections.user_memberships)) {
    db.user_memberships = collections.user_memberships;
  }
  if (Array.isArray(collections.gallery) && collections.gallery.length) {
    db.gallery = collections.gallery;
  }
  if (Array.isArray(collections.gallery_likes)) {
    db.gallery_likes = new Set(collections.gallery_likes.map(String));
  }
  if (Array.isArray(collections.gallery_saves)) {
    db.gallery_saves = new Set(collections.gallery_saves.map(String));
  }
  if (Array.isArray(collections.feedback)) {
    db.feedback = collections.feedback;
  }
  if (Array.isArray(collections.feedback_submissions)) {
    db.feedback_submissions = collections.feedback_submissions;
  }
  if (Array.isArray(collections.contact_messages)) {
    db.contact_messages = collections.contact_messages;
  }
  if (Array.isArray(collections.ai_generations)) {
    db.ai_generations = collections.ai_generations;
  }
  if (Array.isArray(collections.site_settings)) {
    for (const entry of collections.site_settings) {
      if (Array.isArray(entry) && entry.length === 2) {
        db.site_settings.set(String(entry[0]), String(entry[1]));
      }
    }
  }
  if (Array.isArray(collections.users)) {
    for (const incoming of collections.users) {
      if (!incoming || !incoming.email) continue;
      const existing = db.users.find((u) => u.id === incoming.id || u.email.toLowerCase() === String(incoming.email).toLowerCase());
      if (existing) {
        existing.full_name = String(incoming.full_name || existing.full_name);
        existing.phone = incoming.phone ?? existing.phone;
        existing.gender = incoming.gender || existing.gender;
        existing.role = incoming.role || existing.role;
        existing.is_active = typeof incoming.is_active === 'number' ? incoming.is_active : existing.is_active;
      } else {
        db.users.push({
          id: Number(incoming.id) || nextId(db.users),
          full_name: String(incoming.full_name || 'Customer'),
          email: String(incoming.email),
          password: DEFAULT_HASH,
          phone: incoming.phone || null,
          gender: incoming.gender || 'female',
          role: incoming.role || 'user',
          profile_picture: incoming.profile_picture || null,
          is_active: typeof incoming.is_active === 'number' ? incoming.is_active : 1,
          created_at: String(incoming.created_at || nowIso()),
        });
      }
    }
  }

  repairLegacyMediaUrls();
  dbMeta.hydratedFromClient = true;
  dbMeta.revision += 1;
  return true;
}

export function nextId(items: { id: number }[]): number {
  return items.reduce((max, item) => Math.max(max, item.id), 0) + 1;
}

export function verifyPassword(plain: string, stored: string): boolean {
  if (!stored) return false;
  if (stored.startsWith('$2y$') || stored.startsWith('$2a$') || stored.startsWith('$2b$')) {
    const normalized = stored.replace(/^\$2y\$/, '$2a$');
    return bcrypt.compareSync(plain, normalized);
  }
  return plain === stored;
}

export function hashPassword(plain: string): string {
  return bcrypt.hashSync(plain, 10);
}

export function membershipNormalizeTier(planName: string): 'platinum' | 'gold' | 'silver' | 'free' {
  const name = planName.toLowerCase().trim();
  if (name.includes('platinum')) return 'platinum';
  if (name.includes('gold')) return 'gold';
  if (name.includes('silver')) return 'silver';
  if (name.includes('bridal')) return 'gold';
  return 'free';
}

export function membershipTierBenefits(tier: string): string[] {
  switch (tier) {
    case 'platinum':
      return ['10% discount', 'Priority booking', 'Customer dashboard', 'AI Try-On hairstyle preview', 'VIP stylists'];
    case 'gold':
      return ['15% discount', 'Priority booking', 'Customer dashboard', 'Two free services/month'];
    case 'silver':
      return ['10% off services', 'Priority booking', 'One free haircut/month'];
    default:
      return [];
  }
}

export function getUserMembership(userId: number) {
  const today = new Date().toISOString().slice(0, 10);
  const active = db.user_memberships
    .filter((m) => m.user_id === userId && m.status === 'active' && m.payment_status === 'paid' && (!m.end_date || m.end_date >= today))
    .sort((a, b) => (b.end_date || '').localeCompare(a.end_date || ''))[0];
  if (!active) return null;
  const plan = db.membership_plans.find((p) => p.id === active.plan_id);
  if (!plan) return null;
  const tier = membershipNormalizeTier(plan.name);
  return {
    membership_id: active.id,
    plan_id: active.plan_id,
    start_date: active.start_date,
    end_date: active.end_date,
    status: active.status,
    payment_status: active.payment_status,
    plan_name: plan.name,
    benefits: plan.features || plan.benefits || '',
    discount_percent: plan.discount_percent,
    tier,
  };
}

export function getUserPendingMembership(userId: number) {
  const pending = db.user_memberships
    .filter((m) => m.user_id === userId && m.status === 'pending')
    .sort((a, b) => b.created_at.localeCompare(a.created_at))[0];
  if (!pending) return null;
  const plan = db.membership_plans.find((p) => p.id === pending.plan_id);
  if (!plan) return null;
  return {
    application_id: pending.id,
    plan_id: pending.plan_id,
    payment_method: pending.payment_method,
    created_at: pending.created_at,
    plan_name: plan.name,
    price: plan.price,
    tier: membershipNormalizeTier(plan.name),
  };
}

export function userIsPlatinum(userId: number, role?: string): boolean {
  if (role === 'admin') return true;
  const m = getUserMembership(userId);
  return Boolean(m && m.tier === 'platinum');
}

export function userHasDashboardAccess(userId: number, role?: string): boolean {
  if (role === 'admin') return true;
  const m = getUserMembership(userId);
  return Boolean(m && (m.tier === 'gold' || m.tier === 'platinum'));
}

export function aiFeatureEnabled(): boolean {
  const val = db.site_settings.get('ai_enabled');
  return val === undefined || val === '1' || val.toLowerCase() === 'true';
}

export function approveMembershipApplication(applicationId: number, adminNote: string | null = null): boolean {
  const app = db.user_memberships.find((m) => m.id === applicationId && m.status === 'pending');
  if (!app) return false;
  const plan = db.membership_plans.find((p) => p.id === app.plan_id);
  const months = plan ? plan.duration_months : 1;
  const start = new Date();
  const end = new Date(start);
  end.setMonth(end.getMonth() + months);

  for (const existing of db.user_memberships) {
    if (existing.user_id === app.user_id && existing.status === 'active' && existing.id !== applicationId) {
      existing.status = 'expired';
    }
  }
  app.status = 'active';
  app.payment_status = 'paid';
  app.start_date = start.toISOString().slice(0, 10);
  app.end_date = end.toISOString().slice(0, 10);
  app.admin_note = adminNote;
  app.approved_at = nowIso();
  markDbDirty();
  return true;
}

export function rejectMembershipApplication(applicationId: number, adminNote: string | null = null): boolean {
  const app = db.user_memberships.find((m) => m.id === applicationId && m.status === 'pending');
  if (!app) return false;
  app.status = 'rejected';
  app.admin_note = adminNote;
  markDbDirty();
  return true;
}
