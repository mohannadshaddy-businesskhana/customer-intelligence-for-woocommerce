<?php
/**
 * Plugin Name: Customer Intelligence for WooCommerce
 * Description: WordPress-native customer analytics for WooCommerce: CLV, RFM segmentation, churn prediction, and cohort analysis. All data stays on your server.
 * Version: 1.0.1
 * Requires at least: 5.8
 * Tested up to: 7.0
 * Requires PHP: 7.4
 * Requires Plugins: woocommerce
 * Author: Business Khana
 * License: GPL-2.0-or-later
 * License URI: https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain: customer-intelligence-for-woocommerce
 * Domain Path: /languages
 * WC requires at least: 5.0
 * WC tested up to: 9.4
 */

defined( 'ABSPATH' ) || exit;

define( 'CINTEL_VERSION', '1.0.1' );
define( 'CINTEL_PLUGIN_FILE', __FILE__ );
define( 'CINTEL_PLUGIN_DIR', plugin_dir_path( __FILE__ ) );
define( 'CINTEL_PLUGIN_URL', plugin_dir_url( __FILE__ ) );
define( 'CINTEL_PLUGIN_BASENAME', plugin_basename( __FILE__ ) );

/**
 * Check if WooCommerce is active.
 */
function cintel_check_woocommerce() {
    if ( ! class_exists( 'WooCommerce' ) ) {
        add_action( 'admin_notices', function () {
            echo '<div class="notice notice-error"><p>';
            esc_html_e( 'Customer Intelligence for WooCommerce requires WooCommerce to be installed and active.', 'customer-intelligence-for-woocommerce' );
            echo '</p></div>';
        } );
        return false;
    }
    return true;
}

/**
 * Plugin activation.
 */
function cintel_activate() {
    require_once CINTEL_PLUGIN_DIR . 'includes/class-installer.php';
    CINTEL_Installer::activate();
}
register_activation_hook( __FILE__, 'cintel_activate' );

/**
 * Plugin deactivation.
 */
function cintel_deactivate() {
    wp_clear_scheduled_hook( 'cintel_daily_recalculation' );
    wp_clear_scheduled_hook( 'cintel_weekly_churn_digest' );
}
register_deactivation_hook( __FILE__, 'cintel_deactivate' );

/**
 * Initialize plugin.
 */
function cintel_init() {
    if ( ! cintel_check_woocommerce() ) {
        return;
    }

    // Load text domain.
    load_plugin_textdomain( 'customer-intelligence-for-woocommerce', false, dirname( CINTEL_PLUGIN_BASENAME ) . '/languages' );

    // Load classes.
    require_once CINTEL_PLUGIN_DIR . 'includes/class-installer.php';
    require_once CINTEL_PLUGIN_DIR . 'includes/class-clv-calculator.php';
    require_once CINTEL_PLUGIN_DIR . 'includes/class-rfm-scorer.php';
    require_once CINTEL_PLUGIN_DIR . 'includes/class-churn-predictor.php';
    require_once CINTEL_PLUGIN_DIR . 'includes/class-cohort-analyzer.php';
    require_once CINTEL_PLUGIN_DIR . 'includes/class-segment-manager.php';
    require_once CINTEL_PLUGIN_DIR . 'includes/class-data-processor.php';
    require_once CINTEL_PLUGIN_DIR . 'includes/class-export-handler.php';
    require_once CINTEL_PLUGIN_DIR . 'includes/class-rest-api.php';
    require_once CINTEL_PLUGIN_DIR . 'includes/class-wc-integration.php';

    // Initialize components.
    CINTEL_Data_Processor::init();
    CINTEL_REST_API::init();
    CINTEL_WC_Integration::init();
}
add_action( 'plugins_loaded', 'cintel_init' );

/**
 * Declare HPOS compatibility.
 */
add_action( 'before_woocommerce_init', function () {
    if ( class_exists( '\Automattic\WooCommerce\Utilities\FeaturesUtil' ) ) {
        \Automattic\WooCommerce\Utilities\FeaturesUtil::declare_compatibility( 'custom_order_tables', __FILE__, true );
    }
} );
