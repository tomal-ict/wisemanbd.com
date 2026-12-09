---
name: wisemanbd-project
description: >-
  Complete architecture, brand color palette, frontend Blade UI conventions,
  SEO & Search Console automation, dual landing page system, and Laravel
  backend rules for wisemanbd.com. Always activate when modifying UI, SEO,
  backend logic, landing pages, or deployment routing for Wiseman BD.
---

# Wiseman BD (`wisemanbd.com`) — Project Guide & Standards

## 1. Root Architecture & Routing (Must Preserve)
The project root (`e:\xampp\htdocs\1_Asystem\wisemanbd.com`) contains **two visible folders and one visible entry file** (plus hidden `.git`, `.gitignore`, `.htaccess`, `.agents`):
- `backend/` — Complete **Laravel 8** application (PHP 8.x compatible), Blade views, Admin panel (`/admin`), Seller/POS, Aiz Media Uploader (`/aiz-uploader`), Payment Gateways (bKash, Nagad, SSLCommerz, Aamarpay, COD, etc.), Pathao Courier webhook/integration, SEO automation, and encrypted `/api/v3/*` endpoints.
- `frontend/` — Client-side React/Vite workspace (`dist/` & `src/`).
- `index.html` — Root HTML entry file (**never** place an `index.php` in the root).
- `.htaccess` — Sets `DirectoryIndex index.html`, blocks direct HTTP access to `backend/.env`, `backend/app`, `backend/storage`, `backend/vendor`, and `frontend/src`, maps `/public/*` -> `backend/public/*`, and rewrites all storefront, landing page, admin, API, `/sitemap.xml`, and `/robots.txt` routes internally to `backend/index.php`.
- `backend/index.php` — Normalizes `$_SERVER['SCRIPT_NAME']` and `$_SERVER['PHP_SELF']` by stripping `/backend/index.php` -> `/index.php` so Laravel `url()`, `route()`, and `my_asset()` work identically on both XAMPP subdirectories (`/1_Asystem/wisemanbd.com/`) and live root domains (`https://wisemanbd.com/`).

**Critical Rule:** All customer-facing pages (`/`, `/product/{slug}`, `/search`, `/category/{slug}`, `/landing/{id}`, `/cart`, `/checkout`, `/track-your-order`, `/blog`, CMS pages) and `/admin/*` **render the original Laravel Blade templates & CSS/JS** untouched unless explicitly requested otherwise.

---

## 2. Brand Identity & Color Palette
- **Brand Name:** WISEMAN
- **Motto:** `Crafted for the Wise.`
- **Developer Credit (Footer):** `Website Designed By: Tomal Krishna Howlader` (must have **no underline**: `text-decoration: none !important`).
- **Storefront CSS Variables** (`backend/resources/views/frontend/index.blade.php` & `backend/public/assets/css/custom-style.css`):
  - Primary Purple: `--p: #6a2c9e`
  - Deep Purple / Dark Ink: `--pd: #2a0f45` / `--navy: #2a0f45`
  - Secondary Purple Ink: `--navyink: #3b2557`
  - Page Background: `--bg: #ffffff`
  - Body Text: `--ink: #1a1a1f`
  - Muted Text: `--muted: #6b6b75`
  - Soft Surface / Tint / Chip / Border: `--tint: #f7f4fb`, `--chip: #f4eefa`, `--line: #e8e4ee`
  - Footer Lavender Bands: `--f1: #f3edf9`, `--f2: #ece3f6`, `--f3: #e2d6f0`
  - Sale / Accent Red: `--red: #f0435a`
- **Typography:**
  - Body / UI: `'Inter', system-ui, sans-serif`
  - Editorial / Brand Headlines: `'Cormorant Garamond', serif`
  - Bengali Landing Pages: `'Hind Siliguri', sans-serif`

---

## 3. Frontend UI Standards & Applied Fixes
All views live in `backend/resources/views/frontend/` and styles in `backend/public/assets/css/custom-style.css`:
1. **Product Detail (`product_details.blade.php`):**
   - Tight, balanced padding/margins around `Add to cart` and `Buy Now` buttons (mobile & desktop).
   - Full HTML product description (`$detailedProduct->getTranslation('description')`) renders inside the right-hand `.product-quick-description` box directly above `Share:` (bottom duplicate `#tab_default_1` Description tab is removed; `Video` and `Downloads` tabs only show if present; `Reviews` tab `#tab_default_4` stays hidden `@if(false)`).
   - Share icons: **only Facebook, Messenger, and WhatsApp**.
   - **Size Measurement Chart Lightbox:** Clicking the measurement chart image or `"Click to enlarge"` opens an in-page Bootstrap modal `#measurementChartModal` (never `target="_blank"`); clicking outside or `×` closes it automatically.
