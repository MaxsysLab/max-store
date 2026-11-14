<?php
if ( ! defined( 'ABSPATH' ) ) exit;

class Max_Store_Activator {

    public static function activate() {
        global $wpdb;

        $table_name = $wpdb->prefix . 'max_store_inventory';
        $charset_collate = $wpdb->get_charset_collate();

        // Optimized Schema for High Volume
        // store_id + product_id is a UNIQUE pair to prevent duplicates
        $sql = "CREATE TABLE $table_name (
            id bigint(20) NOT NULL AUTO_INCREMENT,
            store_id bigint(20) NOT NULL,
            product_id bigint(20) NOT NULL,
            custom_price decimal(19,4) NULL,
            custom_stock int(11) NULL,
            is_active tinyint(1) DEFAULT 1,
            updated_at datetime DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
            PRIMARY KEY  (id),
            UNIQUE KEY store_product (store_id, product_id),
            KEY store_lookup (store_id),
            KEY product_lookup (product_id)
        ) $charset_collate;";

        require_once( ABSPATH . 'wp-admin/includes/upgrade.php' );
        dbDelta( $sql );

        add_option( 'maxstore_db_version', MAXSTORE_DB_VERSION );
    }
}