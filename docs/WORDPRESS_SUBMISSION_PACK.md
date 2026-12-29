# WordPress.org Plugin Directory Submission Pack (WooCommerce)

Ready-to-upload plugin ZIP: [unboxing-proof-shield-woocommerce.zip](../dist/unboxing-proof-shield-woocommerce.zip)

---

## 1. Option A — Install Directly on Any Client WooCommerce Site (Instant)
1. Open **WordPress Admin → Plugins → Add New → Upload Plugin**.
2. Upload `dist/unboxing-proof-shield-woocommerce.zip`.
3. Click **Install Now → Activate**.
4. Open **Proof Shield** in the WordPress sidebar and click **Connect & Sync Orders** (or configure manually under **Connection & Branding**):
   - **Central Backend API URL:** `https://YOUR-DOMAIN.com`
   - **Store API Key:** from your backend/admin dashboard
   - **Brand Color, Slip Text, Notification Email**
5. Click **Save & Sync Settings**.

---

## 2. Option B — Submit Publicly to WordPress.org Plugin Directory
1. Create or sign in to a **WordPress.org** account at `https://wordpress.org/plugins/developers/add/`.
2. Upload **`dist/unboxing-proof-shield-woocommerce.zip`**.
3. Verify the plugin passes WordPress.org reviewer requirements (already built-in!):
   - [x] Valid GPLv2+ license header & `readme.txt` format
   - [x] Explicit **External Services** disclosure in `readme.txt`
   - [x] WooCommerce **HPOS (`custom_order_tables`)** compatibility declared
   - [x] Security: `ABSPATH` guard, sanitized settings, escaped output
   - [x] GDPR: `wp_add_privacy_policy_content()` privacy hook included
   - [x] Clean uninstall (`uninstall.php`)
4. Once approved (typically **3–10 days**), WordPress.org assigns an SVN repo URL:
   - Put plugin source into `/trunk`
   - Put tagged release `1.0.0` into `/tags/1.0.0`
   - Put visual assets into `/assets`:
     - `icon-256x256.png` & `icon-128x128.png` (export from [icon.svg](../public/assets/icon.svg))
     - `banner-772x250.png` & `banner-1544x500.png`
     - `screenshot-1.png` (Orders column), `screenshot-2.png` (Order metabox + A6 PDF), `screenshot-3.png` (Settings)
5. Commit via SVN — the plugin goes live on `https://wordpress.org/plugins/unboxing-proof-shield/`!
