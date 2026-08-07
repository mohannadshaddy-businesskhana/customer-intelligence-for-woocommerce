=== Customer Intelligence for WooCommerce ===
Contributors: businesskhana
Tags: woocommerce, analytics, clv, rfm, churn
Requires at least: 5.8
Tested up to: 7.0
Requires PHP: 7.4
Stable tag: 1.0.1
License: GPL-2.0-or-later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

Customer analytics for WooCommerce: lifetime value, RFM segmentation, churn risk, cohort retention, and CSV export. All data stays local.

== Description ==

**Customer Intelligence for WooCommerce** brings enterprise customer analytics directly into your WordPress admin. Predict Customer Lifetime Value, segment customers with RFM analysis, identify churn risk, and analyze cohort retention — all without sending a single byte to a third-party service.

= Why this plugin =

* **100% WordPress-Native** — Your customer data stays on your server. No external APIs, no SaaS subscriptions.
* **Free and open source** — GPL-licensed, no subscription and no per-order fees, unlike the hosted SaaS analytics services commonly used with WooCommerce.
* **Fast and lightweight** — Background processing via WP-Cron, no impact on storefront performance.
* **HPOS Compatible** — Works with WooCommerce High-Performance Order Storage.

= Key Features =

* **Customer Lifetime Value (CLV)** — Predict the revenue every customer will generate using historical purchase data.
* **RFM Segmentation** — Visual 5x5 matrix classifying customers into Champions, Loyal, At Risk, Lost, and more.
* **Churn Prediction** — Heuristic churn-risk scoring with configurable thresholds.
* **Cohort Retention Heatmap** — See how each cohort of new customers retains over time.
* **Segment Export** — CSV export compatible with Mailchimp, Klaviyo, and other email platforms.
* **Weekly Digest Email** — Optional weekly summary of newly at-risk customers.
* **WooCommerce Admin Integration** — CLV and churn risk columns in the Users list, plus a dashboard widget.

= Segments included =

* Champions, Loyal, Potential Loyalists, New Customers, Promising
* Need Attention, About to Sleep, At Risk
* Hibernating, Lost, Cannot Lose Them

= Privacy =

All processing happens on your own server. No customer data is transmitted externally. See PRIVACY.md for details.

== Installation ==

1. Install WooCommerce first (required dependency).
2. Upload the plugin files to `/wp-content/plugins/customer-intelligence-for-woocommerce/`, or install through the WordPress plugin directory.
3. Activate the plugin through the **Plugins** screen in WordPress.
4. Go to **Customer Intel > Dashboard** and click **Recalculate** to run the initial analysis.
5. Configure options under **Customer Intel > Settings**.

== Frequently Asked Questions ==

= How is CLV calculated? =

CLV = Average Order Value x Purchase Frequency x Estimated Customer Lifespan. The plugin uses completed and processing orders to compute these values per customer.

= Does this work with HPOS? =

Yes. The plugin fully supports WooCommerce High-Performance Order Storage (Custom Order Tables) and declares compatibility on activation.

= Will this slow down my store? =

No. All calculations run in the background via WP-Cron in configurable batches (default: 100 customers per run). No queries run on the storefront.

= Can I export segments to my email marketing tool? =

Yes. Any segment can be exported as CSV. Field names are compatible with Mailchimp, Klaviyo, ConvertKit, and most ESPs.

= Does this plugin send my data anywhere? =

No. All processing is local to your WordPress server. There are no external API calls.

= What user role is required? =

Users need the `manage_woocommerce` capability (Shop Manager or Administrator).

== Screenshots ==

1. Main dashboard with KPIs, top customers, and at-risk alerts.
2. Visual 5x5 RFM segmentation matrix.
3. Customer detail page with CLV metrics and order history.
4. Cohort retention heatmap.
5. Segment cards with recommended marketing actions.
6. Churn risk analysis with sortable customer list.

== Changelog ==

= 1.0.1 =
* Hardening: all admin dashboard widget output is now escaped at the point of output.
* Hardening: REST API sorting parameters are restricted to an explicit allow-list before reaching the query.
* Hardening: CSV export is built in memory instead of using direct filesystem writes.
* Readme: removed third-party pricing figures that could not be verified against the vendors' published pricing.
* No changes to features, settings, or stored data. Upgrading is safe and requires no action.

= 1.0.0 =
* Initial release.
* CLV calculation engine.
* RFM segmentation with visual 5x5 matrix.
* Churn prediction with heuristic algorithm.
* Cohort retention heatmap.
* Segment management and CSV export (generic + Mailchimp formats).
* Weekly churn digest email.
* WooCommerce admin integration: CLV and churn columns on Users list, dashboard widget.
* HPOS (Custom Order Tables) compatibility.

== Upgrade Notice ==

= 1.0.1 =
Internal security hardening of admin output, REST sorting, and CSV export. No feature or data changes.

= 1.0.0 =
Initial release of Customer Intelligence for WooCommerce.

== Development ==

Development happens in the open. The full, unminified source (including the React sources under `src/` used to build the admin app) is available at:

https://github.com/mohannadshaddy-businesskhana/customer-intelligence-for-woocommerce

To build the admin assets from source:

1. `npm install`
2. `npm run build`

This produces the compiled files in `build/` using @wordpress/scripts (webpack).