2. **Admin Product Measurement Toggle (`backend/resources/views/backend/product/products/edit.blade.php` & `create.blade.php`):**
   - Both `<script>` blocks must remain properly closed (`</script>`) so `toggleMeasurementSection()` immediately expands `#measurement_section_body` when toggled on.
   - `syncMeasurementPreviewFromUploader()` + `MutationObserver` immediately mirrors any image chosen via `aizuploader` or CropperJS into `#measurement_preview_wrapper` (`Active Chart Preview`), and `removeMeasurementChart()` resets everything cleanly.
3. **Floating Chat Buttons (`inc/chat_widget.blade.php` + `custom-style.css`):**
   - Two separate circular floating buttons stacked at bottom-right (`.chatbot-fab-stack`): **Messenger** (authentic `#0084FF` Messenger SVG) and **WhatsApp Business** (authentic green gradient `#38ec6f -> #17c34b` SVG with `B` emblem). No duplicate `.wa-floating` button in `index.blade.php`.
4. **Header, Favicon & Mobile Bottom Nav (`inc/nav.blade.php`, `inc/footer.blade.php`, `Helpers.php`):**
   - Top announcement bar has a working close/dismiss (`×`) button on both mobile and desktop.
   - Mobile bottom nav keeps `overflow: visible` so the elevated circular Cart badge is never clipped at the top.
   - `get_favicon_url()` checks that `site_icon` is a crisp web icon format (`png`, `ico`, `svg`, `webp`); otherwise falls back to `backend/public/assets/img/wiseman/favicon.png` alongside `favicon.ico` and `apple-touch-icon.png`.
5. **Footer (`inc/footer.blade.php` & `index.blade.php` Newsletter):**
   - `Get in touch:` social links: **only Facebook, Instagram, and WhatsApp**.
   - `WE ACCEPT` section shows clean payment badges without broken placeholder image IDs.
   - Desktop newsletter bar (`Join the Wise Circle`, `.newsin` / `.nform`): horizontal single row with `flex-wrap: nowrap`, `gap: 40px`, `.nform { flex-direction: row; max-width: 720px; margin-left: auto; }`, stacking vertically only inside `@media (max-width: 767px)`.

---

## 4. SEO, Google Search Console & Sitemap Automation
- **Admin Dashboard:** `Setup & Configurations -> SEO` (`route('admin.seo.index')`, `SeoController.php`, `seo.blade.php`).
- **Features:**
  - Google Search Console verification tag (`google_site_verification`), Bing Webmaster (`msvalidate.01`), GA4 (`seo_ga4_id`), GTM (`seo_gtm_id`), canonical link `<link rel="canonical">`, and JSON-LD Schema (`Organization`, `WebSite`, `Product`).
  - One-click **Generate Auto-SEO Now** (`SeoAutomationService::generateAll`) for all Products, Categories, Brands, Blogs, and Pages.
  - **Dynamic `/robots.txt` & `/sitemap.xml`:** Served dynamically by `SeoController@robotsTxt` and `SeoController@sitemapXml` (and cached via `SeoAutomationService::SITEMAP_CACHE_KEY`).
  - **Automatic Hooks (`AppServiceProvider::boot`):** Saving or deleting any `Product`, `Category`, `Brand`, `Blog`, `Page`, or `LandingPage` automatically fills missing SEO metadata (`seo_auto_on_save`) and invalidates the sitemap cache so new products/pages immediately appear in `/sitemap.xml`.

---

## 5. Dual Landing Page System & Backend Rules
- Managed via `LandingPageController.php` + `App\Models\LandingPage` (`classic` & `editorial` PDF-design templates).
- **Inventory & Cart:** `CartController.php`, `HomeController::variant_price`, and `OrderController::store` check `SizeStock` first, then `ProductStock`. Delivery charges read `business_settings` keys `delivery_areas` and `free_delivery_condition`.
- **Git Branches:** `backup-blade` preserves the pre-split Blade snapshot (`3ca72ba7`); active development happens on `main`. Always clear Blade views (`php backend/artisan view:clear`) after editing `.blade.php` files.
