<?php
defined( 'ABSPATH' ) || exit;

class CINTEL_Export_Handler {

    /**
     * Export segment customers as CSV.
     */
    public static function export_csv( $segment = '', $churn_risk = '' ) {
        global $wpdb;
        $table = $wpdb->prefix . 'cintel_customer_clv';

        // Filters are appended as placeholder-only fragments so the SQL can stay inline
        // inside prepare() below — Plugin Check rejects pre-assembled query variables.
        $filter_sql = '';
        $args       = array();

        if ( ! empty( $segment ) ) {
            $filter_sql .= ' AND rfm_segment = %s';
            $args[]      = $segment;
        }

        if ( ! empty( $churn_risk ) ) {
            $filter_sql .= ' AND churn_risk = %s';
            $args[]      = $churn_risk;
        }

        $columns = 'customer_id, email, first_order_date, last_order_date, total_orders,
                    total_spent, avg_order_value, predicted_clv, recency_score, frequency_score,
                    monetary_score, rfm_segment, churn_risk, days_since_last_order,
                    expected_next_order_date, acquisition_source';

        if ( $args ) {
            // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared -- $filter_sql's only variable parts are %s placeholders filled by $args; $columns is a literal list and the table name derives from $wpdb->prefix.
            $results = $wpdb->get_results( $wpdb->prepare( "SELECT {$columns} FROM {$table} WHERE 1=1{$filter_sql} ORDER BY predicted_clv DESC", ...$args ), ARRAY_A );
        } else {
            // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared -- no user input; $columns is a literal list and the table name derives from $wpdb->prefix.
            $results = $wpdb->get_results( "SELECT {$columns} FROM {$table} ORDER BY predicted_clv DESC", ARRAY_A );
        }

        if ( empty( $results ) ) {
            return '';
        }

        return self::build_csv(
            array(
                'Customer ID', 'Email', 'First Order', 'Last Order', 'Total Orders',
                'Total Spent', 'AOV', 'Predicted CLV', 'Recency Score', 'Frequency Score',
                'Monetary Score', 'RFM Segment', 'Churn Risk', 'Days Since Last Order',
                'Expected Next Order', 'Acquisition Source',
            ),
            $results
        );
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

        $columns = 'email, rfm_segment as SEGMENT, predicted_clv as CLV,
                    total_orders as ORDERS, total_spent as TOTAL_SPENT,
                    churn_risk as CHURN_RISK, avg_order_value as AOV';

        if ( ! empty( $segment ) ) {
            // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared -- the segment filter is a %s placeholder filled by prepare(); $columns is a literal list and the table name derives from $wpdb->prefix.
            $results = $wpdb->get_results( $wpdb->prepare( "SELECT {$columns} FROM {$table} WHERE email != '' AND rfm_segment = %s ORDER BY predicted_clv DESC", $segment ), ARRAY_A );
        } else {
            // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared -- no user input; $columns is a literal list and the table name derives from $wpdb->prefix.
            $results = $wpdb->get_results( "SELECT {$columns} FROM {$table} WHERE email != '' ORDER BY predicted_clv DESC", ARRAY_A );
        }

        if ( empty( $results ) ) {
            return '';
        }

        return self::build_csv(
            array( 'Email Address', 'SEGMENT', 'CLV', 'ORDERS', 'TOTAL_SPENT', 'CHURN_RISK', 'AOV' ),
            $results
        );
    }

    /**
     * Build a CSV document in memory (no filesystem handles — Plugin Check compliant).
     *
     * @param array $header Column headings.
     * @param array $rows   Result rows; values are written in column order.
     * @return string
     */
    private static function build_csv( $header, $rows ) {
        $lines = array( self::csv_line( $header ) );

        foreach ( $rows as $row ) {
            $lines[] = self::csv_line( array_values( $row ) );
        }

        return implode( "\r\n", $lines ) . "\r\n";
    }

    /**
     * Join one row of values into an escaped CSV line.
     *
     * @param array $values Field values.
     * @return string
     */
    private static function csv_line( $values ) {
        return implode( ',', array_map( array( __CLASS__, 'csv_escape' ), array_map( 'strval', $values ) ) );
    }

    /**
     * Escape a single CSV field per RFC 4180.
     *
     * @param string $value Field value.
     * @return string
     */
    private static function csv_escape( $value ) {
        if ( preg_match( '/[",\r\n]/', $value ) ) {
            return '"' . str_replace( '"', '""', $value ) . '"';
        }
        return $value;
    }
}
