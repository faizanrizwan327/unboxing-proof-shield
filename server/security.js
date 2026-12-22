const crypto = require('crypto');
const { SIGNING_SECRET } = require('./config');

/**
 * Generates an expiring HMAC-SHA256 signature for private video & evidence URLs.
 */
function signResource(resourceId, expiresAtMs) {
  return crypto
    .createHmac('sha256', SIGNING_SECRET)
    .update(`${resourceId}.${expiresAtMs}`)
    .digest('base64url');
}

function verifyResourceSignature(resourceId, exp, sig) {
  if (!resourceId || !exp || !sig) return false;
  const expiresAtMs = Number(exp);
  if (!Number.isFinite(expiresAtMs) || Date.now() > expiresAtMs) return false;
  const expected = signResource(resourceId, expiresAtMs);
  try {
    return crypto.timingSafeEqual(Buffer.from(expected), Buffer.from(String(sig)));
  } catch {
    return false;
  }
}

function createSignedVideoUrl(orderId, ttlMinutes = 30) {
  const exp = Date.now() + ttlMinutes * 60 * 1000;
  const sig = signResource(`video:${orderId}`, exp);
  return `/api/videos/signed/${encodeURIComponent(orderId)}?exp=${exp}&sig=${encodeURIComponent(sig)}`;
}

function createSignedEvidenceUrl(orderId, ttlHours = 72) {
  const exp = Date.now() + ttlHours * 60 * 60 * 1000;
  const sig = signResource(`evidence:${orderId}`, exp);
  return `/evidence/${encodeURIComponent(orderId)}?exp=${exp}&sig=${encodeURIComponent(sig)}`;
}

/**
 * Lightweight sliding-window rate limiter to stop spam uploads & abuse.
 */
const rateBuckets = new Map();
function rateLimit({ windowMs = 60000, max = 60, keyPrefix = 'global' } = {}) {
  return (req, res, next) => {
    const ip = req.ip || req.socket.remoteAddress || 'unknown';
    const key = `${keyPrefix}:${ip}`;
    const now = Date.now();
    const list = (rateBuckets.get(key) || []).filter(ts => now - ts < windowMs);
    if (list.length >= max) {
      return res.status(429).json({ error: 'Too many requests. Please slow down and try again shortly.' });
    }
    list.push(now);
    rateBuckets.set(key, list);
    next();
  };
}

// Cleanup old rate limit buckets every 5 minutes
setInterval(() => {
  const now = Date.now();
  for (const [k, list] of rateBuckets.entries()) {
    const active = list.filter(ts => now - ts < 10 * 60 * 1000);
    if (active.length === 0) rateBuckets.delete(k);
    else rateBuckets.set(k, active);
  }
}, 5 * 60 * 1000).unref();

module.exports = {
  signResource,
  verifyResourceSignature,
  createSignedVideoUrl,
  createSignedEvidenceUrl,
  rateLimit
};
