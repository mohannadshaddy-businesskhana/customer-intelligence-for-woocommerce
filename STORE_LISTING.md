# WordPress.org Store Listing — Customer Intelligence for WooCommerce

## Plugin Name
Customer Intelligence for WooCommerce

## Tagline (EN)
CLV, RFM, and cohort analytics for WooCommerce — fully on-site, no third-party.

## Tagline (AR)
تحليلات عملاء واتجاهات شراء لـ WooCommerce — كل البيانات تفضل على السيرفر بتاعك.

## Short Description (≤150 chars)

**EN (140):**
WooCommerce customer analytics: CLV, RFM segmentation, churn risk, cohort retention, and CSV export. 100% on-site, no external APIs.

**AR (148):**
تحليلات عملاء WooCommerce: CLV وRFM segmentation وتقدير احتمال التسرب وretention cohort وتصدير CSV. كل المعالجة محلية على السيرفر.

## Detailed Description

### English

Customer Intelligence for WooCommerce brings serious customer analytics into the WordPress admin without sending a single byte to a SaaS service.

**Features:**
- Customer Lifetime Value (CLV) calculation per customer
- RFM segmentation with a 5×5 visual matrix (Champions, Loyal, At Risk, Lost, and 7 more)
- Churn-risk scoring with configurable thresholds
- Cohort retention heatmap
- Segment CSV export (Mailchimp/Klaviyo-friendly)
- Optional weekly digest email of newly at-risk customers
- WooCommerce admin integration (CLV + risk columns in Users list, dashboard widget)
- HPOS (Custom Order Tables) compatibility
- REST API with capability gating

**Why pick this:**
- Affordable alternative to Metorik ($50–200/mo) and Glew.io ($79+/mo)
- Background processing via WP-Cron — zero storefront impact
- Translation-ready (`.pot` included)

### العربية

إضافة Customer Intelligence for WooCommerce بتدخّل تحليلات عملاء حقيقية في لوحة WordPress من غير ما تبعت بايت واحد لخدمة خارجية.

**المميزات:**
- حساب القيمة الإجمالية للعميل (CLV)
- تقسيم RFM بمصفوفة 5×5 (Champions, Loyal, At Risk, Lost وغيرها)
- درجة احتمال التسرب (Churn) بحدود قابلة للتعديل
- خريطة احتفاظ Cohort
- تصدير الـ segments كـ CSV متوافق مع Mailchimp/Klaviyo
- إيميل أسبوعي اختياري بالعملاء اللي بقوا at-risk
- تكامل مع لوحة WooCommerce (أعمدة CLV والـ risk في صفحة Users + dashboard widget)
- توافق كامل مع HPOS
- REST API محمي بـ capability

**ليه الإضافة دي:**
- بديل مفتوح المصدر لـ Metorik وGlew.io
- المعالجة في الخلفية عن طريق WP-Cron — مفيش أي تأثير على الواجهة
- جاهزة للترجمة (`.pot` مرفق)

## Tags (5 max)
woocommerce, analytics, clv, rfm, churn

## Banner Specs

- `banner-1544x500.png` (high-DPI): اسم الإضافة على اليسار + visual للـ 5×5 RFM matrix على اليمين، خلفية كحلي/أبيض، شعار Business Khana في الزاوية
- `banner-772x250.png` (standard): نفس المحتوى مبسط

## Icon Specs

- `icon-256x256.png`: مونوجرام "CI" داخل شبكة 5×5 منقطة (للإشارة إلى RFM)
- `icon-128x128.png`: نسخة مبسطة من نفس التصميم

## Screenshots (1280×800)

1. **Main dashboard** — KPI cards (total customers / total CLV / at-risk count) + top-10 customers table + alerts panel
2. **RFM 5×5 matrix** — visual grid with color heat per cell, hover shows segment name + count
3. **Customer detail** — single customer page with CLV, RFM score, order timeline, segment history
4. **Cohort retention heatmap** — monthly cohorts down the rows, retention % across columns
5. **Segment cards** — each segment with definition, count, and recommended marketing action
6. **Churn risk** — sortable list of customers above the configured churn threshold with last-order dates

## Permission Justifications (for WP.org reviewers)

- `manage_woocommerce` cap required on all admin pages and REST endpoints
- No external HTTP calls — verified by grep on `wp_remote_*`
- No raw user data sent off-site
