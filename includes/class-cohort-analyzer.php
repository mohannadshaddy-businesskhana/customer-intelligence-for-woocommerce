<?php
defined( 'ABSPATH' ) || exit;

class CINTEL_Cohort_Analyzer {

    /**
     * Build cohort retention data and cache it.
     *
     * @param int $months_back How many months of cohorts to analyze.
     */
    public static function build_cohorts( $months_back = 12 ) {
        global $wpdb;

        $hpos = self::is_hpos_enabled();

        // Get first purchase month for each customer.
        if ( $hpos ) {
            $first_orders = $wpdb->get_results(
                "SELECT customer_id,
                        DATE_FORMAT(MIN(date_created_gmt), '%Y-%m') as cohort_month,
                        MIN(date_created_gmt) as first_order_date
                 FROM {$wpdb->prefix}wc_orders
                 WHERE customer_id > 0 AND status IN ('wc-completed','wc-processing')
                 GROUP BY customer_id"
            );
        } else {
            $first_orders = $wpdb->get_results(
                "SELECT cm.meta_value as customer_id,
                        DATE_FORMAT(MIN(p.post_date_gmt), '%Y-%m') as cohort_month,
                        MIN(p.post_date_gmt) as first_order_date
                 FROM {$wpdb->posts} p
                 INNER JOIN {$wpdb->postmeta} cm ON p.ID = cm.post_id AND cm.meta_key = '_customer_user'
                 WHERE p.post_type = 'shop_order' AND p.post_status IN ('wc-completed','wc-processing')
                   AND cm.meta_value > 0
                 GROUP BY cm.meta_value"
            );
        }

        if ( empty( $first_orders ) ) {
            return;
        }

        // Build customer => cohort mapping.
        $customer_cohorts = array();
        foreach ( $first_orders as $row ) {
            $customer_cohorts[ $row->customer_id ] = $row->cohort_month;
        }

        // Get all orders with dates.
        if ( $hpos ) {
            $all_orders = $wpdb->get_results(
                "SELECT customer_id,
                        DATE_FORMAT(date_created_gmt, '%Y-%m') as order_month,
                        total_amount
                 FROM {$wpdb->prefix}wc_orders
                 WHERE customer_id > 0 AND status IN ('wc-completed','wc-processing')"
            );
        } else {
            $all_orders = $wpdb->get_results(
                "SELECT cm.meta_value as customer_id,
                        DATE_FORMAT(p.post_date_gmt, '%Y-%m') as order_month,
                        pm.meta_value as total_amount
                 FROM {$wpdb->posts} p
                 INNER JOIN {$wpdb->postmeta} cm ON p.ID = cm.post_id AND cm.meta_key = '_customer_user'
                 INNER JOIN {$wpdb->postmeta} pm ON p.ID = pm.post_id AND pm.meta_key = '_order_total'
                 WHERE p.post_type = 'shop_order' AND p.post_status IN ('wc-completed','wc-processing')
                   AND cm.meta_value > 0"
            );
        }

        // Build cohort data.
        $cohort_data = array(); // [cohort_month][month_number] => { customers => [], revenue => 0 }
        $cohort_sizes = array(); // [cohort_month] => total customers in cohort

        foreach ( $first_orders as $row ) {
            if ( ! isset( $cohort_sizes[ $row->cohort_month ] ) ) {
                $cohort_sizes[ $row->cohort_month ] = 0;
            }
            $cohort_sizes[ $row->cohort_month ]++;
        }

        foreach ( $all_orders as $order ) {
            $cid = $order->customer_id;
            if ( ! isset( $customer_cohorts[ $cid ] ) ) continue;

            $cohort_month = $customer_cohorts[ $cid ];
            $order_month  = $order->order_month;

            // Calculate month number (0 = cohort month).
            $cohort_ts = strtotime( $cohort_month . '-01' );
            $order_ts  = strtotime( $order_month . '-01' );
            $month_number = (int) round( ( $order_ts - $cohort_ts ) / ( DAY_IN_SECONDS * 30 ) );

            if ( $month_number < 0 || $month_number > $months_back ) continue;

            if ( ! isset( $cohort_data[ $cohort_month ][ $month_number ] ) ) {
                $cohort_data[ $cohort_month ][ $month_number ] = array(
                    'customers' => array(),
                    'revenue'   => 0,
                );
            }

            $cohort_data[ $cohort_month ][ $month_number ]['customers'][ $cid ] = true;
            $cohort_data[ $cohort_month ][ $month_number ]['revenue'] += (float) $order->total_amount;
        }

        // Save to cache table.
        $table = $wpdb->prefix . 'cintel_customer_cohorts';
        $wpdb->query( "TRUNCATE TABLE {$table}" );

        foreach ( $cohort_data as $cohort_month => $months ) {
            $cohort_size = $cohort_sizes[ $cohort_month ] ?? 1;

            foreach ( $months as $month_number => $data ) {
                $active = count( $data['customers'] );
                $retained_pct = ( $active / max( 1, $cohort_size ) ) * 100;

                $wpdb->insert( $table, array(
                    'cohort_month'     => $cohort_month,
                    'month_number'     => $month_number,
                    'active_customers' => $active,
                    'total_revenue'    => round( $data['revenue'], 4 ),
                    'retained_pct'     => round( $retained_pct, 4 ),
                ), array( '%s', '%d', '%d', '%f', '%f' ) );
            }
        }
    }

    /**
     * Get cohort data for the frontend heatmap.
     */
    public static function get_cohort_data( $limit = 12 ) {
        global $wpdb;
        $table = $wpdb->prefix . 'cintel_customer_cohorts';

        return $wpdb->get_results( $wpdb->prepare(
            "SELECT c.* FROM {$table} c
             INNER JOIN (
                 SELECT DISTINCT cohort_month FROM {$table}
                 ORDER BY cohort_month DESC LIMIT %d
             ) recent ON c.cohort_month = recent.cohort_month
             ORDER BY c.cohort_month DESC, c.month_number ASC",
            $limit
        ) );
    }

    /**
     * Get overall retention rate.
     */
    public static function get_retention_rate() {
        global $wpdb;
        $table = $wpdb->prefix . 'cintel_customer_clv';

        $total = (int) $wpdb->get_var( "SELECT COUNT(*) FROM {$table} WHERE total_orders > 0" );
        $repeat = (int) $wpdb->get_var( "SELECT COUNT(*) FROM {$table} WHERE total_orders > 1" );

        return $total > 0 ? round( ( $repeat / $total ) * 100, 2 ) : 0;
    }

    private static function is_hpos_enabled() {
        return class_exists( '\Automattic\WooCommerce\Utilities\OrderUtil' )
            && \Automattic\WooCommerce\Utilities\OrderUtil::custom_orders_table_usage_is_enabled();
    }
}
