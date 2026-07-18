<?php
defined( 'ABSPATH' ) || exit;

class CINTEL_Churn_Predictor {

    /**
     * Calculate churn risk for a customer based on their order interval.
     *
     * @param array $data Customer data from CLV calculator.
     * @return string Churn risk level: low, medium, high, churned.
     */
    public static function predict( $data ) {
        $min_orders = (int) get_option( 'cintel_min_orders_for_prediction', 2 );

        if ( $data['total_orders'] < $min_orders ) {
            // Not enough data — use simple time-based heuristic.
            if ( $data['days_since_last_order'] > 180 ) return 'churned';
            if ( $data['days_since_last_order'] > 90 )  return 'high';
            if ( $data['days_since_last_order'] > 45 )  return 'medium';
            return 'low';
        }

        $avg_interval     = $data['avg_days_between_orders'];
        $days_since_last  = $data['days_since_last_order'];

        if ( $avg_interval <= 0 ) {
            return 'low';
        }

        $churned_mult = (float) get_option( 'cintel_churn_multiplier_churned', 3 );
        $high_mult    = (float) get_option( 'cintel_churn_multiplier_high', 2 );

        if ( $days_since_last > $churned_mult * $avg_interval ) return 'churned';
        if ( $days_since_last > $high_mult * $avg_interval )    return 'high';
        if ( $days_since_last > 1.5 * $avg_interval )           return 'medium';

        return 'low';
    }

    /**
     * Update churn risk for all customers.
     */
    public static function update_all() {
        global $wpdb;
        $table = $wpdb->prefix . 'cintel_customer_clv';

        $customers = $wpdb->get_results(
            "SELECT customer_id, total_orders, avg_days_between_orders, days_since_last_order, last_order_date
             FROM {$table}"
        );

        foreach ( $customers as $c ) {
            $data = array(
                'total_orders'            => (int) $c->total_orders,
                'avg_days_between_orders' => (float) $c->avg_days_between_orders,
                'days_since_last_order'   => (int) $c->days_since_last_order,
            );

            $risk = self::predict( $data );

            $wpdb->update(
                $table,
                array( 'churn_risk' => $risk ),
                array( 'customer_id' => $c->customer_id ),
                array( '%s' ),
                array( '%d' )
            );
        }
    }

    /**
     * Get churn risk summary.
     */
    public static function get_summary() {
        global $wpdb;
        $table = $wpdb->prefix . 'cintel_customer_clv';

        return $wpdb->get_results(
            "SELECT churn_risk,
                    COUNT(*) as count,
                    SUM(predicted_clv) as total_clv_at_risk,
                    AVG(days_since_last_order) as avg_days_inactive
             FROM {$table}
             GROUP BY churn_risk
             ORDER BY FIELD(churn_risk, 'churned', 'high', 'medium', 'low')"
        );
    }

    /**
     * Get at-risk customers with details.
     */
    public static function get_at_risk_customers( $risk_levels = array( 'high', 'churned' ), $limit = 50, $offset = 0 ) {
        global $wpdb;
        $table = $wpdb->prefix . 'cintel_customer_clv';

        $placeholders = implode( ',', array_fill( 0, count( $risk_levels ), '%s' ) );
        $args = array_merge( $risk_levels, array( $limit, $offset ) );

        return $wpdb->get_results( $wpdb->prepare(
            "SELECT * FROM {$table}
             WHERE churn_risk IN ({$placeholders})
             ORDER BY predicted_clv DESC
             LIMIT %d OFFSET %d",
            ...$args
        ) );
    }

    /**
     * Get newly at-risk customers (became at-risk in last 7 days).
     * Based on expected_next_order_date being in the past.
     */
    public static function get_newly_at_risk( $days = 7 ) {
        global $wpdb;
        $table = $wpdb->prefix . 'cintel_customer_clv';

        return $wpdb->get_results( $wpdb->prepare(
            "SELECT * FROM {$table}
             WHERE churn_risk IN ('high', 'churned')
               AND expected_next_order_date >= DATE_SUB(CURDATE(), INTERVAL %d DAY)
               AND expected_next_order_date < CURDATE()
             ORDER BY predicted_clv DESC",
            $days
        ) );
    }

    /**
     * Send weekly churn digest email.
     */
    public static function send_digest() {
        if ( 'yes' !== get_option( 'cintel_digest_enabled', 'yes' ) ) {
            return;
        }

        $email = get_option( 'cintel_digest_email', get_option( 'admin_email' ) );
        $newly_at_risk = self::get_newly_at_risk( 7 );

        if ( empty( $newly_at_risk ) ) {
            return;
        }

        $summary = self::get_summary();
        $site_name = get_bloginfo( 'name' );

        $body = sprintf(
            "Customer Intelligence Weekly Digest for %s\n" .
            "==========================================\n\n" .
            "New At-Risk Customers This Week: %d\n\n",
            $site_name,
            count( $newly_at_risk )
        );

        // Summary by risk level.
        $body .= "Risk Level Summary:\n";
        foreach ( $summary as $s ) {
            $body .= sprintf(
                "  %s: %d customers (CLV at risk: %s)\n",
                ucfirst( $s->churn_risk ),
                $s->count,
                wc_price( $s->total_clv_at_risk )
            );
        }

        $body .= "\nTop At-Risk Customers:\n";
        $count = 0;
        foreach ( $newly_at_risk as $c ) {
            if ( $count >= 10 ) break;
            $body .= sprintf(
                "  - %s (CLV: %s, Last order: %d days ago)\n",
                $c->email,
                wc_price( $c->predicted_clv ),
                $c->days_since_last_order
            );
            $count++;
        }

        $body .= sprintf(
            "\nView full report: %s\n",
            admin_url( 'admin.php?page=cintel-churn-risk' )
        );

        wp_mail(
            $email,
            sprintf( '[%s] Customer Churn Alert — %d at-risk customers', $site_name, count( $newly_at_risk ) ),
            $body
        );
    }
}
