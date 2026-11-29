import mysql, { Pool, RowDataPacket } from 'mysql2/promise';

let pool: Pool | null = null;
let mysqlAvailable: boolean | null = null;
let syncTimer: ReturnType<typeof setTimeout> | null = null;
let syncing = false;
let pendingSync = false;

export interface PersistableDb {
  themes: Array<Record<string, any>>;
  users: Array<Record<string, any>>;
  service_categories: Array<Record<string, any>>;
  services: Array<Record<string, any>>;
  team: Array<Record<string, any>>;
  appointments: Array<Record<string, any>>;
  payments: Array<Record<string, any>>;
  inventory: Array<Record<string, any>>;
  membership_plans: Array<Record<string, any>>;
  user_memberships: Array<Record<string, any>>;
  gallery: Array<Record<string, any>>;
  gallery_likes: Set<string>;
  gallery_saves: Set<string>;
  feedback: Array<Record<string, any>>;
  feedback_submissions: Array<Record<string, any>>;
  contact_messages: Array<Record<string, any>>;
  ai_generations: Array<Record<string, any>>;
  site_settings: Map<string, string>;
}

const SCHEMA_STATEMENTS = [
  `CREATE TABLE IF NOT EXISTS themes (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(100) NOT NULL,
    gender_category ENUM('male','female') NOT NULL UNIQUE,
    primary_color VARCHAR(20) NOT NULL,
    secondary_color VARCHAR(20) NOT NULL,
    logo VARCHAR(80) NOT NULL,
    banner_image VARCHAR(500) NOT NULL,
    description TEXT NULL
  ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4`,
  `CREATE TABLE IF NOT EXISTS users (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    full_name VARCHAR(150) NOT NULL,
    email VARCHAR(180) NOT NULL UNIQUE,
    password VARCHAR(255) NOT NULL,
    phone VARCHAR(40) NULL,
    gender ENUM('male','female','other') NOT NULL DEFAULT 'female',
    role ENUM('admin','user','stylist','receptionist','customer') NOT NULL DEFAULT 'user',
    profile_picture VARCHAR(500) NULL,
    is_active TINYINT(1) NOT NULL DEFAULT 1,
    created_at VARCHAR(32) NOT NULL
  ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4`,
  `CREATE TABLE IF NOT EXISTS service_categories (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(120) NOT NULL,
    gender ENUM('male','female','unisex') NOT NULL DEFAULT 'unisex'
  ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4`,
  `CREATE TABLE IF NOT EXISTS services (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    category_id INT UNSIGNED NULL,
    name VARCHAR(150) NOT NULL,
    description TEXT NULL,
    price DECIMAL(10,2) NOT NULL DEFAULT 0.00,
    duration INT NOT NULL DEFAULT 30,
    category VARCHAR(120) NULL,
    gender_category ENUM('male','female','unisex') NOT NULL DEFAULT 'unisex',
    staff_role VARCHAR(120) NULL,
    products_used TEXT NULL,
    benefits TEXT NULL,
    image VARCHAR(500) NULL,
    is_active TINYINT(1) NOT NULL DEFAULT 1
  ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4`,
  `CREATE TABLE IF NOT EXISTS team (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    user_id INT UNSIGNED NOT NULL,
    specialization VARCHAR(150) NULL,
    experience_years INT NOT NULL DEFAULT 0,
    salary DECIMAL(10,2) NOT NULL DEFAULT 0.00,
    commission_rate DECIMAL(5,2) NOT NULL DEFAULT 0.00,
    shift_start VARCHAR(20) NOT NULL DEFAULT '09:00',
    shift_end VARCHAR(20) NOT NULL DEFAULT '18:00',
    bio TEXT NULL
  ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4`,
  `CREATE TABLE IF NOT EXISTS appointments (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    customer_id INT UNSIGNED NOT NULL,
    service_id INT UNSIGNED NOT NULL,
    staff_id INT UNSIGNED NULL,
    appointment_date VARCHAR(20) NOT NULL,
    appointment_time VARCHAR(20) NOT NULL,
    status ENUM('pending','confirmed','completed','cancelled','rescheduled') NOT NULL DEFAULT 'pending',
    notes TEXT NULL,
    booking_source VARCHAR(50) NOT NULL DEFAULT 'website',
    created_at VARCHAR(32) NOT NULL
  ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4`,
  `CREATE TABLE IF NOT EXISTS payments (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    user_id INT UNSIGNED NOT NULL,
    appointment_id INT UNSIGNED NULL,
    invoice_number VARCHAR(80) NOT NULL,
    amount DECIMAL(10,2) NOT NULL DEFAULT 0.00,
    discount DECIMAL(10,2) NOT NULL DEFAULT 0.00,
    total_amount DECIMAL(10,2) NOT NULL DEFAULT 0.00,
    payment_method ENUM('cash','card','online') NOT NULL DEFAULT 'cash',
    payment_status ENUM('paid','unpaid','partial') NOT NULL DEFAULT 'unpaid',
    payment_date VARCHAR(32) NOT NULL,
    created_at VARCHAR(32) NOT NULL
  ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4`,
  `CREATE TABLE IF NOT EXISTS inventory (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    product_name VARCHAR(150) NOT NULL,
    category VARCHAR(100) NULL,
    quantity INT NOT NULL DEFAULT 0,
    low_stock_threshold INT NOT NULL DEFAULT 5,
    unit_price DECIMAL(10,2) NOT NULL DEFAULT 0.00,
    supplier VARCHAR(150) NULL,
    last_restocked VARCHAR(20) NULL
  ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4`,
  `CREATE TABLE IF NOT EXISTS membership_plans (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(120) NOT NULL,
    description TEXT NULL,
    price DECIMAL(10,2) NOT NULL DEFAULT 0.00,
    duration_months INT NOT NULL DEFAULT 1,
    discount_percent DECIMAL(5,2) NOT NULL DEFAULT 0.00,
    features TEXT NULL,
    benefits TEXT NULL,
    offer_title VARCHAR(160) NULL,
    offer_valid_until VARCHAR(20) NULL,
    is_active TINYINT(1) NOT NULL DEFAULT 1
  ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4`,
  `CREATE TABLE IF NOT EXISTS user_memberships (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    user_id INT UNSIGNED NOT NULL,
    plan_id INT UNSIGNED NOT NULL,
    start_date VARCHAR(20) NULL,
    end_date VARCHAR(20) NULL,
    payment_method VARCHAR(50) NOT NULL DEFAULT 'cash',
    payment_status ENUM('pending','paid','failed') NOT NULL DEFAULT 'pending',
    status ENUM('pending','active','rejected','expired','cancelled') NOT NULL DEFAULT 'pending',
    admin_note TEXT NULL,
    approved_at VARCHAR(32) NULL,
    created_at VARCHAR(32) NOT NULL
  ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4`,
  `CREATE TABLE IF NOT EXISTS gallery (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    service_id INT UNSIGNED NULL,
    title VARCHAR(160) NOT NULL,
    description TEXT NULL,
    image VARCHAR(500) NOT NULL,
    category VARCHAR(120) NOT NULL,
    status ENUM('active','inactive') NOT NULL DEFAULT 'active',
    is_featured TINYINT(1) NOT NULL DEFAULT 0,
    created_at VARCHAR(32) NOT NULL
  ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4`,
  `CREATE TABLE IF NOT EXISTS gallery_likes (
    user_id INT UNSIGNED NOT NULL,
    gallery_id INT UNSIGNED NOT NULL,
    PRIMARY KEY (user_id, gallery_id)
  ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4`,
  `CREATE TABLE IF NOT EXISTS gallery_saves (
    user_id INT UNSIGNED NOT NULL,
    gallery_id INT UNSIGNED NOT NULL,
    PRIMARY KEY (user_id, gallery_id)
  ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4`,
  `CREATE TABLE IF NOT EXISTS feedback (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    user_id INT UNSIGNED NOT NULL,
    rating INT NOT NULL DEFAULT 5,
    comment TEXT NULL,
    is_approved TINYINT(1) NOT NULL DEFAULT 1,
    created_at VARCHAR(32) NOT NULL
  ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4`,
  `CREATE TABLE IF NOT EXISTS feedback_submissions (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    customer_name VARCHAR(150) NOT NULL,
    contact_info VARCHAR(180) NULL,
    service_id INT UNSIGNED NULL,
    staff_id INT UNSIGNED NULL,
    rating INT NOT NULL DEFAULT 5,
    comments TEXT NOT NULL,
    visit_date VARCHAR(20) NULL,
    recommend ENUM('yes','no') NULL,
    status ENUM('new','approved','hidden') NOT NULL DEFAULT 'new',
    created_at VARCHAR(32) NOT NULL
  ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4`,
  `CREATE TABLE IF NOT EXISTS contact_messages (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(150) NOT NULL,
    email VARCHAR(180) NOT NULL,
    phone VARCHAR(40) NOT NULL,
    subject VARCHAR(180) NOT NULL,
    message TEXT NOT NULL,
    preferred_contact VARCHAR(40) NULL,
    status ENUM('new','read','replied','closed') NOT NULL DEFAULT 'new',
    created_at VARCHAR(32) NOT NULL
  ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4`,
  `CREATE TABLE IF NOT EXISTS ai_generations (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    user_id INT UNSIGNED NOT NULL,
    membership_id INT UNSIGNED NULL,
    style_id INT UNSIGNED NULL,
    gallery_id INT UNSIGNED NULL,
    original_image VARCHAR(500) NOT NULL,
    generated_image VARCHAR(500) NOT NULL,
    prompt TEXT NOT NULL,
    gender VARCHAR(30) NOT NULL,
    face_shape VARCHAR(40) NOT NULL,
    hair_length VARCHAR(40) NOT NULL,
    style_name VARCHAR(150) NOT NULL,
    created_at VARCHAR(32) NOT NULL
  ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4`,
  `CREATE TABLE IF NOT EXISTS site_settings (
    setting_key VARCHAR(80) PRIMARY KEY,
    setting_value TEXT NULL
  ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4`,
];

