# Shopify App Store Submission Pack (`partners.shopify.com`)

Complete copy-paste guide to submit **Unboxing Proof Shield** on **Shopify Partners (`https://partners.shopify.com`)**.

---

## 1. Prerequisites Before Clicking "Submit for Review"
- [ ] Permanent HTTPS production URL deployed (use [render.yaml](../render.yaml) on Render, Railway, or VPS).
- [ ] Real `.env` configured on production host:
  - `SHOPIFY_API_KEY` (from Partners → App → Client credentials)
  - `SHOPIFY_API_SECRET`
  - `SHOPIFY_APP_URL=https://YOUR-DOMAIN.com`
  - `STORAGE_DRIVER=s3` + Cloudflare R2 / AWS S3 credentials (for persistent cloud video storage)
  - `SMTP_*` credentials for live email alerts
- [ ] Update [shopify.app.toml](../shopify.app.toml) URLs to your production HTTPS domain and run:
  ```bash
  shopify app deploy
  ```
- [ ] Confirm public legal & website pages respond with `200 OK`:
  - Landing Page: `https://YOUR-DOMAIN.com/site`
  - Privacy Policy: `https://YOUR-DOMAIN.com/privacy`
  - Terms of Service: `https://YOUR-DOMAIN.com/terms`
  - Support / FAQ: `https://YOUR-DOMAIN.com/support`

---

## 2. Copy-Paste Shopify App Store Listing Copy

- **App Name:** `Unboxing Proof Shield`
- **Subtitle (Tagline, max 62 chars):** `QR unboxing videos to stop fake empty-box & damage claims.`
- **Category:** `Orders and shipping → Fraud prevention` / `Returns and warranties`
- **App Description:**
  > Protect your store from fake "empty box" and "damaged item" refund claims with timestamped customer unboxing videos.
  >
  > When an order arrives, Unboxing Proof Shield generates a unique, unguessable QR slip (printable A6 PDF) synced to Shopify Order Metafields. Your customer scans the QR code with their phone camera—no app download or login needed—accepts GDPR consent, and records a guided unboxing video (up to 60 seconds).
  >
  > Videos upload directly to fast cloud storage using resumable chunked uploads (ideal for weak mobile connections) and appear immediately inside your Shopify Admin dashboard with SHA-256 integrity hashes. Claims without video are automatically flagged as "No unboxing proof submitted".
  >
  > **Key Features:**
  > - Printable A6 QR Slip PDFs per order
  > - Mobile-first customer camera recorder + gallery upload
  > - Resumable chunked uploads with automatic retry
  > - Live video playback directly inside Shopify Admin
  > - Email alerts for received videos & flagged claims
  > - Custom store logo, brand color, QR slip & video page text
  > - Evidence PDF export (Pro+) with SHA-256 proof hash
  > - Built-in GDPR consent, privacy notice & one-click deletion

- **Pricing Plans (Configured via Shopify Billing API):**
  - **Free:** `$0/month` — 20 videos/month, 30-day cloud storage, email alerts, A6 QR slip PDF.
  - **Pro:** `$29/month` — Unlimited videos, 90-day cloud storage, priority resumable uploads.
  - **Pro+:** `$59/month` — Unlimited videos, 1-year cloud storage, Evidence PDF export (SHA-256).

---

## 3. Visual Assets Required by Shopify
- **App Icon:** `1200 × 1200 px` PNG (no rounded corners, no text). Source SVG ready at [icon.svg](../public/assets/icon.svg).
- **Desktop Screenshots (3–6 required):** `1600 × 900 px` PNG:
  1. Orders & Videos dashboard inside Shopify Admin
  2. Video Player modal with SHA-256 hash & Evidence PDF button
  3. Customer Mobile Recording Page (showing 3-step guide + GDPR consent)
  4. Live A6 QR Slip Branding & Settings Preview
  5. Plans & Billing (Free / Pro / Pro+)
- **Brand Logo:** Source SVG ready at [logo.svg](../public/assets/logo.svg).

---

## 4. Mandatory Shopify Review Checklist
- [x] Embedded App iframe CSP header (`frame-ancestors https://*.myshopify.com https://admin.shopify.com`)
- [x] Minimal scopes requested (`read_orders,write_orders`)
- [x] Mandatory GDPR webhooks declared (`customers/data_request`, `customers/redact`, `shop/redact`)
- [x] Official Shopify Billing API (`appSubscriptionCreate`) implementation ready
- [x] OAuth HMAC & state validation implemented
- [x] Privacy Policy, Terms of Service, and Support pages ready
- [ ] Switch billing test flag to `test: false` before public launch
- [ ] Record a 2-minute screencast demo for the Shopify reviewer showing: Install → Order QR → Customer upload on `/u/:token` → Video plays inside Shopify Admin!

---

## 5. Exact Upload Steps on `partners.shopify.com`
1. Go to `https://partners.shopify.com` → **Apps** → select **Unboxing Proof Shield**.
2. Click **Distribution → Choose distribution → Public distribution → App Store**.
3. Open **App Store listing → Add language (English)** and paste the copy, icon, screenshots, Privacy Policy URL, and Support email.
4. Enter **App review instructions** with a demo test store login and our customer upload demo flow.
5. Click **Submit app for review**. Typical review turnaround: **7–14 days**.
