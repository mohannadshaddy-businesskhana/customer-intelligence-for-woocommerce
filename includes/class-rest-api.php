<?php
defined( 'ABSPATH' ) || exit;

class CINTEL_REST_API {

    const NAMESPACE = 'wci/v1';

    public static function init() {
        add_action( 'rest_api_init', array( __CLASS__, 'register_routes' ) );
        add_action( 'admin_init', array( 'CINTEL_Export_Handler', 'handle_download' ) );
    }

    public static function register_routes() {
        // Dashboard KPIs.
        register_rest_route( self::NAMESPACE, '/dashboard', array(
            'methods'             => 'GET',
            'callback'            => array( __CLASS__, 'get_dashboard' ),
            'permission_callback' => array( __CLASS__, 'check_permission' ),
        ) );

        // RFM matrix data.
        register_rest_route( self::NAMESPACE, '/rfm-matrix', array(
            'methods'             => 'GET',
            'callback'            => array( __CLASS__, 'get_rfm_matrix' ),
            'permission_callback' => array( __CLASS__, 'check_permission' ),
        ) );

        // Segments list.
        register_rest_route( self::NAMESPACE, '/segments', array(
            'methods'             => 'GET',
            'callback'            => array( __CLASS__, 'get_segments' ),
            'permission_callback' => array( __CLASS__, 'check_permission' ),
        ) );

        // Customers by segment.
        register_rest_route( self::NAMESPACE, '/segments/(?P<segment>[a-zA-Z0-9 %_-]+)/customers', array(
            'methods'             => 'GET',
            'callback'            => array( __CLASS__, 'get_segment_customers' ),
            'permission_callback' => array( __CLASS__, 'check_permission' ),
        ) );

        // Single customer detail.
        register_rest_route( self::NAMESPACE, '/customers/(?P<id>\d+)', array(
            'methods'             => 'GET',
            'callback'            => array( __CLASS__, 'get_customer' ),
            'permission_callback' => array( __CLASS__, 'check_permission' ),
        ) );

        // Customers search/list.
        register_rest_route( self::NAMESPACE, '/customers', array(
            'methods'             => 'GET',
            'callback'            => array( __CLASS__, 'get_customers' ),
            'permission_callback' => array( __CLASS__, 'check_permission' ),
        ) );

        // Cohort data.
        register_rest_route( self::NAMESPACE, '/cohorts', array(
            'methods'             => 'GET',
            'callback'            => array( __CLASS__, 'get_cohorts' ),
            'permission_callback' => array( __CLASS__, 'check_permission' ),
        ) );

        // Churn risk.
        register_rest_route( self::NAMESPACE, '/churn', array(
            'methods'             => 'GET',
            'callback'            => array( __CLASS__, 'get_churn' ),
            'permission_callback' => array( __CLASS__, 'check_permission' ),
        ) );

        // Export.
        register_rest_route( self::NAMESPACE, '/export', array(
            'methods'             => 'GET',
            'callback'            => array( __CLASS__, 'get_export' ),
            'permission_callback' => array( __CLASS__, 'check_permission' ),
        ) );

        // Processing status.
        register_rest_route( self::NAMESPACE, '/status', array(
            'methods'             => 'GET',
            'callback'            => array( __CLASS__, 'get_status' ),
            'permission_callback' => array( __CLASS__, 'check_permission' ),
        ) );

        // Trigger recalculation.
        register_rest_route( self::NAMESPACE, '/recalculate', array(
            'methods'             => 'POST',
            'callback'            => array( __CLASS__, 'trigger_recalculate' ),
            'permission_callback' => array( __CLASS__, 'check_permission' ),
        ) );

        // Settings.
        register_rest_route( self::NAMESPACE, '/settings', array(
            array(
                'methods'             => 'GET',
                'callback'            => array( __CLASS__, 'get_settings' ),
                'permission_callback' => array( __CLASS__, 'check_permission' ),
            ),
            array(
                'methods'             => 'POST',
                'callback'            => array( __CLASS__, 'save_settings' ),
                'permission_callback' => array( __CLASS__, 'check_permission' ),
            ),
        ) );
    }

    public static function check_permission() {
        return current_user_can( 'manage_woocommerce' );
    }