function getPool(): Pool | null {
  const host = (process.env.DB_HOST || '').trim();
  const database = (process.env.DB_NAME || '').trim();
  const user = (process.env.DB_USER || '').trim();
  if (!host || !database || !user) {
    return null;
  }
  if (!pool) {
    pool = mysql.createPool({
      host,
      port: Number(process.env.DB_PORT || 3306),
      user,
      password: process.env.DB_PASS ?? process.env.DB_PASSWORD ?? '',
      database,
      waitForConnections: true,
      connectionLimit: 5,
      connectTimeout: 2000,
    });
  }
  return pool;
}

export function isMysqlActive(): boolean {
  return mysqlAvailable === true;
}

export async function initMysqlStore(store: PersistableDb): Promise<boolean> {
  const p = getPool();
  if (!p) {
    mysqlAvailable = false;
    return false;
  }
  try {
    await p.query('SELECT 1');
    for (const stmt of SCHEMA_STATEMENTS) {
      await p.query(stmt);
    }

    const [userRows] = await p.query<RowDataPacket[]>('SELECT COUNT(*) AS cnt FROM users');
    const existingCount = Number(userRows[0]?.cnt || 0);
    if (existingCount === 0) {
      await writeFullStateToMysql(p, store);
    } else {
      await loadFullStateFromMysql(p, store);
    }
    mysqlAvailable = true;
    return true;
  } catch {
    mysqlAvailable = false;
    return false;
  }
}

