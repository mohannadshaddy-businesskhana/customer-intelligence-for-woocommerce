<?php
defined( 'ABSPATH' ) || exit;

class CINTEL_RFM_Scorer {

    /**
     * RFM segment definitions.
     */
    const SEGMENTS = array(
        'Champions'          => array( 'r_min' => 4, 'r_max' => 5, 'f_min' => 4, 'f_max' => 5, 'm_min' => 4, 'm_max' => 5 ),
        'Loyal'              => array( 'r_min' => 3, 'r_max' => 5, 'f_min' => 3, 'f_max' => 5, 'm_min' => 3, 'm_max' => 5 ),
        'Potential Loyalists' => array( 'r_min' => 4, 'r_max' => 5, 'f_min' => 1, 'f_max' => 2, 'm_min' => 1, 'm_max' => 5 ),
        'At Risk'            => array( 'r_min' => 1, 'r_max' => 2, 'f_min' => 3, 'f_max' => 5, 'm_min' => 1, 'm_max' => 5 ),
        'Hibernating'        => array( 'r_min' => 1, 'r_max' => 2, 'f_min' => 1, 'f_max' => 2, 'm_min' => 3, 'm_max' => 5 ),
        'Need Attention'     => array( 'r_min' => 3, 'r_max' => 3, 'f_min' => 3, 'f_max' => 3, 'm_min' => 1, 'm_max' => 5 ),
        'Lost'               => array( 'r_min' => 1, 'r_max' => 1, 'f_min' => 1, 'f_max' => 2, 'm_min' => 1, 'm_max' => 5 ),
    );

    /**
     * Calculate RFM scores for all customers using quintile-based scoring.
     */
    public static function score_all() {
        global $wpdb;
        $table = $wpdb->prefix . 'cintel_customer_clv';

        // Get all customer metrics for quintile calculation.
        $customers = $wpdb->get_results(
            "SELECT customer_id, days_since_last_order, total_orders, total_spent FROM {$table} WHERE total_orders > 0"
        );

        if ( empty( $customers ) ) {
            return;
        }

        $recency_vals   = array_column( $customers, 'days_since_last_order' );
        $frequency_vals = array_column( $customers, 'total_orders' );
        $monetary_vals  = array_column( $customers, 'total_spent' );

        $r_boundaries = self::get_quintile_boundaries( $recency_vals, true ); // Reverse: lower days = higher score.
        $f_boundaries = self::get_quintile_boundaries( $frequency_vals, false );
        $m_boundaries = self::get_quintile_boundaries( $monetary_vals, false );

        foreach ( $customers as $c ) {
            $r = self::get_quintile_score( (float) $c->days_since_last_order, $r_boundaries, true );
            $f = self::get_quintile_score( (float) $c->total_orders, $f_boundaries, false );
            $m = self::get_quintile_score( (float) $c->total_spent, $m_boundaries, false );

            $segment = self::determine_segment( $r, $f, $m );

            $wpdb->update(
                $table,
                array(
                    'recency_score'   => $r,
                    'frequency_score' => $f,
                    'monetary_score'  => $m,
                    'rfm_segment'     => $segment,
                ),
                array( 'customer_id' => $c->customer_id ),
                array( '%d', '%d', '%d', '%s' ),
                array( '%d' )
            );
        }
    }

    /**
     * Determine RFM segment based on scores.
     */
    public static function determine_segment( $r, $f, $m ) {
        // Check segments in priority order (Champions first, Lost last).
        foreach ( self::SEGMENTS as $name => $rules ) {
            if (
                $r >= $rules['r_min'] && $r <= $rules['r_max'] &&
                $f >= $rules['f_min'] && $f <= $rules['f_max'] &&
                $m >= $rules['m_min'] && $m <= $rules['m_max']
            ) {
                return $name;
            }
        }

        // Fallback: general mapping.
        $total = $r + $f + $m;
        if ( $total >= 12 ) return 'Champions';
        if ( $total >= 9 )  return 'Loyal';
        if ( $total >= 6 )  return 'Need Attention';
        if ( $total >= 3 )  return 'At Risk';
        return 'Lost';
    }

    /**
     * Get quintile boundaries for an array of values.
     */
    private static function get_quintile_boundaries( array $values, $reverse = false ) {
        sort( $values );
        $count = count( $values );

        $boundaries = array();
        for ( $i = 1; $i <= 4; $i++ ) {
            $index = (int) floor( $count * $i / 5 );
            $boundaries[] = $values[ min( $index, $count - 1 ) ];
        }

        return $boundaries;
    }

    /**
     * Get quintile score (1-5) for a value based on boundaries.
     */
    private static function get_quintile_score( $value, array $boundaries, $reverse = false ) {
        $score = 1;
        for ( $i = 0; $i < 4; $i++ ) {
            if ( $value > $boundaries[ $i ] ) {
                $score = $i + 2;
            }
        }

        return $reverse ? ( 6 - $score ) : $score;
    }

    /**
     * Get segment summary (count + total CLV per segment).
     */
    public static function get_segment_summary() {
        global $wpdb;
        $table = $wpdb->prefix . 'cintel_customer_clv';

        return $wpdb->get_results(
            "SELECT rfm_segment,
                    COUNT(*) as customer_count,
                    SUM(predicted_clv) as total_clv,
                    AVG(predicted_clv) as avg_clv,
                    AVG(total_spent) as avg_spent,
                    AVG(total_orders) as avg_orders
             FROM {$table}
             WHERE rfm_segment != ''
             GROUP BY rfm_segment
             ORDER BY total_clv DESC"
        );
    }

    /**
     * Get the RFM distribution matrix (5x5 grid).
     */
    public static function get_rfm_matrix() {
        global $wpdb;
        $table = $wpdb->prefix . 'cintel_customer_clv';

        $results = $wpdb->get_results(
            "SELECT recency_score AS r, frequency_score AS f,
                    COUNT(*) AS count, AVG(monetary_score) AS avg_m,
                    AVG(predicted_clv) AS avg_clv, rfm_segment
             FROM {$table}
             WHERE recency_score > 0 AND frequency_score > 0
             GROUP BY recency_score, frequency_score, rfm_segment
             ORDER BY recency_score DESC, frequency_score ASC"
        );

        // Build 5x5 matrix.
        $matrix = array();
        for ( $r = 5; $r >= 1; $r-- ) {
            for ( $f = 1; $f <= 5; $f++ ) {
                $matrix[ "{$r}-{$f}" ] = array(
                    'r'       => $r,
                    'f'       => $f,
                    'count'   => 0,
                    'avg_clv' => 0,
                    'segment' => '',
                );
            }
        }

        foreach ( $results as $row ) {
            $key = "{$row->r}-{$row->f}";
            if ( isset( $matrix[ $key ] ) ) {
                $matrix[ $key ]['count']   += (int) $row->count;
                $matrix[ $key ]['avg_clv']  = round( (float) $row->avg_clv, 2 );
                $matrix[ $key ]['segment']  = $row->rfm_segment;
            }
        }

        return array_values( $matrix );
    }
}
