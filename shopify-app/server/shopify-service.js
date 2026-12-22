const crypto = require('crypto');

const API_VERSION = '2025-01';

/**
 * Verifies Shopify webhook HMAC-SHA256 signature.
 */
function verifyWebhookHmac(rawBody, hmacHeader, secret) {
  if (!hmacHeader || !secret) return false;
  const digest = crypto
    .createHmac('sha256', secret)
    .update(rawBody, 'utf8')
    .digest('base64');
  return crypto.timingSafeEqual(Buffer.from(digest), Buffer.from(hmacHeader));
}

/**
 * Executes a Shopify Admin GraphQL request.
 */
async function shopifyGraphQL(shop, accessToken, query, variables = {}) {
  const endpoint = `https://${shop}/admin/api/${API_VERSION}/graphql.json`;
  const res = await fetch(endpoint, {
    method: 'POST',
    headers: {
      'Content-Type': 'application/json',
      'X-Shopify-Access-Token': accessToken
    },
    body: JSON.stringify({ query, variables })
  });
  if (!res.ok) {
    throw new Error(`Shopify GraphQL HTTP ${res.status}: ${await res.text()}`);
  }
  return res.json();
}

/**
 * Saves Unboxing Proof Shield metadata directly onto a Shopify Order using Order Metafields.
 */
async function syncOrderMetafields(shop, accessToken, orderGid, { status, qrUrl, videoUrl, recordedAt, sha256 }) {
  const query = `
    mutation MetafieldsSet($metafields: [MetafieldsSetInput!]!) {
      metafieldsSet(metafields: $metafields) {
        metafields { id namespace key value }
        userErrors { field message }
      }
    }
  `;
  const metafields = [
    { ownerId: orderGid, namespace: 'unboxing_proof', key: 'status', type: 'single_line_text_field', value: status || 'no_video' },
    { ownerId: orderGid, namespace: 'unboxing_proof', key: 'qr_url', type: 'url', value: qrUrl }
  ];
  if (videoUrl) {
    metafields.push({ ownerId: orderGid, namespace: 'unboxing_proof', key: 'video_url', type: 'url', value: videoUrl });
  }
  if (recordedAt) {
    metafields.push({ ownerId: orderGid, namespace: 'unboxing_proof', key: 'recorded_at', type: 'date_time', value: recordedAt });
  }
  if (sha256) {
    metafields.push({ ownerId: orderGid, namespace: 'unboxing_proof', key: 'sha256', type: 'single_line_text_field', value: sha256 });
  }
  return shopifyGraphQL(shop, accessToken, query, { metafields });
}

/**
 * Creates a recurring app subscription via Shopify Billing API.
 */
async function createBillingSubscription(shop, accessToken, { name, price, returnUrl, test = true }) {
  const query = `
    mutation AppSubscriptionCreate($name: String!, $returnUrl: URL!, $lineItems: [AppSubscriptionLineItemInput!]!, $test: Boolean) {
      appSubscriptionCreate(name: $name, returnUrl: $returnUrl, lineItems: $lineItems, test: $test) {
        appSubscription { id status }
        confirmationUrl
        userErrors { field message }
      }
    }
  `;
  const variables = {
    name: `Unboxing Proof Shield — ${name}`,
    returnUrl,
    test,
    lineItems: [
      {
        plan: {
          appRecurringPricingDetails: {
            price: { amount: price, currencyCode: 'USD' },
            interval: 'EVERY_30_DAYS'
          }
        }
      }
    ]
  };
  return shopifyGraphQL(shop, accessToken, query, variables);
}

module.exports = {
  verifyWebhookHmac,
  shopifyGraphQL,
  syncOrderMetafields,
  createBillingSubscription
};