    // ──────────────────────────────────────────
    // Dashboard
    // ──────────────────────────────────────────
    public static function get_dashboard() {
        global $wpdb;
        $table = $wpdb->prefix . 'cintel_customer_clv';

        $kpis = $wpdb->get_row(
            "SELECT COUNT(*) as total_customers,
                    AVG(predicted_clv) as avg_clv,
                    SUM(predicted_clv) as total_clv,
                    AVG(avg_order_value) as avg_aov,
                    AVG(total_orders) as avg_orders
             FROM {$table} WHERE total_orders > 0"
        );

        $churn_summary = CINTEL_Churn_Predictor::get_summary();
        $retention_rate = CINTEL_Cohort_Analyzer::get_retention_rate();

        $top_customers = $wpdb->get_results(
            "SELECT customer_id, email, predicted_clv, total_spent, total_orders, rfm_segment, churn_risk
             FROM {$table}
             ORDER BY predicted_clv DESC LIMIT 10"
        );

        $at_risk = $wpdb->get_results(
            "SELECT customer_id, email, predicted_clv, total_spent, days_since_last_order, churn_risk
             FROM {$table}
             WHERE churn_risk IN ('high', 'churned')
             ORDER BY predicted_clv DESC LIMIT 10"
        );

        // Revenue concentration: top 20% customers' share.
        $total_count = (int) ( $kpis->total_customers ?? 0 );
        $top20_count = max( 1, (int) ceil( $total_count * 0.2 ) );
        $top20_revenue = (float) $wpdb->get_var( $wpdb->prepare(
            "SELECT SUM(total_spent) FROM (
                SELECT total_spent FROM {$table} ORDER BY total_spent DESC LIMIT %d
             ) t",
            $top20_count
        ) );
        $total_revenue = (float) $wpdb->get_var( "SELECT SUM(total_spent) FROM {$table}" );
        $concentration = $total_revenue > 0 ? round( ( $top20_revenue / $total_revenue ) * 100, 1 ) : 0;

        $status = CINTEL_Data_Processor::get_status();

