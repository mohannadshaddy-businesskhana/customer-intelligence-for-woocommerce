# Customer Intelligence for WooCommerce

WordPress-native customer analytics for WooCommerce: CLV, RFM segmentation, churn risk, and cohort retention — without sending data to a third-party service.

## Features

- **Customer Lifetime Value (CLV)** based on historical purchase data
- **RFM Segmentation** with a visual 5×5 matrix
- **Churn-Risk Scoring** (heuristic, configurable thresholds)
- **Cohort Retention Heatmap**
- **Segment Export** as CSV (Mailchimp/Klaviyo-friendly)
- **Weekly Digest Email** for newly at-risk customers
- **HPOS Compatible** (WooCommerce Custom Order Tables)
- **REST API** (all endpoints capability-gated)

## Requirements

- WordPress 5.8+
- PHP 7.4+
- WooCommerce 5.0+
- A user with `manage_woocommerce` capability

## Installation

1. Install WooCommerce.
2. Upload the plugin to `/wp-content/plugins/customer-intelligence-for-woocommerce/` or install from the WordPress admin.
3. Activate.
4. Go to **Customer Intel → Dashboard** and click **Recalculate**.
5. Configure under **Customer Intel → Settings**.

## Development

```bash
npm install
npm run build
```

The compiled JS/CSS lands in `build/`.

## Privacy

100% local processing. No external API calls. See `PRIVACY.md`.

## License

GPL-2.0-or-later. See `LICENSE`.
