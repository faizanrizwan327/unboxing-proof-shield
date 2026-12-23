const fs = require('fs');
const crypto = require('crypto');
const { DB_FILE, PLANS } = require('./config');

function makeToken() {
  return crypto.randomBytes(20).toString('base64url');
}

function makeApiKey() {
  return `ups_live_${crypto.randomBytes(18).toString('hex')}`;
}

function makeId(prefix = 'id') {
  return `${prefix}_${crypto.randomBytes(6).toString('hex')}`;
}

/**
 * Clean, zero-demo production database schema.
 * Stores, orders, videos, customers, activityLogs, notifications, webhookLogs
 * are all real database records — NO fake inflated metrics or sample videos.
 */
function buildInitialData() {
  const defaultStoreId = 'store_primary';
  const nowIso = new Date().toISOString();

  return {
    activeStoreId: defaultStoreId,
    users: [
      {
        id: 'usr_owner',
        email: process.env.ADMIN_EMAIL || 'admin@unboxingproofshield.com',
        role: 'super_admin',
        createdAt: nowIso
      }
    ],
    stores: [
      {
        id: defaultStoreId,
        name: 'Unboxing Proof Shield Store',
        platform: 'shopify',
        domain: 'test-sofa-site.myshopify.com',
        status: 'active', // active | inactive | suspended | cancelled
        plan: 'free',
        brandColor: '#0b6b53',
        logoUrl: '',
        slipText: 'Scan before you open. Record your unboxing to protect your refund.',
        pageText: 'Record your unboxing to protect your refund.',
        ownerEmail: process.env.ADMIN_EMAIL || 'admin@unboxingproofshield.com',
        apiKey: makeApiKey(),
        monthlyVideosUsed: 0,
        usageMonth: nowIso.slice(0, 7),
        storageBytes: 0,
        createdAt: nowIso,
        updatedAt: nowIso
      }
    ],
    orders: [],
    notifications: [],
    webhookLogs: [],
    activityLogs: [
      {
        id: makeId('act'),
        storeId: defaultStoreId,
        actor: 'system',
        action: 'database.initialized',
        detail: 'Clean production database initialized (zero demo data).',
        createdAt: nowIso
      }
    ],
    uploadSessions: {},
    adminSessions: {}
  };
}

let db = null;

function migrateIfNeeded(data) {
  if (!Array.isArray(data.users)) data.users = [];
  if (!Array.isArray(data.stores)) data.stores = [];
  if (!Array.isArray(data.orders)) data.orders = [];
  if (!Array.isArray(data.notifications)) data.notifications = [];
  if (!Array.isArray(data.webhookLogs)) data.webhookLogs = [];
  if (!Array.isArray(data.activityLogs)) data.activityLogs = [];
  if (!data.uploadSessions || typeof data.uploadSessions !== 'object') data.uploadSessions = {};
  if (!data.adminSessions || typeof data.adminSessions !== 'object') data.adminSessions = {};

  const currentMonth = new Date().toISOString().slice(0, 7);
  for (const s of data.stores) {
    if (!s.status) s.status = 'active';
    if (!s.apiKey) s.apiKey = makeApiKey();
    if (!s.usageMonth) s.usageMonth = currentMonth;
    if (s.usageMonth !== currentMonth) {
      s.usageMonth = currentMonth;
      s.monthlyVideosUsed = 0;
    }
    if (typeof s.storageBytes !== 'number') s.storageBytes = 0;
    if (typeof s.monthlyVideosUsed !== 'number') s.monthlyVideosUsed = 0;
  }
  return data;
}

function load() {
  if (fs.existsSync(DB_FILE)) {
    try {
      db = migrateIfNeeded(JSON.parse(fs.readFileSync(DB_FILE, 'utf8')));
    } catch {
      db = buildInitialData();
      save();
    }
  } else {
    db = buildInitialData();
    save();
  }
  return db;
}

function save() {
  const tmp = DB_FILE + '.tmp';
  fs.writeFileSync(tmp, JSON.stringify(db, null, 2), 'utf8');
  fs.renameSync(tmp, DB_FILE);
}