        return rest_ensure_response( array(
            'kpis' => array(
                'total_customers'      => (int) ( $kpis->total_customers ?? 0 ),
                'avg_clv'              => round( (float) ( $kpis->avg_clv ?? 0 ), 2 ),
                'total_clv'            => round( (float) ( $kpis->total_clv ?? 0 ), 2 ),
                'avg_aov'              => round( (float) ( $kpis->avg_aov ?? 0 ), 2 ),
                'avg_orders'           => round( (float) ( $kpis->avg_orders ?? 0 ), 1 ),
                'retention_rate'       => $retention_rate,
                'revenue_concentration' => $concentration,
            ),
            'churn_summary'   => $churn_summary,
            'top_customers'   => $top_customers,
            'at_risk'         => $at_risk,
            'status'          => $status,
        ) );
    }

    // ──────────────────────────────────────────
    // RFM Matrix
    // ──────────────────────────────────────────
    public static function get_rfm_matrix() {
        $matrix   = CINTEL_RFM_Scorer::get_rfm_matrix();
        $segments = CINTEL_Segment_Manager::get_segment_definitions();

        return rest_ensure_response( array(
            'matrix'   => $matrix,
            'segments' => $segments,
        ) );
    }

    // ──────────────────────────────────────────
    // Segments
    // ──────────────────────────────────────────
    public static function get_segments() {
        return rest_ensure_response( CINTEL_Segment_Manager::get_all_segments_with_data() );
    }

    public static function get_segment_customers( $request ) {
        $segment = urldecode( $request['segment'] );
        $limit   = (int) ( $request['per_page'] ?? 50 );
        $offset  = (int) ( $request['offset'] ?? 0 );
        $orderby = sanitize_text_field( $request['orderby'] ?? 'predicted_clv' );
        $order   = sanitize_text_field( $request['order'] ?? 'DESC' );

        $customers = CINTEL_Segment_Manager::get_customers_by_segment( $segment, $limit, $offset, $orderby, $order );
        $total     = CINTEL_Segment_Manager::count_by_segment( $segment );

        return rest_ensure_response( array(
            'customers' => $customers,
            'total'     => $total,
        ) );
    }

    // ──────────────────────────────────────────
    // Customers
    // ──────────────────────────────────────────
    public static function get_customer( $request ) {
        global $wpdb;
        $table = $wpdb->prefix . 'cintel_customer_clv';
        $id = (int) $request['id'];

        $customer = $wpdb->get_row( $wpdb->prepare(
            "SELECT * FROM {$table} WHERE customer_id = %d",
            $id
        ) );

        if ( ! $customer ) {
            return new WP_Error( 'not_found', 'Customer not found', array( 'status' => 404 ) );
        }

        // Get order history.
        $hpos = class_exists( '\Automattic\WooCommerce\Utilities\OrderUtil' )
            && \Automattic\WooCommerce\Utilities\OrderUtil::custom_orders_table_usage_is_enabled();

        if ( $hpos ) {
            $orders = $wpdb->get_results( $wpdb->prepare(
                "SELECT id, date_created_gmt as date, total_amount as total, status
                 FROM {$wpdb->prefix}wc_orders
                 WHERE customer_id = %d AND status IN ('wc-completed','wc-processing')
                 ORDER BY date_created_gmt DESC LIMIT 50",
                $id
            ) );
        } else {
            $orders = $wpdb->get_results( $wpdb->prepare(
                "SELECT p.ID as id, p.post_date_gmt as date,
                        pm.meta_value as total, p.post_status as status
                 FROM {$wpdb->posts} p
                 INNER JOIN {$wpdb->postmeta} pm ON p.ID = pm.post_id AND pm.meta_key = '_order_total'
                 INNER JOIN {$wpdb->postmeta} cm ON p.ID = cm.post_id AND cm.meta_key = '_customer_user' AND cm.meta_value = %d
                 WHERE p.post_type = 'shop_order' AND p.post_status IN ('wc-completed','wc-processing')
                 ORDER BY p.post_date_gmt DESC LIMIT 50",
                $id
            ) );
        }

        // Get WC customer data.
        $wc_customer = null;
        try {
            $c = new WC_Customer( $id );
            $wc_customer = array(
                'name'       => $c->get_first_name() . ' ' . $c->get_last_name(),
                'email'      => $c->get_email(),
                'country'    => $c->get_billing_country(),
                'city'       => $c->get_billing_city(),
                'registered' => $c->get_date_created() ? $c->get_date_created()->format( 'Y-m-d' ) : '',
            );
        } catch ( \Exception $e ) {
            // Customer may not exist.
        }

        return rest_ensure_response( array(
            'clv_data'    => $customer,
            'orders'      => $orders,
            'wc_customer' => $wc_customer,
        ) );
    }

    public static function get_customers( $request ) {
        global $wpdb;
        $table = $wpdb->prefix . 'cintel_customer_clv';

        $search  = sanitize_text_field( $request['search'] ?? '' );
        $limit   = min( 100, max( 1, (int) ( $request['per_page'] ?? 25 ) ) );
        $page    = max( 1, (int) ( $request['page'] ?? 1 ) );
        $offset  = ( $page - 1 ) * $limit;
        $orderby = sanitize_text_field( $request['orderby'] ?? 'predicted_clv' );
        $order   = strtoupper( $request['order'] ?? 'DESC' ) === 'ASC' ? 'ASC' : 'DESC';

        $allowed = array( 'predicted_clv', 'total_spent', 'total_orders', 'days_since_last_order', 'last_order_date', 'email' );
        $orderby = in_array( $orderby, $allowed, true ) ? $orderby : 'predicted_clv';

        // Built as a fixed fragment carrying only placeholders, so the SQL can stay inline
        // inside prepare() below — Plugin Check rejects pre-assembled query variables.
        $search_sql  = '';
        $search_args = array();

        if ( $search ) {
            $search_sql  = ' AND email LIKE %s';
            $search_args = array( '%' . $wpdb->esc_like( $search ) . '%' );
        }

        if ( $search_args ) {
            // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared -- $search_sql's only variable part is the %s placeholder filled by $search_args; table name derives from $wpdb->prefix.
            $total = (int) $wpdb->get_var( $wpdb->prepare( "SELECT COUNT(*) FROM {$table} WHERE total_orders > 0{$search_sql}", ...$search_args ) );
        } else {
            $total = (int) $wpdb->get_var( "SELECT COUNT(*) FROM {$table} WHERE total_orders > 0" );
        }

        $data_args = array_merge( $search_args, array( $limit, $offset ) );
        // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared -- $orderby is whitelisted against $allowed above, $order is a literal ASC/DESC, $search_sql carries only a %s placeholder.
        $customers = $wpdb->get_results( $wpdb->prepare( "SELECT * FROM {$table} WHERE total_orders > 0{$search_sql} ORDER BY {$orderby} {$order} LIMIT %d OFFSET %d", ...$data_args ) );

        return rest_ensure_response( array(
            'customers'   => $customers,
            'total'       => $total,
            'total_pages' => (int) ceil( $total / $limit ),
            'page'        => $page,
        ) );
    }

    // ──────────────────────────────────────────
    // Cohorts
    // ──────────────────────────────────────────
    public static function get_cohorts() {
        $data = CINTEL_Cohort_Analyzer::get_cohort_data( 12 );
        $retention = CINTEL_Cohort_Analyzer::get_retention_rate();

        return rest_ensure_response( array(
            'cohorts'        => $data,
            'retention_rate' => $retention,
        ) );
    }

    // ──────────────────────────────────────────
    // Churn
    // ──────────────────────────────────────────
    public static function get_churn( $request ) {
        $limit  = min( 100, max( 1, (int) ( $request['per_page'] ?? 50 ) ) );
        $offset = (int) ( $request['offset'] ?? 0 );
        $risk   = sanitize_text_field( $request['risk'] ?? '' );

        $risk_levels = $risk ? array( $risk ) : array( 'high', 'churned', 'medium' );

        $customers = CINTEL_Churn_Predictor::get_at_risk_customers( $risk_levels, $limit, $offset );
        $summary   = CINTEL_Churn_Predictor::get_summary();

        return rest_ensure_response( array(
            'customers' => $customers,
            'summary'   => $summary,
        ) );
    }

    // ──────────────────────────────────────────
    // Export
    // ──────────────────────────────────────────
    public static function get_export( $request ) {
        $segment = sanitize_text_field( $request['segment'] ?? '' );
        $churn   = sanitize_text_field( $request['churn_risk'] ?? '' );
        $format  = sanitize_text_field( $request['format'] ?? 'csv' );

        $nonce = wp_create_nonce( 'cintel_export' );

        $url = add_query_arg( array(
            'cintel_export' => 1,
            'segment'    => $segment,
            'churn_risk' => $churn,
            '_wpnonce'   => $nonce,
        ), admin_url( 'admin.php' ) );

        return rest_ensure_response( array( 'download_url' => $url ) );
    }

    // ──────────────────────────────────────────
    // Status & Recalculate
    // ──────────────────────────────────────────
    public static function get_status() {
        return rest_ensure_response( CINTEL_Data_Processor::get_status() );
    }

    public static function trigger_recalculate() {
        CINTEL_Data_Processor::force_recalculate();
        return rest_ensure_response( array( 'message' => 'Recalculation started.' ) );
    }

    // ──────────────────────────────────────────
    // Settings
    // ──────────────────────────────────────────
    public static function get_settings() {
        return rest_ensure_response( array(
            'batch_size'             => (int) get_option( 'cintel_batch_size', 100 ),
            'recalc_frequency'       => get_option( 'cintel_recalc_frequency', 'daily' ),
            'churn_multiplier_high'  => (float) get_option( 'cintel_churn_multiplier_high', 2 ),
            'churn_multiplier_churned' => (float) get_option( 'cintel_churn_multiplier_churned', 3 ),
            'min_orders_for_prediction' => (int) get_option( 'cintel_min_orders_for_prediction', 2 ),
            'digest_enabled'         => get_option( 'cintel_digest_enabled', 'yes' ),
            'digest_email'           => get_option( 'cintel_digest_email', get_option( 'admin_email' ) ),
        ) );
    }

    public static function save_settings( $request ) {
        $fields = array(
            'batch_size'                => 'int',
            'recalc_frequency'          => 'text',
            'churn_multiplier_high'     => 'float',
            'churn_multiplier_churned'  => 'float',
            'min_orders_for_prediction' => 'int',
            'digest_enabled'            => 'text',
            'digest_email'              => 'email',
        );

        foreach ( $fields as $key => $type ) {
            $param = $request->get_param( $key );
            if ( null === $param ) {
                continue;
            }
            switch ( $type ) {
                case 'int':
                    $value = absint( $param );
                    break;
                case 'float':
                    $value = (float) $param;
                    break;
                case 'email':
                    $value = sanitize_email( $param );
                    break;
                case 'text':
                default:
                    $value = sanitize_text_field( $param );
                    break;
            }
            update_option( "cintel_{$key}", $value );
        }

        return rest_ensure_response( array( 'message' => __( 'Settings saved.', 'customer-intelligence-for-woocommerce' ) ) );
    }
}
