# Unboxing Proof Shield (Shopify App + WooCommerce Plugin + Shared API)

Stop fake **"empty box / damaged item"** claims. Every order receives a unique, unguessable QR link. Customers scan the slip on their parcel, accept GDPR consent, and record a guided unboxing video (max 60 seconds) directly in their phone browser—no app download required.

---

## What's Included

| Component | Path | Description |
|---|---|---|
| **Shared Backend API** | `server/` | Express API handling cryptographic order tokens, resumable chunked uploads (512 KB chunks + 3x retry), SHA-256 hashing, HTTP range video streaming, A6 QR slip PDF generation, Evidence PDF export, retention auto-delete, and email alert logs. |
| **Public Marketing Website** | `public/site.html` + `vercel.json` | Clean public landing page ONLY (`/`) for Vercel or Render — no Orders, Export CSV, or Admin UI exposed on the website. Links cleanly to Shopify App install and WooCommerce plugin ZIP download. |
| **Store Dashboard (Internal)** | `public/admin.html` | Internal SaaS Super Admin panel moved to `/admin` (unlinked from public website) for multi-store management, webhook logs, and storage overview. |
| **Customer Mobile Portal** | `public/customer.html` | Fast mobile-first page (`/u/:token`) with real in-browser `MediaRecorder` camera recording (front/back flip, 60s countdown) + gallery upload + resumable progress bar + GDPR consent. |
| **Shopify Embedded App** | `shopify-app/` + `public/shopify.html` | Embedded app view (`/shopify`), `shopify.app.toml`, GraphQL Order Metafields sync (`unboxing_proof.*`), Billing API (`appSubscriptionCreate`), and mandatory GDPR compliance webhooks. |
| **WooCommerce Plugin (HPOS)** | `woocommerce-plugin/unboxing-proof-shield/` | WordPress.org standards PHP plugin declaring HPOS (`custom_order_tables`) compatibility, order column, order edit metabox, A6 QR PDF button, email snippet injection, and clean uninstall. |
| **Installable Plugin ZIP** | `dist/unboxing-proof-shield-woocommerce.zip` | Ready to upload directly to **WordPress Admin → Plugins → Add New → Upload Plugin**. |

---

## Quick Start (Run Locally)

```bash
npm install
npm start
```

Then open:
- **Public Marketing Website (Vercel-ready):** `http://localhost:3080/`
- **Shopify Embedded App View:** `http://localhost:3080/shopify`
- **Internal Super Admin:** `http://localhost:3080/admin`
- **API Health Check:** `http://localhost:3080/api/health`

To rebuild the WooCommerce plugin zip after editing PHP files:
```bash
npm run package:wp
```

---

## How Billing Works

- **Free ($0/month):** 50 videos/month, 7-day storage, email alerts, A6 QR slip PDF.
- **Pro ($29/month):** Unlimited videos, 90-day storage, email alerts, resumable uploads.
- **Pro+ ($59/month):** Unlimited videos, 1-year storage, **Evidence PDF export (SHA-256 verified)**.

Platform billing connectors:
- **Shopify:** GraphQL `appSubscriptionCreate` via `shopify-app/server/shopify-service.js` and `/api/billing/shopify/subscribe`.
- **WooCommerce:** Stripe / Freemius ready webhook flow via `/api/billing/change-plan`.

---

## Answers to the 2 Key Developer Questions

1. **Shopify App Approval Readiness:**
   - Built with `embedded = true`, scoped to minimal order permissions (`read_orders,write_orders`), includes mandatory GDPR compliance webhooks (`customers/data_request`, `customers/redact`, `shop/redact`), HMAC verification helper, and uses the official Shopify Billing API.
2. **Estimated Monthly Video Storage Cost at 1,000 Stores:**
   - Assuming **1,000 stores × 150 videos/month × 12 MB avg (compressed)** = **1.8 TB/month** new video (**5.4 TB active** at 90-day retention).
   - **Cloudflare R2 (Recommended):** Free tier includes **10 GB/month + zero egress fees** (~800+ videos free for MVP/launch). At 1,000 stores: **~$81/month**.
   - **AWS S3 Standard:** **~$124 – $160/month** (storage + video playback egress).
   - At 30% paid conversion (~$29 avg/store), recurring revenue is **~$8,700+/month**, keeping storage under **1–2%** of revenue.

---

## Phase 2 Roadmap (Not in MVP)
- AI seal-integrity detection ("Was the seal already broken?")
- Automated Stripe / PayPal chargeback dispute submission
- WhatsApp / SMS delivery reminders
- Multi-language customer portal