async function loadFullStateFromMysql(p: Pool, store: PersistableDb): Promise<void> {
  const loadRows = async (table: string) => {
    const [rows] = await p.query<RowDataPacket[]>(`SELECT * FROM ${table}`);
    return rows.map((r) => ({ ...r }));
  };

  const themes = await loadRows('themes');
  if (themes.length) store.themes = themes;

  const users = await loadRows('users');
  if (users.length) store.users = users;

  const cats = await loadRows('service_categories');
  if (cats.length) store.service_categories = cats;

  const services = await loadRows('services');
  if (services.length) {
    store.services = services.map((s) => ({ ...s, price: Number(s.price), duration: Number(s.duration) }));
  }

  const team = await loadRows('team');
  if (team.length) {
    store.team = team.map((t) => ({
      ...t,
      experience_years: Number(t.experience_years),
      salary: Number(t.salary),
      commission_rate: Number(t.commission_rate),
    }));
  }

  store.appointments = await loadRows('appointments');
  store.payments = (await loadRows('payments')).map((pay) => ({
    ...pay,
    amount: Number(pay.amount),
    discount: Number(pay.discount),
    total_amount: Number(pay.total_amount),
  }));
  store.inventory = (await loadRows('inventory')).map((inv) => ({
    ...inv,
    quantity: Number(inv.quantity),
    low_stock_threshold: Number(inv.low_stock_threshold),
    unit_price: Number(inv.unit_price),
  }));

  const plans = await loadRows('membership_plans');
  if (plans.length) {
    store.membership_plans = plans.map((pl) => ({
      ...pl,
      price: Number(pl.price),
      duration_months: Number(pl.duration_months),
      discount_percent: Number(pl.discount_percent),
    }));
  }

  store.user_memberships = await loadRows('user_memberships');
  const gallery = await loadRows('gallery');
  if (gallery.length) store.gallery = gallery;

  const likes = await loadRows('gallery_likes');
  store.gallery_likes = new Set(likes.map((l) => `${l.user_id}:${l.gallery_id}`));

  const saves = await loadRows('gallery_saves');
  store.gallery_saves = new Set(saves.map((s) => `${s.user_id}:${s.gallery_id}`));

  store.feedback = await loadRows('feedback');
  store.feedback_submissions = await loadRows('feedback_submissions');
  store.contact_messages = await loadRows('contact_messages');
  store.ai_generations = await loadRows('ai_generations');

  const settings = await loadRows('site_settings');
  for (const row of settings) {
    if (row.setting_key && row.setting_value !== null && row.setting_value !== undefined) {
      store.site_settings.set(String(row.setting_key), String(row.setting_value));
    }
  }
}

