const path = require('path');
const fs = require('fs');
const crypto = require('crypto');

const ROOT = path.resolve(__dirname, '..');
const ENV_FILE = path.join(ROOT, '.env');
if (fs.existsSync(ENV_FILE) && typeof process.loadEnvFile === 'function') {
  process.loadEnvFile(ENV_FILE);
}

const DATA_DIR = path.join(ROOT, 'data');
const VIDEOS_DIR = path.join(DATA_DIR, 'videos');
const CHUNKS_DIR = path.join(DATA_DIR, 'chunks');
const LOGOS_DIR = path.join(DATA_DIR, 'logos');
const DB_FILE = path.join(DATA_DIR, 'db.json');

for (const dir of [DATA_DIR, VIDEOS_DIR, CHUNKS_DIR, LOGOS_DIR]) {
  if (!fs.existsSync(dir)) {
    fs.mkdirSync(dir, { recursive: true });
  }
}

// Updated plan specs matching exact final requirements:
// Free: 50 videos/month, 7 days storage
// Pro $29/mo: Unlimited videos, 90 days storage
// Pro+ $59/mo: Unlimited videos, 365 days storage, Evidence PDF
const PLANS = {
  free: {
    id: 'free',
    name: 'Free',
    price: 0,
    monthlyVideoLimit: 50,
    retentionDays: 7,
    evidencePdf: false,
    features: [
      '50 videos per month',
      '7-day private cloud storage',
      'A6 QR slip PDF (single & bulk)',
      'Email alerts on video & claims'
    ]
  },
  pro: {
    id: 'pro',
    name: 'Pro',
    price: 29,
    monthlyVideoLimit: null,
    retentionDays: 90,
    evidencePdf: false,
    features: [
      'Unlimited videos',
      '90-day private cloud storage',
      'Resumable chunked mobile upload',
      'Priority email alerts & bulk QR slips'
    ]
  },
  pro_plus: {
    id: 'pro_plus',
    name: 'Pro+',
    price: 59,
    monthlyVideoLimit: null,
    retentionDays: 365,
    evidencePdf: true,
    features: [
      'Unlimited videos',
      '365-day private cloud storage',
      'Evidence PDF export (SHA-256)',
      'Secure expiring evidence share link'
    ]
  }
};

// Persistent runtime signing secret fallback (prefer SIGNING_SECRET in .env for production)
const SECRET_FILE = path.join(DATA_DIR, '.signing-secret');
function getSigningSecret() {
  if (process.env.SIGNING_SECRET) return process.env.SIGNING_SECRET;
  if (fs.existsSync(SECRET_FILE)) return fs.readFileSync(SECRET_FILE, 'utf8').trim();
  const s = crypto.randomBytes(32).toString('hex');
  fs.writeFileSync(SECRET_FILE, s, 'utf8');
  return s;
}

module.exports = {
  ROOT,
  DATA_DIR,
  VIDEOS_DIR,
  CHUNKS_DIR,
  LOGOS_DIR,
  DB_FILE,
  PORT: Number(process.env.PORT) || 3080,
  BASE_URL: process.env.BASE_URL || `http://localhost:${Number(process.env.PORT) || 3080}`,
  MAX_VIDEO_DURATION_SEC: Number(process.env.MAX_VIDEO_DURATION_SEC) || 60,
  MAX_VIDEO_SIZE_BYTES: (Number(process.env.MAX_VIDEO_SIZE_MB) || 50) * 1024 * 1024,
  STORAGE_DRIVER: process.env.STORAGE_DRIVER || 'local',
  SHOPIFY_API_KEY: process.env.SHOPIFY_API_KEY || '',
  SHOPIFY_API_SECRET: process.env.SHOPIFY_API_SECRET || '',
  SHOPIFY_SCOPES: process.env.SHOPIFY_SCOPES || 'read_orders,write_orders',
  SHOPIFY_APP_URL: process.env.SHOPIFY_APP_URL || `http://localhost:${Number(process.env.PORT) || 3080}`,
  ADMIN_EMAIL: process.env.ADMIN_EMAIL || 'admin@unboxingproofshield.com',
  ADMIN_PASSWORD: process.env.ADMIN_PASSWORD || '',
  SIGNING_SECRET: getSigningSecret(),
  PLANS
};
