<?php
defined( 'ABSPATH' ) || exit;

class CINTEL_Export_Handler {

    /**
     * Export segment customers as CSV.
     */
    public static function export_csv( $segment = '', $churn_risk = '' ) {
        global $wpdb;
        $table = $wpdb->prefix . 'cintel_customer_clv';

        $where = 'WHERE 1=1';
        $args  = array();

        if ( ! empty( $segment ) ) {
            $where .= ' AND rfm_segment = %s';
            $args[] = $segment;
        }

        if ( ! empty( $churn_risk ) ) {
            $where .= ' AND churn_risk = %s';
            $args[] = $churn_risk;
        }

        $query = "SELECT customer_id, email, first_order_date, last_order_date, total_orders,
                         total_spent, avg_order_value, predicted_clv, recency_score, frequency_score,
                         monetary_score, rfm_segment, churn_risk, days_since_last_order,
                         expected_next_order_date, acquisition_source
                  FROM {$table} {$where}
                  ORDER BY predicted_clv DESC";

        if ( ! empty( $args ) ) {
            $query = $wpdb->prepare( $query, ...$args );
        }

        $results = $wpdb->get_results( $query, ARRAY_A );

        if ( empty( $results ) ) {
            return '';
        }

        $csv = fopen( 'php://temp', 'r+' );

        // Headers.
        fputcsv( $csv, array(
            'Customer ID', 'Email', 'First Order', 'Last Order', 'Total Orders',
            'Total Spent', 'AOV', 'Predicted CLV', 'Recency Score', 'Frequency Score',
            'Monetary Score', 'RFM Segment', 'Churn Risk', 'Days Since Last Order',
            'Expected Next Order', 'Acquisition Source',
        ) );

        foreach ( $results as $row ) {
            fputcsv( $csv, $row );
        }

        rewind( $csv );
        $output = stream_get_contents( $csv );
        fclose( $csv );

        return $output;
    }

    /**
     * Handle CSV download request.
     */
    public static function handle_download() {
        if ( ! isset( $_GET['cintel_export'] ) ) {
            return;
        }

        if ( ! current_user_can( 'manage_woocommerce' ) ) {
            wp_die( esc_html__( 'Unauthorized', 'customer-intelligence-for-woocommerce' ), 403 );
        }

        $nonce = isset( $_GET['_wpnonce'] ) ? sanitize_text_field( wp_unslash( $_GET['_wpnonce'] ) ) : '';
        if ( ! wp_verify_nonce( $nonce, 'cintel_export' ) ) {
            wp_die( esc_html__( 'Invalid security token.', 'customer-intelligence-for-woocommerce' ), 403 );
        }

        $segment    = isset( $_GET['segment'] ) ? sanitize_text_field( wp_unslash( $_GET['segment'] ) ) : '';
        $churn_risk = isset( $_GET['churn_risk'] ) ? sanitize_text_field( wp_unslash( $_GET['churn_risk'] ) ) : '';

        $csv = self::export_csv( $segment, $churn_risk );
        if ( empty( $csv ) ) {
            wp_die( esc_html__( 'No data to export.', 'customer-intelligence-for-woocommerce' ) );
        }

        $filename = 'customer-intelligence';
        if ( $segment )    $filename .= '-' . sanitize_file_name( $segment );
        if ( $churn_risk ) $filename .= '-' . sanitize_file_name( $churn_risk );
        $filename .= '-' . gmdate( 'Y-m-d' ) . '.csv';

        nocache_headers();
        header( 'Content-Type: text/csv; charset=utf-8' );
        header( 'Content-Disposition: attachment; filename=' . sanitize_file_name( $filename ) );

        // CSV is generated server-side from sanitized DB data; raw output is intentional.
        echo $csv; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
        exit;
    }

    /**
     * Get Mailchimp-compatible export (email + merge fields).
     */
    public static function export_mailchimp_csv( $segment = '' ) {
        global $wpdb;
        $table = $wpdb->prefix . 'cintel_customer_clv';

        $where = "WHERE email != ''";
        $args  = array();

        if ( ! empty( $segment ) ) {
            $where .= ' AND rfm_segment = %s';
            $args[] = $segment;
        }

        $query = "SELECT email, rfm_segment as SEGMENT, predicted_clv as CLV,
                         total_orders as ORDERS, total_spent as TOTAL_SPENT,
                         churn_risk as CHURN_RISK, avg_order_value as AOV
                  FROM {$table} {$where}
                  ORDER BY predicted_clv DESC";

        if ( ! empty( $args ) ) {
            $query = $wpdb->prepare( $query, ...$args );
        }

        $results = $wpdb->get_results( $query, ARRAY_A );

        if ( empty( $results ) ) {
            return '';
        }

        $csv = fopen( 'php://temp', 'r+' );
        fputcsv( $csv, array( 'Email Address', 'SEGMENT', 'CLV', 'ORDERS', 'TOTAL_SPENT', 'CHURN_RISK', 'AOV' ) );

        foreach ( $results as $row ) {
            fputcsv( $csv, $row );
        }

        rewind( $csv );
        $output = stream_get_contents( $csv );
        fclose( $csv );

        return $output;
    }
}
