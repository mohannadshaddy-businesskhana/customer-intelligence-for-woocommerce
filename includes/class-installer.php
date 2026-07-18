<?php
defined( 'ABSPATH' ) || exit;

class CINTEL_Installer {

    public static function activate() {
        self::create_tables();
        self::set_default_options();
        self::schedule_events();
        update_option( 'cintel_version', CINTEL_VERSION );
    }

    private static function create_tables() {
        global $wpdb;

        $charset_collate = $wpdb->get_charset_collate();

        $sql = "CREATE TABLE {$wpdb->prefix}cintel_customer_clv (
            customer_id BIGINT UNSIGNED NOT NULL,
            email VARCHAR(255) DEFAULT '',
            first_order_date DATE DEFAULT NULL,
            last_order_date DATE DEFAULT NULL,
            total_orders INT UNSIGNED DEFAULT 0,
            total_spent DECIMAL(15,4) DEFAULT 0,
            avg_order_value DECIMAL(15,4) DEFAULT 0,
            avg_days_between_orders DECIMAL(10,2) DEFAULT 0,
            predicted_clv DECIMAL(15,4) DEFAULT 0,
            recency_score TINYINT UNSIGNED DEFAULT 0,
            frequency_score TINYINT UNSIGNED DEFAULT 0,
            monetary_score TINYINT UNSIGNED DEFAULT 0,
            rfm_segment VARCHAR(50) DEFAULT '',
            churn_risk VARCHAR(10) DEFAULT 'low',
            days_since_last_order INT UNSIGNED DEFAULT 0,
            expected_next_order_date DATE DEFAULT NULL,
            acquisition_source VARCHAR(255) DEFAULT '',
            last_calculated DATETIME DEFAULT NULL,
            PRIMARY KEY (customer_id),
            KEY idx_segment (rfm_segment),
            KEY idx_churn (churn_risk),
            KEY idx_clv (predicted_clv)
        ) $charset_collate;

        CREATE TABLE {$wpdb->prefix}cintel_customer_cohorts (
            cohort_month VARCHAR(7) NOT NULL,
            month_number INT UNSIGNED NOT NULL,
            active_customers INT UNSIGNED DEFAULT 0,
            total_revenue DECIMAL(15,4) DEFAULT 0,
            retained_pct DECIMAL(8,4) DEFAULT 0,
            PRIMARY KEY (cohort_month, month_number)
        ) $charset_collate;";

        require_once ABSPATH . 'wp-admin/includes/upgrade.php';
        dbDelta( $sql );
    }

    private static function set_default_options() {
        $defaults = array(
            'cintel_batch_size'          => 100,
            'cintel_recalc_frequency'    => 'daily',
            'cintel_churn_multiplier_high' => 2,
            'cintel_churn_multiplier_churned' => 3,
            'cintel_min_orders_for_prediction' => 2,
            'cintel_digest_enabled'      => 'yes',
            'cintel_digest_email'        => get_option( 'admin_email' ),
        );

        foreach ( $defaults as $key => $value ) {
            if ( false === get_option( $key ) ) {
                update_option( $key, $value );
            }
        }
    }

    private static function schedule_events() {
        if ( ! wp_next_scheduled( 'cintel_daily_recalculation' ) ) {
            wp_schedule_event( time(), 'daily', 'cintel_daily_recalculation' );
        }
        if ( ! wp_next_scheduled( 'cintel_weekly_churn_digest' ) ) {
            wp_schedule_event( time(), 'weekly', 'cintel_weekly_churn_digest' );
        }
    }
}
