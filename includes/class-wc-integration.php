<?php
defined( 'ABSPATH' ) || exit;

class CINTEL_WC_Integration {

    public static function init() {
        add_action( 'admin_menu', array( __CLASS__, 'add_menu' ) );
        add_action( 'admin_enqueue_scripts', array( __CLASS__, 'enqueue_scripts' ) );

        // WooCommerce admin columns.
        add_filter( 'manage_users_columns', array( __CLASS__, 'add_user_columns' ) );
        add_filter( 'manage_users_custom_column', array( __CLASS__, 'render_user_columns' ), 10, 3 );

        // Dashboard widget.
        add_action( 'wp_dashboard_setup', array( __CLASS__, 'add_dashboard_widget' ) );
    }

    /**
     * Add admin menu pages.
     */
    public static function add_menu() {
        add_menu_page(
            __( 'Customer Intelligence', 'customer-intelligence-for-woocommerce' ),
            __( 'Customer Intel', 'customer-intelligence-for-woocommerce' ),
            'manage_woocommerce',
            'cintel-dashboard',
            array( __CLASS__, 'render_app' ),
            'dashicons-groups',
            56
        );

        $subpages = array(
            'cintel-dashboard'     => __( 'Dashboard', 'customer-intelligence-for-woocommerce' ),
            'cintel-rfm-matrix'    => __( 'RFM Matrix', 'customer-intelligence-for-woocommerce' ),
            'cintel-segments'      => __( 'Segments', 'customer-intelligence-for-woocommerce' ),
            'cintel-cohorts'       => __( 'Cohort Analysis', 'customer-intelligence-for-woocommerce' ),
            'cintel-churn-risk'    => __( 'Churn Risk', 'customer-intelligence-for-woocommerce' ),
            'cintel-customers'     => __( 'Customers', 'customer-intelligence-for-woocommerce' ),
            'cintel-settings'      => __( 'Settings', 'customer-intelligence-for-woocommerce' ),
        );

        foreach ( $subpages as $slug => $title ) {
            if ( $slug === 'cintel-dashboard' ) {
                continue; // Already added as parent.
            }
            add_submenu_page(
                'cintel-dashboard',
                $title,
                $title,
                'manage_woocommerce',
                $slug,
                array( __CLASS__, 'render_app' )
            );
        }
    }

    /**
     * Render the React app container.
     */
    public static function render_app() {
        echo '<div id="cintel-app" class="wrap"></div>';
    }

    /**
     * Enqueue admin scripts and styles.
     */
    public static function enqueue_scripts( $hook ) {
        if ( strpos( $hook, 'cintel-' ) === false ) {
            return;
        }

        $asset_file = CINTEL_PLUGIN_DIR . 'build/index.asset.php';
        $asset      = file_exists( $asset_file ) ? require $asset_file : array(
            'dependencies' => array( 'wp-element', 'wp-components', 'wp-api-fetch', 'wp-i18n' ),
            'version'      => CINTEL_VERSION,
        );

        wp_enqueue_script(
            'cintel-app',
            CINTEL_PLUGIN_URL . 'build/index.js',
            $asset['dependencies'],
            $asset['version'],
            true
        );

        wp_enqueue_style(
            'cintel-app',
            CINTEL_PLUGIN_URL . 'build/index.css',
            array( 'wp-components' ),
            $asset['version']
        );

        wp_localize_script( 'cintel-app', 'wciData', array(
            'apiUrl'     => rest_url( 'wci/v1' ),
            'nonce'      => wp_create_nonce( 'wp_rest' ),
            'adminUrl'   => admin_url(),
            'currency'   => get_woocommerce_currency_symbol(),
            'currentPage' => isset( $_GET['page'] ) ? sanitize_text_field( wp_unslash( $_GET['page'] ) ) : 'cintel-dashboard', // phpcs:ignore WordPress.Security.NonceVerification.Recommended
        ) );
    }