async function writeFullStateToMysql(p: Pool, store: PersistableDb): Promise<void> {
  const conn = await p.getConnection();
  try {
    await conn.beginTransaction();

    const replaceTable = async (table: string, cols: string[], rows: Array<Record<string, any>>) => {
      await conn.query(`DELETE FROM ${table}`);
      if (!rows.length) return;
      const placeholders = `(${cols.map(() => '?').join(', ')})`;
      const sql = `INSERT INTO ${table} (${cols.join(', ')}) VALUES ${placeholders}`;
      for (const row of rows) {
        await conn.query(sql, cols.map((c) => (row[c] === undefined ? null : row[c])));
      }
    };

    await replaceTable('themes', ['id', 'name', 'gender_category', 'primary_color', 'secondary_color', 'logo', 'banner_image', 'description'], store.themes);
    await replaceTable('users', ['id', 'full_name', 'email', 'password', 'phone', 'gender', 'role', 'profile_picture', 'is_active', 'created_at'], store.users);
    await replaceTable('service_categories', ['id', 'name', 'gender'], store.service_categories);
    await replaceTable('services', ['id', 'category_id', 'name', 'description', 'price', 'duration', 'category', 'gender_category', 'staff_role', 'products_used', 'benefits', 'image', 'is_active'], store.services);
    await replaceTable('team', ['id', 'user_id', 'specialization', 'experience_years', 'salary', 'commission_rate', 'shift_start', 'shift_end', 'bio'], store.team);
    await replaceTable('appointments', ['id', 'customer_id', 'service_id', 'staff_id', 'appointment_date', 'appointment_time', 'status', 'notes', 'booking_source', 'created_at'], store.appointments);
    await replaceTable('payments', ['id', 'user_id', 'appointment_id', 'invoice_number', 'amount', 'discount', 'total_amount', 'payment_method', 'payment_status', 'payment_date', 'created_at'], store.payments);
    await replaceTable('inventory', ['id', 'product_name', 'category', 'quantity', 'low_stock_threshold', 'unit_price', 'supplier', 'last_restocked'], store.inventory);
    await replaceTable('membership_plans', ['id', 'name', 'description', 'price', 'duration_months', 'discount_percent', 'features', 'benefits', 'offer_title', 'offer_valid_until', 'is_active'], store.membership_plans);
    await replaceTable('user_memberships', ['id', 'user_id', 'plan_id', 'start_date', 'end_date', 'payment_method', 'payment_status', 'status', 'admin_note', 'approved_at', 'created_at'], store.user_memberships);
    await replaceTable('gallery', ['id', 'service_id', 'title', 'description', 'image', 'category', 'status', 'is_featured', 'created_at'], store.gallery);

    const likes = Array.from(store.gallery_likes).map((k) => {
      const [user_id, gallery_id] = k.split(':').map(Number);
      return { user_id, gallery_id };
    });
    await replaceTable('gallery_likes', ['user_id', 'gallery_id'], likes);

    const saves = Array.from(store.gallery_saves).map((k) => {
      const [user_id, gallery_id] = k.split(':').map(Number);
      return { user_id, gallery_id };
    });
    await replaceTable('gallery_saves', ['user_id', 'gallery_id'], saves);

    await replaceTable('feedback', ['id', 'user_id', 'rating', 'comment', 'is_approved', 'created_at'], store.feedback);
    await replaceTable('feedback_submissions', ['id', 'customer_name', 'contact_info', 'service_id', 'staff_id', 'rating', 'comments', 'visit_date', 'recommend', 'status', 'created_at'], store.feedback_submissions);
    await replaceTable('contact_messages', ['id', 'name', 'email', 'phone', 'subject', 'message', 'preferred_contact', 'status', 'created_at'], store.contact_messages);
    await replaceTable('ai_generations', ['id', 'user_id', 'membership_id', 'style_id', 'gallery_id', 'original_image', 'generated_image', 'prompt', 'gender', 'face_shape', 'hair_length', 'style_name', 'created_at'], store.ai_generations);

    const settingRows = Array.from(store.site_settings.entries()).map(([setting_key, setting_value]) => ({
      setting_key,
      setting_value,
    }));
    await replaceTable('site_settings', ['setting_key', 'setting_value'], settingRows);

    await conn.commit();
  } catch (err) {
    await conn.rollback();
    throw err;
  } finally {
    conn.release();
  }
}

export function scheduleMysqlSync(store: PersistableDb): void {
  if (mysqlAvailable !== true) return;
  if (syncTimer) clearTimeout(syncTimer);
  syncTimer = setTimeout(async () => {
    if (syncing) {
      pendingSync = true;
      return;
    }
    syncing = true;
    try {
      const p = getPool();
      if (p) await writeFullStateToMysql(p, store);
    } catch (err) {
      console.error('MySQL sync failed:', err);
    } finally {
      syncing = false;
      if (pendingSync) {
        pendingSync = false;
        scheduleMysqlSync(store);
      }
    }
  }, 150);
}
