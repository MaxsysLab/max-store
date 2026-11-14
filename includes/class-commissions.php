<?php
if ( ! defined( 'ABSPATH' ) ) exit;

class Max_Store_Commissions {

    public function __construct() {
        // Calculate on Processing/Completed
        add_action( 'woocommerce_order_status_processing', [ $this, 'calculate_commission' ], 10, 1 );
        add_action( 'woocommerce_order_status_completed', [ $this, 'calculate_commission' ], 10, 1 );
        
        // Handle Refunds
        add_action( 'woocommerce_order_refunded', [ $this, 'handle_refund' ], 10, 2 );
    }

    /**
     * Calculate Split
     */
    public function calculate_commission( $order_id ) {
        $order = wc_get_order( $order_id );
        if ( ! $order ) return;

        // Idempotency: Don't run twice
        if ( $order->get_meta( '_max_commission_calculated' ) === 'yes' ) return;

        // Get Rate from Settings (Stage 2)
        $rate_setting = get_option( 'maxstore_default_commission_rate', 10 );
        $platform_rate = floatval( $rate_setting );

        $calculated = false;

        foreach ( $order->get_items() as $item_id => $item ) {
            $product = $item->get_product();
            if ( ! $product ) continue;

            $store_ids = wp_get_object_terms( $product->get_id(), MAXSTORE_TAXONOMY, [ 'fields' => 'ids' ] );
            if ( empty( $store_ids ) ) continue;
            
            $store_id = $store_ids[0];
            
            $line_total = (float) $item->get_total();
            
            // Calc
            $admin_fee = round( $line_total * ( $platform_rate / 100 ), 2 );
            $vendor_earning = $line_total - $admin_fee;

            // Save Ledger to Item Meta
            wc_update_order_item_meta( $item_id, '_max_store_id', $store_id );
            wc_update_order_item_meta( $item_id, '_max_vendor_earning', $vendor_earning );
            wc_update_order_item_meta( $item_id, '_max_admin_commission', $admin_fee );
            wc_update_order_item_meta( $item_id, '_max_rate_snapshot', $platform_rate ); // Audit Trail
            
            $calculated = true;
        }

        if ( $calculated ) {
            $order->update_meta_data( '_max_commission_calculated', 'yes' );
            $order->save();
        }
    }

    /**
     * Handle Refunds (Ledger Reversal)
     */
    public function handle_refund( $order_id, $refund_id ) {
        $order = wc_get_order( $order_id );
        $refund = wc_get_order( $refund_id );
        if ( ! $order || ! $refund ) return;

        foreach ( $refund->get_items() as $refund_item ) {
            $original_item_id = $refund_item->get_meta( '_refunded_item_id' );
            if ( ! $original_item_id ) continue;

            $original_item = $order->get_item( $original_item_id );
            if ( ! $original_item ) continue;

            // Retrieve Historical Rate (Audit Trail)
            $hist_rate = $original_item->get_meta( '_max_rate_snapshot' );
            $rate = ( $hist_rate !== '' ) ? (float)$hist_rate : (float)get_option( 'maxstore_default_commission_rate', 10 );

            $store_id = $original_item->get_meta( '_max_store_id' );
            
            $refund_amount = abs( (float) $refund_item->get_total() );
            $admin_reversal = round( $refund_amount * ( $rate / 100 ), 2 );
            $vendor_reversal = $refund_amount - $admin_reversal;

            // Record Negatives
            wc_update_order_item_meta( $refund_item->get_id(), '_max_store_id', $store_id );
            wc_update_order_item_meta( $refund_item->get_id(), '_max_vendor_earning', -1 * $vendor_reversal );
            wc_update_order_item_meta( $refund_item->get_id(), '_max_admin_commission', -1 * $admin_reversal );
        }
    }
}
new Max_Store_Commissions();