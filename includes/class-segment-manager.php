<?php
defined( 'ABSPATH' ) || exit;

class CINTEL_Segment_Manager {

    /**
     * Get all segment definitions with descriptions and recommended actions.
     */
    public static function get_segment_definitions() {
        return array(
            'Champions' => array(
                'description' => __( 'Best customers — high recency, frequency, and monetary value.', 'customer-intelligence-for-woocommerce' ),
                'action'      => __( 'Reward them. Offer exclusives, loyalty programs, early access.', 'customer-intelligence-for-woocommerce' ),
                'color'       => '#22c55e',
                'icon'        => 'trophy',
            ),
            'Loyal' => array(
                'description' => __( 'Regular customers with good engagement.', 'customer-intelligence-for-woocommerce' ),
                'action'      => __( 'Upsell higher-value products. Ask for reviews and referrals.', 'customer-intelligence-for-woocommerce' ),
                'color'       => '#3b82f6',
                'icon'        => 'heart',
            ),
            'Potential Loyalists' => array(
                'description' => __( 'Recent customers with few orders — promising potential.', 'customer-intelligence-for-woocommerce' ),
                'action'      => __( 'Nurture with onboarding emails, membership offers, recommendations.', 'customer-intelligence-for-woocommerce' ),
                'color'       => '#a855f7',
                'icon'        => 'star',
            ),
            'Need Attention' => array(
                'description' => __( 'Average customers who could go either way.', 'customer-intelligence-for-woocommerce' ),
                'action'      => __( 'Send limited-time offers, personalized recommendations.', 'customer-intelligence-for-woocommerce' ),
                'color'       => '#f59e0b',
                'icon'        => 'bell',
            ),
            'At Risk' => array(
                'description' => __( 'Previously active customers showing signs of disengagement.', 'customer-intelligence-for-woocommerce' ),
                'action'      => __( 'Win-back campaigns, personal outreach, special discounts.', 'customer-intelligence-for-woocommerce' ),
                'color'       => '#f97316',
                'icon'        => 'warning',
            ),
            'Hibernating' => array(
                'description' => __( 'High spenders who have gone quiet.', 'customer-intelligence-for-woocommerce' ),
                'action'      => __( 'Re-engagement emails with new product announcements, exclusive offers.', 'customer-intelligence-for-woocommerce' ),
                'color'       => '#6366f1',
                'icon'        => 'moon',
            ),
            'Lost' => array(
                'description' => __( 'Inactive customers with low engagement history.', 'customer-intelligence-for-woocommerce' ),
                'action'      => __( 'Last-chance campaigns. Consider removing from active lists.', 'customer-intelligence-for-woocommerce' ),
                'color'       => '#ef4444',
                'icon'        => 'x-circle',
            ),
        );
    }

    /**
     * Get customers in a specific segment.
     */
    public static function get_customers_by_segment( $segment, $limit = 50, $offset = 0, $orderby = 'predicted_clv', $order = 'DESC' ) {
        global $wpdb;
        $table = $wpdb->prefix . 'cintel_customer_clv';

        $allowed_orderby = array( 'predicted_clv', 'total_spent', 'total_orders', 'days_since_last_order', 'last_order_date' );
        $orderby = in_array( $orderby, $allowed_orderby, true ) ? $orderby : 'predicted_clv';
        $order   = strtoupper( $order ) === 'ASC' ? 'ASC' : 'DESC';

        return $wpdb->get_results( $wpdb->prepare(
            "SELECT * FROM {$table}
             WHERE rfm_segment = %s
             ORDER BY {$orderby} {$order}
             LIMIT %d OFFSET %d",
            $segment, $limit, $offset
        ) );
    }

    /**
     * Count customers in a segment.
     */
    public static function count_by_segment( $segment ) {
        global $wpdb;
        $table = $wpdb->prefix . 'cintel_customer_clv';

        return (int) $wpdb->get_var( $wpdb->prepare(
            "SELECT COUNT(*) FROM {$table} WHERE rfm_segment = %s",
            $segment
        ) );
    }

    /**
     * Get all segments with counts and definitions.
     */
    public static function get_all_segments_with_data() {
        $definitions = self::get_segment_definitions();
        $summary = CINTEL_RFM_Scorer::get_segment_summary();

        $segments = array();
        foreach ( $definitions as $name => $def ) {
            $data = null;
            foreach ( $summary as $s ) {
                if ( $s->rfm_segment === $name ) {
                    $data = $s;
                    break;
                }
            }

            $segments[] = array(
                'name'           => $name,
                'description'    => $def['description'],
                'action'         => $def['action'],
                'color'          => $def['color'],
                'icon'           => $def['icon'],
                'customer_count' => $data ? (int) $data->customer_count : 0,
                'total_clv'      => $data ? round( (float) $data->total_clv, 2 ) : 0,
                'avg_clv'        => $data ? round( (float) $data->avg_clv, 2 ) : 0,
                'avg_spent'      => $data ? round( (float) $data->avg_spent, 2 ) : 0,
                'avg_orders'     => $data ? round( (float) $data->avg_orders, 1 ) : 0,
            );
        }

        return $segments;
    }
}