function getDb() {
  if (!db) load();
  return db;
}

function getActiveStore(reqStoreId = null) {
  const d = getDb();
  if (reqStoreId) {
    return d.stores.find(s => s.id === reqStoreId) || null;
  }
  return d.stores.find(s => s.id === d.activeStoreId) || d.stores[0];
}

function findStoreByApiKey(apiKey) {
  if (!apiKey) return null;
  return getDb().stores.find(s => s.apiKey === apiKey) || null;
}

function getPlan(planId) {
  return PLANS[planId] || PLANS.free;
}

function recalculateStoreUsage(store) {
  const d = getDb();
  const currentMonth = new Date().toISOString().slice(0, 7);
  const storeOrders = d.orders.filter(o => o.storeId === store.id);
  let bytes = 0;
  let monthVideos = 0;
  for (const o of storeOrders) {
    if (o.video && o.video.filename) {
      bytes += Number(o.video.sizeBytes) || 0;
      if ((o.video.recordedAt || '').slice(0, 7) === currentMonth) {
        monthVideos++;
      }
    }
  }
  store.storageBytes = bytes;
  store.monthlyVideosUsed = monthVideos;
  store.usageMonth = currentMonth;
}

function addNotification(store, { type, subject, body, orderId }) {
  const d = getDb();
  const entry = {
    id: makeId('ntf'),
    storeId: store.id,
    type,
    subject,
    body,
    orderId: orderId || null,
    to: store.ownerEmail,
    read: false,
    createdAt: new Date().toISOString()
  };
  d.notifications.unshift(entry);
  if (d.notifications.length > 200) d.notifications.length = 200;
  save();
  return entry;
}

function addActivity(storeId, actor, action, detail) {
  const d = getDb();
  const entry = {
    id: makeId('act'),
    storeId: storeId || null,
    actor: actor || 'system',
    action,
    detail,
    createdAt: new Date().toISOString()
  };
  d.activityLogs.unshift(entry);
  if (d.activityLogs.length > 300) d.activityLogs.length = 300;
  save();
  return entry;
}

function addWebhookLog({ platform, topic, orderNumber, status = '200 OK', detail }) {
  const d = getDb();
  const entry = {
    id: makeId('wh'),
    platform,
    topic,
    orderNumber: orderNumber || '-',
    status,
    detail,
    createdAt: new Date().toISOString()
  };
  d.webhookLogs.unshift(entry);
  if (d.webhookLogs.length > 150) d.webhookLogs.length = 150;
  save();
  return entry;
}

function purgeExpiredVideos(deleteVideoFn) {
  const d = getDb();
  const now = Date.now();
  let purged = 0;
  for (const order of d.orders) {
    if (order.video && order.expiresAt && new Date(order.expiresAt).getTime() < now) {
      if (deleteVideoFn && order.video.filename) {
        Promise.resolve(deleteVideoFn(order.video.filename, order.video.s3Key || null)).catch(err => {
          console.error('Purge delete error:', err.message);
        });
      }
      const store = d.stores.find(s => s.id === order.storeId);
      if (store) {
        addNotification(store, {
          type: 'video_expired',
          subject: `Retention Expired: Video deleted for Order #${order.orderNumber}`,
          body: `The unboxing video reached its retention limit and was automatically deleted.`,
          orderId: order.id
        });
      }
      order.video = null;
      order.processingStatus = 'deleted';
      order.status = order.flagReason ? 'Claim flagged' : 'No video';
      order.expiresAt = null;
      purged++;
    }
  }
  for (const s of d.stores) recalculateStoreUsage(s);
  if (purged > 0) save();
  return purged;
}

module.exports = {
  getDb,
  save,
  getActiveStore,
  findStoreByApiKey,
  getPlan,
  recalculateStoreUsage,
  makeToken,
  makeApiKey,
  makeId,
  addNotification,
  addActivity,
  addWebhookLog,
  purgeExpiredVideos
};
