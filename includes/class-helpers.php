<?php
if ( ! defined( 'ABSPATH' ) ) exit;

class Max_Store_Helpers {

    /**
     * Get the Store ID for the current logged-in user.
     * Returns 0 if user is not a vendor.
     */
    public static function get_current_user_store_id() {
        if ( ! is_user_logged_in() ) return 0;
        
        $user_id = get_current_user_id();
        
        // Cache this lookup to avoid repeated DB calls on the same page load
        $cache_key = 'max_store_id_' . $user_id;
        $store_id = wp_cache_get( $cache_key, 'max_store' );

        if ( false === $store_id ) {
            $terms = wp_get_object_terms( $user_id, MAXSTORE_TAXONOMY, [ 'fields' => 'ids' ] );
            $store_id = ( ! empty( $terms ) && ! is_wp_error( $terms ) ) ? (int) $terms[0] : 0;
            wp_cache_set( $cache_key, $store_id, 'max_store' );
        }
        
        return $store_id;
    }

    /**
     * Get the Store Slug (used for isolation/API).
     */
    public static function get_current_user_store_slug() {
        if ( ! is_user_logged_in() ) return '';
        
        $user_id = get_current_user_id();
        $terms = wp_get_object_terms( $user_id, MAXSTORE_TAXONOMY, [ 'fields' => 'slugs' ] );
        
        return ( ! empty( $terms ) && ! is_wp_error( $terms ) ) ? $terms[0] : '';
    }

    /**
     * Security Check: Can the current user manage this specific object ID?
     * Works for Products and Orders.
     */
    public static function can_manage_object( $object_id ) {
        if ( current_user_can( 'manage_options' ) ) return true; // Admin bypass
        if ( ! current_user_can( 'manage_max_store' ) ) return false;

        $user_store_id = self::get_current_user_store_id();
        if ( ! $user_store_id ) return false;

        $object_stores = wp_get_object_terms( $object_id, MAXSTORE_TAXONOMY, [ 'fields' => 'ids' ] );
        
        if ( empty( $object_stores ) || is_wp_error( $object_stores ) ) return false;

        return in_array( $user_store_id, $object_stores );
    }

    /**
     * Check if a store has a connected Stripe account.
     */
    public static function is_stripe_connected( $store_id ) {
        $acct_id = get_term_meta( $store_id, 'stripe_user_id', true );
        return ! empty( $acct_id );
    }

    /**
     * Production Logging Wrapper.
     */
    public static function log( $message, $level = 'info' ) {
        if ( ! class_exists( 'WC_Logger' ) ) return;
        
        $logger = wc_get_logger();
        $context = [ 'source' => 'max-store' ];
        
        if ( is_array( $message ) || is_object( $message ) ) {
            $message = print_r( $message, true );
        }
        
        $logger->log( $level, $message, $context );
    }
}