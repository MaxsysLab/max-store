<?php
if ( ! defined( 'ABSPATH' ) ) exit;

/**
 * Data Access Layer (DAL) for Custom Inventory Table.
 * Handles all reads/writes to wp_max_store_inventory.
 */
class Max_Store_Inventory_DB {

    private static $table_name;

    private static function get_table() {
        global $wpdb;
        return $wpdb->prefix . 'max_store_inventory';
    }

    /**
     * Get Price and Stock for a specific Store/Product combo.
     * Returns object or null.
     */
    public static function get( $store_id, $product_id ) {
        global $wpdb;
        $table = self::get_table();
        
        $query = $wpdb->prepare(
            "SELECT custom_price, custom_stock 
             FROM $table 
             WHERE store_id = %d AND product_id = %d LIMIT 1",
            $store_id, $product_id
        );

        return $wpdb->get_row( $query );
    }

    /**
     * Get just the price (Helper)
     */
    public static function get_price( $store_id, $product_id ) {
        $row = self::get( $store_id, $product_id );
        return ( $row && ! is_null( $row->custom_price ) ) ? (float) $row->custom_price : null;
    }

    /**
     * Get just the stock (Helper)
     */
    public static function get_stock( $store_id, $product_id ) {
        $row = self::get( $store_id, $product_id );
        return ( $row && ! is_null( $row->custom_stock ) ) ? (int) $row->custom_stock : null;
    }

    /**
     * Insert or Update Inventory Data.
     * Uses ON DUPLICATE KEY UPDATE for atomic efficiency.
     */
    public static function set( $store_id, $product_id, $price = null, $stock = null ) {
        global $wpdb;
        $table = self::get_table();

        // Convert empty strings to NULL for database storage
        $price_val = ( $price === '' || $price === null ) ? 'NULL' : $price;
        $stock_val = ( $stock === '' || $stock === null ) ? 'NULL' : $stock;

        // Note: We construct value string carefully because $wpdb->prepare doesn't handle NULL injection easily in ON DUPLICATE
        $sql = $wpdb->prepare(
            "INSERT INTO $table (store_id, product_id, custom_price, custom_stock) 
             VALUES (%d, %d, %s, %s) 
             ON DUPLICATE KEY UPDATE 
             custom_price = VALUES(custom_price), 
             custom_stock = VALUES(custom_stock)",
            $store_id,
            $product_id,
            $price_val === 'NULL' ? null : $price_val,
            $stock_val === 'NULL' ? null : $stock_val
        );

        return $wpdb->query( $sql );
    }

    /**
     * Atomic Stock Decrement.
     * Critical for preventing race conditions during checkout.
     */
    public static function reduce_stock( $store_id, $product_id, $qty ) {
        global $wpdb;
        $table = self::get_table();

        // 1. Reduce stock
        $wpdb->query( $wpdb->prepare(
            "UPDATE $table 
             SET custom_stock = custom_stock - %d 
             WHERE store_id = %d AND product_id = %d AND custom_stock IS NOT NULL",
            $qty, $store_id, $product_id
        ) );

        // 2. Safety: Ensure we don't go below zero
        $wpdb->query( $wpdb->prepare(
            "UPDATE $table 
             SET custom_stock = 0 
             WHERE store_id = %d AND product_id = %d AND custom_stock < 0",
            $store_id, $product_id
        ) );
        
        // Clear WP Cache for this product just in case
        clean_post_cache( $product_id );
    }

    /**
     * Fetch all inventory for a store (For Portal Dashboard/Lists).
     * Efficiently JOINs with WP Posts to get product names.
     */
    public static function get_store_inventory( $store_id, $page = 1, $per_page = 20 ) {
        global $wpdb;
        $table = self::get_table();
        $offset = ( $page - 1 ) * $per_page;

        // This query fetches products that exist in the custom table OR standard WC products
        // For the MVP, we assume we want to list all PUBLISHED products and show their custom status
        
        $sql = $wpdb->prepare(
            "SELECT p.ID, p.post_title, inv.custom_price, inv.custom_stock
             FROM {$wpdb->posts} p
             LEFT JOIN $table inv ON (p.ID = inv.product_id AND inv.store_id = %d)
             WHERE p.post_type = 'product' 
             AND p.post_status = 'publish'
             ORDER BY p.ID DESC
             LIMIT %d, %d",
            $store_id, $offset, $per_page
        );

        return $wpdb->get_results( $sql );
    }
    
    public static function count_products( $store_id ) {
        global $wpdb;
        // Basic count of products available to this store
        // In this architecture, all products are technically available, 
        // but we can filter by those that have "Set" price/stock if needed.
        // For now, return total catalog size.
        return (int) $wpdb->get_var( "SELECT COUNT(ID) FROM {$wpdb->posts} WHERE post_type = 'product' AND post_status = 'publish'" );
    }
}