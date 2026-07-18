<?php
defined( 'ABSPATH' ) || exit;

class CINTEL_Data_Processor {

    public static function init() {
        add_action( 'cintel_daily_recalculation', array( __CLASS__, 'run_batch' ) );
        add_action( 'cintel_weekly_churn_digest', array( 'CINTEL_Churn_Predictor', 'send_digest' ) );
        add_action( 'woocommerce_order_status_completed', array( __CLASS__, 'on_order_complete' ) );
        add_action( 'woocommerce_order_status_processing', array( __CLASS__, 'on_order_complete' ) );
    }

    /**
     * Run a batch of customer recalculations.
     */
    public static function run_batch() {
        $batch_size = (int) get_option( 'cintel_batch_size', 100 );
        $offset     = (int) get_transient( 'cintel_batch_offset' );

        $customer_ids = CINTEL_CLV_Calculator::get_customer_ids( $offset, $batch_size );

        if ( empty( $customer_ids ) ) {
            // All done — run RFM scoring, churn updates, and cohort analysis.
            delete_transient( 'cintel_batch_offset' );
            CINTEL_RFM_Scorer::score_all();
            CINTEL_Churn_Predictor::update_all();
            CINTEL_Cohort_Analyzer::build_cohorts();
            update_option( 'cintel_last_full_calculation', current_time( 'mysql' ) );
            return;
        }

        foreach ( $customer_ids as $customer_id ) {
            self::process_customer( (int) $customer_id );
        }

        // Schedule next batch.
        set_transient( 'cintel_batch_offset', $offset + $batch_size, HOUR_IN_SECONDS );
        wp_schedule_single_event( time() + 30, 'cintel_daily_recalculation' );
    }

    /**
     * Process a single customer — calculate CLV and save.
     */
    public static function process_customer( $customer_id ) {
        $data = CINTEL_CLV_Calculator::calculate( $customer_id );
        if ( ! $data ) {
            return;
        }

        $churn_risk = CINTEL_Churn_Predictor::predict( $data );
        $data['churn_risk'] = $churn_risk;
        $data['last_calculated'] = current_time( 'mysql' );

        self::save_customer_data( $data );
    }

    /**
     * Save customer CLV data to cache table.
     */
    private static function save_customer_data( $data ) {
        global $wpdb;
        $table = $wpdb->prefix . 'cintel_customer_clv';

        $wpdb->replace( $table, array(
            'customer_id'             => $data['customer_id'],
            'email'                   => $data['email'],
            'first_order_date'        => $data['first_order_date'],
            'last_order_date'         => $data['last_order_date'],
            'total_orders'            => $data['total_orders'],
            'total_spent'             => $data['total_spent'],
            'avg_order_value'         => $data['avg_order_value'],
            'avg_days_between_orders' => $data['avg_days_between_orders'],
            'predicted_clv'           => $data['predicted_clv'],
            'churn_risk'              => $data['churn_risk'],
            'days_since_last_order'   => $data['days_since_last_order'],
            'expected_next_order_date' => $data['expected_next_order_date'],
            'acquisition_source'      => $data['acquisition_source'],
            'last_calculated'         => $data['last_calculated'],
        ), array(
            '%d', '%s', '%s', '%s', '%d', '%f', '%f', '%f', '%f', '%s', '%d', '%s', '%s', '%s',
        ) );
    }

    /**
     * Trigger recalculation when an order is completed.
     */
    public static function on_order_complete( $order_id ) {
        $order = wc_get_order( $order_id );
        if ( ! $order ) return;

        $customer_id = $order->get_customer_id();
        if ( $customer_id > 0 ) {
            self::process_customer( $customer_id );
        }
    }

    /**
     * Force full recalculation (triggered from settings).
     */
    public static function force_recalculate() {
        delete_transient( 'cintel_batch_offset' );
        set_transient( 'cintel_batch_offset', 0, HOUR_IN_SECONDS );

        // Start immediately.
        self::run_batch();
    }

    /**
     * Get processing status.
     */
    public static function get_status() {
        $offset = get_transient( 'cintel_batch_offset' );
        $total  = CINTEL_CLV_Calculator::get_total_customers();
        $last   = get_option( 'cintel_last_full_calculation', '' );

        return array(
            'is_processing'      => false !== $offset,
            'processed'          => $offset ? (int) $offset : $total,
            'total'              => $total,
            'last_calculation'   => $last,
            'progress_percent'   => $total > 0 ? min( 100, round( ( ( $offset ?: $total ) / $total ) * 100 ) ) : 0,
        );
    }
}