    /**
     * Add CLV and Churn Risk columns to users list.
     */
    public static function add_user_columns( $columns ) {
        $columns['cintel_clv']   = __( 'CLV', 'customer-intelligence-for-woocommerce' );
        $columns['cintel_churn'] = __( 'Churn Risk', 'customer-intelligence-for-woocommerce' );
        return $columns;
    }

    /**
     * Render custom user columns.
     */
    public static function render_user_columns( $value, $column_name, $user_id ) {
        global $wpdb;
        $table = $wpdb->prefix . 'cintel_customer_clv';

        if ( $column_name === 'cintel_clv' ) {
            $clv = $wpdb->get_var( $wpdb->prepare(
                "SELECT predicted_clv FROM {$table} WHERE customer_id = %d",
                $user_id
            ) );
            return $clv ? wc_price( $clv ) : '—';
        }

        if ( $column_name === 'cintel_churn' ) {
            $risk = $wpdb->get_var( $wpdb->prepare(
                "SELECT churn_risk FROM {$table} WHERE customer_id = %d",
                $user_id
            ) );
            if ( ! $risk ) return '—';

            $colors = array(
                'low'     => '#22c55e',
                'medium'  => '#f59e0b',
                'high'    => '#f97316',
                'churned' => '#ef4444',
            );
            $color = $colors[ $risk ] ?? '#666';
            return sprintf(
                '<span style="color:%s;font-weight:600">%s</span>',
                esc_attr( $color ),
                esc_html( ucfirst( $risk ) )
            );
        }

        return $value;
    }

    /**
     * Add WordPress dashboard widget.
     */
    public static function add_dashboard_widget() {
        if ( ! current_user_can( 'manage_woocommerce' ) ) {
            return;
        }
        wp_add_dashboard_widget(
            'cintel_dashboard_widget',
            __( 'Customer Intelligence', 'customer-intelligence-for-woocommerce' ),
            array( __CLASS__, 'render_dashboard_widget' )
        );
    }

    /**
     * Render the dashboard widget.
     */
    public static function render_dashboard_widget() {
        global $wpdb;
        $table = $wpdb->prefix . 'cintel_customer_clv';

        $total = (int) $wpdb->get_var( "SELECT COUNT(*) FROM {$table} WHERE total_orders > 0" );
        $avg_clv = (float) $wpdb->get_var( "SELECT AVG(predicted_clv) FROM {$table} WHERE total_orders > 0" );
        $at_risk = (int) $wpdb->get_var( "SELECT COUNT(*) FROM {$table} WHERE churn_risk IN ('high','churned')" );
        $retention = CINTEL_Cohort_Analyzer::get_retention_rate();

        printf(
            '<div style="display:grid;grid-template-columns:1fr 1fr;gap:12px">' .
            '<div><strong>%s</strong><br><span style="font-size:20px">%s</span></div>' .
            '<div><strong>%s</strong><br><span style="font-size:20px">%s</span></div>' .
            '<div><strong>%s</strong><br><span style="font-size:20px;color:#f97316">%s</span></div>' .
            '<div><strong>%s</strong><br><span style="font-size:20px">%s%%</span></div>' .
            '</div>' .
            '<p><a href="%s" class="button">%s</a></p>',
            esc_html__( 'Total Customers', 'customer-intelligence-for-woocommerce' ),
            esc_html( number_format_i18n( $total ) ),
            esc_html__( 'Avg CLV', 'customer-intelligence-for-woocommerce' ),
            wp_kses_post( wc_price( $avg_clv ) ),
            esc_html__( 'At Risk', 'customer-intelligence-for-woocommerce' ),
            esc_html( number_format_i18n( $at_risk ) ),
            esc_html__( 'Retention Rate', 'customer-intelligence-for-woocommerce' ),
            esc_html( $retention ),
            esc_url( admin_url( 'admin.php?page=cintel-dashboard' ) ),
            esc_html__( 'View Full Dashboard', 'customer-intelligence-for-woocommerce' )
        );
    }
}
