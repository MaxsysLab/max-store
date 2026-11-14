<?php
if ( ! defined( 'ABSPATH' ) ) exit;

class Max_Store_Product_Data {

    public function __construct() {
        // Admin UI: Add Input Fields
        add_action( 'woocommerce_product_options_general_product_data', [ $this, 'add_store_fields' ] );
        add_action( 'woocommerce_process_product_meta', [ $this, 'save_store_fields' ] );

        // Frontend: Override Price & Stock (Read from Custom Table)
        add_filter( 'woocommerce_product_get_price', [ $this, 'override_price' ], 99, 2 );
        add_filter( 'woocommerce_product_get_regular_price', [ $this, 'override_price' ], 99, 2 );
        add_filter( 'woocommerce_product_get_sale_price', [ $this, 'override_price' ], 99, 2 );
        add_filter( 'woocommerce_product_get_stock_quantity', [ $this, 'override_stock' ], 99, 2 );
        
        // Checkout: Atomic Stock Reduction (Write to Custom Table)
        add_action( 'woocommerce_reduce_order_stock', [ $this, 'reduce_store_stock' ] );
    }

    /**
     * Admin UI: Render Fields
     * Uses a limit check to prevent browser crashes on high-scale systems.
     */
    public function add_store_fields() {
        // Limit queries for performance
        $store_count = wp_count_terms( [ 'taxonomy' => MAXSTORE_TAXONOMY ] );
        
        if ( intval($store_count) > 30 ) {
            echo '<div class="options_group show_if_simple">';
            echo '<h2>' . __( 'Max Store: Location Data', 'max-store' ) . '</h2>';
            echo '<p style="color:#c00;">' . __( 'Too many active stores. Please manage inventory via the Store Portal.', 'max-store' ) . '</p>';
            echo '</div>';
            return;
        }

        $stores = get_terms( [ 'taxonomy' => MAXSTORE_TAXONOMY, 'hide_empty' => false ] );
        if ( empty( $stores ) || is_wp_error( $stores ) ) return;

        global $post;
        $product_id = $post->ID;

        echo '<div class="options_group show_if_simple">';
        echo '<h2>' . __( 'Max Store: Location Data', 'max-store' ) . '</h2>';

        foreach ( $stores as $store ) {
            // Fetch directly from DB Table (Fast)
            $data = Max_Store_Inventory_DB::get( $store->term_id, $product_id );
            $price = $data ? $data->custom_price : '';
            $stock = $data ? $data->custom_stock : '';

            echo '<div style="background:#f9f9f9; padding:10px; margin-bottom:10px; border:1px solid #eee;">';
            echo '<strong>' . esc_html( $store->name ) . '</strong>';

            // Price Field
            woocommerce_wp_text_input( [
                'id'          => 'max_price_' . $store->term_id,
                'name'        => 'max_price[' . $store->term_id . ']',
                'value'       => $price,
                'label'       => __( 'Price', 'max-store' ),
                'data_type'   => 'price',
                'placeholder' => 'Global',
            ] );

            // Stock Field
            woocommerce_wp_text_input( [
                'id'          => 'max_stock_' . $store->term_id,
                'name'        => 'max_stock[' . $store->term_id . ']',
                'value'       => $stock,
                'label'       => __( 'Stock', 'max-store' ),
                'type'        => 'number',
                'placeholder' => 'Global',
            ] );
            
            echo '</div>';
        }
        echo '</div>';
    }

    /**
     * Admin UI: Save Fields to Custom Table
     */
    public function save_store_fields( $post_id ) {
        if ( ! isset( $_POST['action'] ) || $_POST['action'] !== 'editpost' ) return;
        if ( ! isset( $_POST['max_price'] ) && ! isset( $_POST['max_stock'] ) ) return;

        // Process Prices
        if ( isset( $_POST['max_price'] ) && is_array( $_POST['max_price'] ) ) {
            foreach ( $_POST['max_price'] as $store_id => $val ) {
                $val = wc_clean( $val );
                // Only update if value is provided, otherwise pass null to logic
                $price = ( $val === '' ) ? null : wc_format_decimal( $val );
                
                // Get existing stock to preserve it during this update
                // (or handle simplified bulk set logic)
                $current_stock = Max_Store_Inventory_DB::get_stock( $store_id, $post_id );
                
                Max_Store_Inventory_DB::set( $store_id, $post_id, $price, $current_stock );
            }
        }

        // Process Stock
        if ( isset( $_POST['max_stock'] ) && is_array( $_POST['max_stock'] ) ) {
            foreach ( $_POST['max_stock'] as $store_id => $val ) {
                $val = wc_clean( $val );
                $stock = ( $val === '' ) ? null : (int) $val;

                // Get existing price
                $current_price = Max_Store_Inventory_DB::get_price( $store_id, $post_id );

                Max_Store_Inventory_DB::set( $store_id, $post_id, $current_price, $stock );
            }
        }
    }

    /**
     * Frontend: Override Price
     */
    public function override_price( $price, $product ) {
        if ( is_admin() && ! defined( 'DOING_AJAX' ) ) return $price;
        
        $store_slug = Max_Store_Isolation::get_active_store();
        if ( ! $store_slug ) return $price;

        // Convert slug to ID for DB lookup
        $term = get_term_by( 'slug', $store_slug, MAXSTORE_TAXONOMY );
        if ( ! $term ) return $price;

        $custom_price = Max_Store_Inventory_DB::get_price( $term->term_id, $product->get_id() );
        
        return ( $custom_price !== null ) ? $custom_price : $price;
    }

    /**
     * Frontend: Override Stock
     */
    public function override_stock( $stock, $product ) {
        if ( is_admin() && ! defined( 'DOING_AJAX' ) ) return $stock;

        $store_slug = Max_Store_Isolation::get_active_store();
        if ( ! $store_slug ) return $stock;

        $term = get_term_by( 'slug', $store_slug, MAXSTORE_TAXONOMY );
        if ( ! $term ) return $stock;

        $custom_stock = Max_Store_Inventory_DB::get_stock( $term->term_id, $product->get_id() );
        
        return ( $custom_stock !== null ) ? $custom_stock : $stock;
    }

    /**
     * Checkout: Atomic Stock Reduction
     */
    public function reduce_store_stock( $order ) {
        $terms = wp_get_object_terms( $order->get_id(), MAXSTORE_TAXONOMY, [ 'fields' => 'ids' ] );
        if ( empty( $terms ) || is_wp_error( $terms ) ) return;
        
        $store_id = $terms[0];

        foreach ( $order->get_items() as $item ) {
            $product = $item->get_product();
            if ( ! $product ) continue;
            
            $qty = $item->get_quantity();
            
            // Perform Atomic Decrement on Custom Table
            Max_Store_Inventory_DB::reduce_stock( $store_id, $product->get_id(), $qty );
        }
    }
}
new Max_Store_Product_Data();