<?php
if ( ! defined( 'ABSPATH' ) ) exit;

class Max_Store_Isolation {

    private static $current_store_slug = null;

    public function __construct() {
        // Run detection early
        add_action( 'init', [ $this, 'detect_store_context' ], 20 );

        // Admin Firewall
        add_action( 'pre_get_posts', [ $this, 'restrict_admin_query' ] );

        // API Firewall
        foreach ( [ 'product', 'shop_order', 'shop_coupon' ] as $type ) {
            add_filter( "woocommerce_rest_{$type}_object_query", [ $this, 'restrict_api_query' ], 10, 2 );
        }

        // New Order Association (API)
        add_action( 'woocommerce_rest_insert_shop_order_object', [ $this, 'tag_order_with_store' ], 10, 2 );
    }

    public function detect_store_context() {
        // 1. Authenticated Vendor (Highest Priority)
        // If a vendor is logged in, they CANNOT see data from other stores,
        // even if they pass a specific header.
        $user_id = get_current_user_id();
        
        if ( $user_id ) {
            $user = get_userdata( $user_id );
            if ( $user && array_intersect( [ 'max_store_owner', 'max_store_manager' ], (array) $user->roles ) ) {
                $slug = Max_Store_Helpers::get_current_user_store_slug();
                // Critical Fix: Only set context if slug is valid
                if ( ! empty( $slug ) ) {
                    self::$current_store_slug = $slug;
                    return;
                }
            }
        }

        // 2. Public / Guest API Request (Headless Support)
        // Only allow header switching if NO restricted user is logged in
        if ( ! $user_id || current_user_can( 'manage_options' ) ) {
            $header = $_SERVER['HTTP_X_MAX_STORE'] ?? $_GET['store_context'] ?? null;
            if ( $header ) {
                // Validate slug exists
                $term = get_term_by( 'slug', sanitize_text_field( $header ), MAXSTORE_TAXONOMY );
                if ( $term ) {
                    self::$current_store_slug = $term->slug;
                }
            }
        }
    }

    public static function get_active_store() {
        return self::$current_store_slug;
    }

    /**
     * Lock down WP Admin Queries
     */
    public function restrict_admin_query( $query ) {
        if ( ! is_admin() || ! $query->is_main_query() ) return;
        if ( current_user_can( 'manage_options' ) ) return; 

        $user_store_slug = Max_Store_Helpers::get_current_user_store_slug();
        if ( ! $user_store_slug ) return;

        $screen = get_current_screen();
        if ( $screen && in_array( $screen->post_type, [ 'product', 'shop_order', 'shop_coupon' ] ) ) {
            $tax_query = $query->get( 'tax_query' ) ?: [];
            $tax_query[] = [
                'taxonomy' => MAXSTORE_TAXONOMY,
                'field'    => 'slug',
                'terms'    => $user_store_slug,
                'operator' => 'IN'
            ];
            $query->set( 'tax_query', $tax_query );
        }
    }

    /**
     * Lock down REST API Queries
     */
    public function restrict_api_query( $args, $request ) {
        // If Admin and no context, show all
        if ( current_user_can( 'manage_options' ) && ! self::$current_store_slug ) {
            return $args;
        }

        $store_slug = self::$current_store_slug;

        if ( $store_slug ) {
            $args['tax_query'] = isset( $args['tax_query'] ) ? $args['tax_query'] : [];
            $args['tax_query'][] = [
                'taxonomy' => MAXSTORE_TAXONOMY,
                'field'    => 'slug',
                'terms'    => $store_slug,
            ];
        } else {
            // Security Fallback:
            // If user is a Vendor but Isolation failed to find a slug, 
            // return 0 results to prevent data leak.
            if ( ! current_user_can( 'manage_options' ) ) {
                $args['post__in'] = [0]; 
            }
        }

        return $args;
    }

    public function tag_order_with_store( $order, $request ) {
        $store_slug = self::$current_store_slug;
        if ( $store_slug ) {
            $existing = wp_get_object_terms( $order->get_id(), MAXSTORE_TAXONOMY );
            if ( empty( $existing ) ) {
                wp_set_object_terms( $order->get_id(), $store_slug, MAXSTORE_TAXONOMY );
            }
        }
    }
}
new Max_Store_Isolation();