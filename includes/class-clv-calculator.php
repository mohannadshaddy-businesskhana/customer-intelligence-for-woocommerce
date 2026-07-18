<?php
defined( 'ABSPATH' ) || exit;

class CINTEL_CLV_Calculator {

    /**
     * Calculate CLV metrics for a single customer.
     *
     * @param int $customer_id WooCommerce customer ID.
     * @return array|false Customer data array or false if no orders.
     */
    public static function calculate( $customer_id ) {
        global $wpdb;

        $hpos_enabled = self::is_hpos_enabled();

        if ( $hpos_enabled ) {
            $orders = $wpdb->get_results( $wpdb->prepare(
                "SELECT id, date_created_gmt, total_amount
                 FROM {$wpdb->prefix}wc_orders
                 WHERE customer_id = %d AND status IN ('wc-completed','wc-processing')
                 ORDER BY date_created_gmt ASC",
                $customer_id
            ) );
        } else {
            $orders = $wpdb->get_results( $wpdb->prepare(
                "SELECT p.ID as id, p.post_date_gmt as date_created_gmt,
                        pm.meta_value as total_amount
                 FROM {$wpdb->posts} p
                 INNER JOIN {$wpdb->postmeta} pm ON p.ID = pm.post_id AND pm.meta_key = '_order_total'
                 INNER JOIN {$wpdb->postmeta} cm ON p.ID = cm.post_id AND cm.meta_key = '_customer_user' AND cm.meta_value = %d
                 WHERE p.post_type = 'shop_order' AND p.post_status IN ('wc-completed','wc-processing')
                 ORDER BY p.post_date_gmt ASC",
                $customer_id
            ) );
        }

        if ( empty( $orders ) ) {
            return false;
        }

        $total_orders = count( $orders );
        $total_spent  = array_sum( array_column( $orders, 'total_amount' ) );
        $avg_order_value = $total_spent / $total_orders;

        $first_order_date = $orders[0]->date_created_gmt;
        $last_order_date  = $orders[ $total_orders - 1 ]->date_created_gmt;

        $first_ts = strtotime( $first_order_date );
        $last_ts  = strtotime( $last_order_date );
        $now_ts   = time();

        $days_since_last = max( 0, floor( ( $now_ts - $last_ts ) / DAY_IN_SECONDS ) );

        // Calculate average days between orders.
        $avg_days_between = 0;
        if ( $total_orders > 1 ) {
            $intervals = array();
            for ( $i = 1; $i < $total_orders; $i++ ) {
                $prev_ts = strtotime( $orders[ $i - 1 ]->date_created_gmt );
                $curr_ts = strtotime( $orders[ $i ]->date_created_gmt );
                $intervals[] = max( 1, floor( ( $curr_ts - $prev_ts ) / DAY_IN_SECONDS ) );
            }
            $avg_days_between = array_sum( $intervals ) / count( $intervals );
        }

        // Calculate predicted CLV.
        $months_as_customer = max( 1, ( $now_ts - $first_ts ) / ( DAY_IN_SECONDS * 30 ) );
        $purchase_frequency = $total_orders / $months_as_customer;

        // Estimate customer lifespan (in months) based on avg interval.
        if ( $avg_days_between > 0 ) {
            $estimated_churn_rate = max( 0.01, 1 - ( 1 / max( 1, $avg_days_between / 30 ) ) );
            $customer_lifespan = min( 120, 1 / $estimated_churn_rate ); // Cap at 10 years.
        } else {
            $customer_lifespan = 12; // Default 1 year for single-order customers.
        }

        $predicted_clv = $avg_order_value * $purchase_frequency * $customer_lifespan;

        // Expected next order date.
        $expected_next = null;
        if ( $avg_days_between > 0 && $total_orders >= 2 ) {
            $expected_next = gmdate( 'Y-m-d', $last_ts + ( $avg_days_between * DAY_IN_SECONDS ) );
        }

        // Get customer email.
        $customer = new WC_Customer( $customer_id );
        $email = $customer->get_email();

        // Get acquisition source from first order.
        $acq_source = '';
        $first_order = wc_get_order( $orders[0]->id );
        if ( $first_order ) {
            $acq_source = $first_order->get_meta( '_wc_order_attribution_utm_source' );
            if ( empty( $acq_source ) ) {
                $acq_source = $first_order->get_meta( '_utm_source' );
            }
        }

        return array(
            'customer_id'             => $customer_id,
            'email'                   => $email,
            'first_order_date'        => gmdate( 'Y-m-d', $first_ts ),
            'last_order_date'         => gmdate( 'Y-m-d', $last_ts ),
            'total_orders'            => $total_orders,
            'total_spent'             => round( $total_spent, 4 ),
            'avg_order_value'         => round( $avg_order_value, 4 ),
            'avg_days_between_orders' => round( $avg_days_between, 2 ),
            'predicted_clv'           => round( $predicted_clv, 4 ),
            'days_since_last_order'   => $days_since_last,
            'expected_next_order_date' => $expected_next,
            'acquisition_source'      => sanitize_text_field( $acq_source ),
        );
    }

    /**
     * Get all customer IDs with orders.
     */
    public static function get_customer_ids( $offset = 0, $limit = 100 ) {
        global $wpdb;

        if ( self::is_hpos_enabled() ) {
            return $wpdb->get_col( $wpdb->prepare(
                "SELECT DISTINCT customer_id
                 FROM {$wpdb->prefix}wc_orders
                 WHERE customer_id > 0 AND status IN ('wc-completed','wc-processing')
                 ORDER BY customer_id ASC
                 LIMIT %d OFFSET %d",
                $limit, $offset
            ) );
        }

        return $wpdb->get_col( $wpdb->prepare(
            "SELECT DISTINCT cm.meta_value
             FROM {$wpdb->postmeta} cm
             INNER JOIN {$wpdb->posts} p ON cm.post_id = p.ID
             WHERE cm.meta_key = '_customer_user' AND cm.meta_value > 0
               AND p.post_type = 'shop_order' AND p.post_status IN ('wc-completed','wc-processing')
             ORDER BY cm.meta_value ASC
             LIMIT %d OFFSET %d",
            $limit, $offset
        ) );
    }

    /**
     * Get total number of customers with orders.
     */
    public static function get_total_customers() {
        global $wpdb;

        if ( self::is_hpos_enabled() ) {
            return (int) $wpdb->get_var(
                "SELECT COUNT(DISTINCT customer_id)
                 FROM {$wpdb->prefix}wc_orders
                 WHERE customer_id > 0 AND status IN ('wc-completed','wc-processing')"
            );
        }

        return (int) $wpdb->get_var(
            "SELECT COUNT(DISTINCT cm.meta_value)
             FROM {$wpdb->postmeta} cm
             INNER JOIN {$wpdb->posts} p ON cm.post_id = p.ID
             WHERE cm.meta_key = '_customer_user' AND cm.meta_value > 0
               AND p.post_type = 'shop_order' AND p.post_status IN ('wc-completed','wc-processing')"
        );
    }

    private static function is_hpos_enabled() {
        return class_exists( '\Automattic\WooCommerce\Utilities\OrderUtil' )
            && \Automattic\WooCommerce\Utilities\OrderUtil::custom_orders_table_usage_is_enabled();
    }
}
