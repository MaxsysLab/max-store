<?php
if ( ! defined( 'ABSPATH' ) ) exit;

class Max_Store_Portal_Ajax {

    // Configuration
    const MAX_UPLOAD_SIZE = 2 * 1024 * 1024; // 2MB
    const MAX_IMAGE_WIDTH = 1500;            // Max width
    const MAX_IMAGE_HEIGHT = 1500;           // Max height
    const JPEG_QUALITY = 85;                 // Compression

    public function __construct() {
        // Reads
        add_action( 'wp_ajax_max_store_get_dashboard', [ $this, 'get_dashboard_stats' ] );
        add_action( 'wp_ajax_max_store_get_orders', [ $this, 'get_orders' ] );
        add_action( 'wp_ajax_max_store_get_products', [ $this, 'get_products' ] );
        add_action( 'wp_ajax_max_store_get_earnings', [ $this, 'get_earnings' ] );
        add_action( 'wp_ajax_max_store_get_team', [ $this, 'get_team' ] );
        add_action( 'wp_ajax_max_store_get_customers', [ $this, 'get_customers' ] );
        add_action( 'wp_ajax_max_store_get_settings', [ $this, 'get_settings' ] );

        // Writes
        add_action( 'wp_ajax_max_store_save_product', [ $this, 'save_product_data' ] );
        add_action( 'wp_ajax_max_store_update_order', [ $this, 'update_order_status' ] );
        add_action( 'wp_ajax_max_store_create_product', [ $this, 'create_product' ] );
        add_action( 'wp_ajax_max_store_delete_product', [ $this, 'delete_product' ] );
        add_action( 'wp_ajax_max_store_create_team', [ $this, 'create_team_member' ] );
        add_action( 'wp_ajax_max_store_delete_team', [ $this, 'delete_team_member' ] );
        add_action( 'wp_ajax_max_store_request_closure', [ $this, 'request_store_closure' ] );
        add_action( 'wp_ajax_max_store_save_settings', [ $this, 'save_settings' ] );
    }

    private function send_json( $success, $data ) {
        if ( ob_get_length() ) ob_clean();
        if ( $success ) wp_send_json_success( $data ); else wp_send_json_error( $data );
    }

    private function verify_request( $cap = 'manage_max_store' ) {
        check_ajax_referer( 'max_store_portal_nonce', 'nonce' );
        if ( ! is_user_logged_in() ) $this->send_json( false, 'Session Expired' );
        if ( ! current_user_can( $cap ) ) $this->send_json( false, 'Unauthorized' );
        $store_id = Max_Store_Helpers::get_current_user_store_id();
        if ( ! $store_id ) $this->send_json( false, 'No store assigned' );
        return $store_id;
    }

    /**
     * Secure Image Uploader & Optimizer
     */
    private function handle_image_upload( $file_key, $post_id ) {
        if ( empty( $_FILES[ $file_key ]['name'] ) ) return null;

        $file = $_FILES[ $file_key ];

        // 1. Validation
        if ( $file['size'] > self::MAX_UPLOAD_SIZE ) {
            $this->send_json( false, 'Image too large. Max size is 2MB.' );
        }
        $wp_filetype = wp_check_filetype_and_ext( $file['tmp_name'], $file['name'] );
        if ( ! wp_match_mime_types( 'image', $wp_filetype['type'] ) ) {
            $this->send_json( false, 'Invalid image format.' );
        }

        // 2. Optimization
        $image_editor = wp_get_image_editor( $file['tmp_name'] );
        if ( ! is_wp_error( $image_editor ) ) {
            $size = $image_editor->get_size();
            if ( $size['width'] > self::MAX_IMAGE_WIDTH || $size['height'] > self::MAX_IMAGE_HEIGHT ) {
                $image_editor->resize( self::MAX_IMAGE_WIDTH, self::MAX_IMAGE_HEIGHT, false );
            }
            $image_editor->set_quality( self::JPEG_QUALITY );
            $image_editor->save( $file['tmp_name'] );
        }

        // 3. Store
        require_once( ABSPATH . 'wp-admin/includes/image.php' );
        require_once( ABSPATH . 'wp-admin/includes/file.php' );
        require_once( ABSPATH . 'wp-admin/includes/media.php' );

        $attach_id = media_handle_upload( $file_key, $post_id );

        if ( is_wp_error( $attach_id ) ) {
            $this->send_json( false, 'Upload failed: ' . $attach_id->get_error_message() );
        }

        return $attach_id;
    }

    public function get_products() {
        $store_id = $this->verify_request(); 
        $page = isset($_POST['page']) ? absint($_POST['page']) : 1;
        $raw_products = Max_Store_Inventory_DB::get_store_inventory( $store_id, $page );
        $total_products = Max_Store_Inventory_DB::count_products( $store_id );
        
        $data = [];
        $default_img = 'https://via.placeholder.com/150?text=No+Image';

        foreach ( $raw_products as $p ) {
            $product = wc_get_product( $p->ID ); 
            if ( ! $product ) continue;
            
            $d_price = ($p->custom_price !== null) ? wc_price($p->custom_price) : 'Global ('. $product->get_price_html() .')';
            $d_stock = ($p->custom_stock !== null) ? $p->custom_stock : 'Global';
            
            $desc = $product->get_description();
            if ( empty($desc) ) $desc = $product->get_short_description();

            $img_id = $product->get_image_id();
            $img_url = $default_img;
            
            if ( $img_id ) {
                $src = wp_get_attachment_image_url( $img_id, 'thumbnail' );
                if ( $src ) $img_url = $src;
            } elseif ( function_exists('wc_placeholder_img_src') ) {
                $wc_place = wc_placeholder_img_src();
                if ( $wc_place ) $img_url = $wc_place;
            }

            $data[] = [ 
                'id' => $p->ID, 
                'name' => $p->post_title, 
                'desc' => $desc, 
                'image' => $img_url, 
                'display_price' => $d_price, 
                'display_stock' => $d_stock, 
                'raw_price' => $p->custom_price, 
                'raw_stock' => $p->custom_stock 
            ];
        }
        $this->send_json(true, ['rows' => $data, 'total_pages' => ceil($total_products/20), 'current_page' => $page]);
    }

    public function save_product_data() {
        $store_id = $this->verify_request(); 
        $pid = absint($_POST['product_id']);
        
        if ( ! Max_Store_Helpers::can_manage_object($pid) ) $this->send_json(false, 'Access Denied');

        wp_set_object_terms( $pid, [ $store_id ], MAXSTORE_TAXONOMY, true );

        $post_data = [ 'ID' => $pid ];
        if ( isset($_POST['name']) ) $post_data['post_title'] = sanitize_text_field($_POST['name']);
        if ( isset($_POST['desc']) ) {
            $post_data['post_content'] = wp_kses_post($_POST['desc']);
            $post_data['post_excerpt'] = wp_kses_post($_POST['desc']);
        }
        wp_update_post( $post_data );

        // --- IMAGE HANDLING WITH CLEANUP ---
        if ( ! empty($_FILES['image']['name']) ) {
            // 1. Remember old image ID
            $old_image_id = get_post_thumbnail_id( $pid );

            // 2. Upload new image
            $new_image_id = $this->handle_image_upload( 'image', $pid );
            
            if ( $new_image_id ) {
                set_post_thumbnail( $pid, $new_image_id );

                // 3. Delete old image from server to save space
                if ( $old_image_id && $old_image_id !== $new_image_id ) {
                    wp_delete_attachment( $old_image_id, true );
                }
            }
        }

        $price = ($_POST['price']==='') ? null : wc_format_decimal($_POST['price']);
        $stock = ($_POST['stock']==='') ? null : (int)$_POST['stock'];
        
        if($price !== null) { update_post_meta($pid, '_regular_price', $price); update_post_meta($pid, '_price', $price); }
        if($stock !== null) { update_post_meta($pid, '_stock', $stock); update_post_meta($pid, '_manage_stock', 'yes'); }

        Max_Store_Inventory_DB::set($store_id, $pid, $price, $stock);
        wc_delete_product_transients($pid); 
        
        $this->send_json(true, 'Updated');
    }

    public function delete_product() {
        $store_id = $this->verify_request();
        $pid = absint($_POST['product_id']);

        if ( ! Max_Store_Helpers::can_manage_object($pid) ) $this->send_json(false, 'Access Denied');

        // Clean up image before deleting product
        $img_id = get_post_thumbnail_id( $pid );
        if ( $img_id ) {
            wp_delete_attachment( $img_id, true );
        }

        $result = wp_trash_post( $pid );

        if ( false === $result ) {
            $this->send_json(false, 'Delete failed');
        }

        $this->send_json(true, 'Product deleted');
    }

    // --- Standard Getters ---
    public function get_dashboard_stats() {
        $store_id = $this->verify_request(); global $wpdb;
        $revenue = $wpdb->get_var( $wpdb->prepare("SELECT SUM(meta_value) FROM {$wpdb->prefix}woocommerce_order_itemmeta WHERE meta_key = '_max_vendor_earning' AND order_item_id IN (SELECT order_item_id FROM {$wpdb->prefix}woocommerce_order_itemmeta WHERE meta_key = '_max_store_id' AND meta_value = %d)", $store_id) );
        $orders = $wpdb->get_var( $wpdb->prepare("SELECT COUNT(p.ID) FROM {$wpdb->posts} p INNER JOIN {$wpdb->term_relationships} tr ON (p.ID = tr.object_id) WHERE p.post_type = 'shop_order' AND p.post_status IN ('wc-processing') AND tr.term_taxonomy_id = %d", $store_id) );
        $low_stock = $wpdb->get_var( $wpdb->prepare("SELECT COUNT(id) FROM {$wpdb->prefix}max_store_inventory WHERE store_id = %d AND custom_stock IS NOT NULL AND custom_stock < 5", $store_id) );
        $this->send_json(true, ['revenue' => wc_price($revenue?:0), 'orders' => (int)$orders, 'low_stock' => (int)$low_stock, 'store_name' => get_term($store_id)->name]);
    }
    /**
     * The orders of the caller's own store.
     *
     * Until 2.1.1 this asked WooCommerce for orders with a taxonomy query. WooCommerce's
     * current order storage ignores that part of the query, so every vendor was shown every
     * order on the site, with the customer's name and the total. Now the store's own list of
     * objects is the filter, and each order is checked again before it is shown.
     * See docs/KNOWN-ISSUES.md, "Closed in 2.1.1", and issue 11 for what is still open.
     */
    public function get_orders() {
        $store_id = $this->verify_request();
        $page     = isset( $_POST['page'] ) ? max( 1, absint( $_POST['page'] ) ) : 1;
        $ids      = get_objects_in_term( $store_id, MAXSTORE_TAXONOMY );
        $ids      = is_wp_error( $ids ) ? [] : array_map( 'intval', $ids );
        $data     = [];
        $pages    = 0;
        if ( ! empty( $ids ) ) {
            $results = wc_get_orders( [ 'limit' => 20, 'page' => $page, 'paginate' => true, 'type' => 'shop_order', 'post__in' => $ids ] );
            $pages   = $results->max_num_pages;
            foreach ( $results->orders as $o ) {
                if ( ! Max_Store_Helpers::can_manage_object( $o->get_id() ) ) continue;
                $data[] = ['id'=>$o->get_id(),'number'=>$o->get_order_number(),'status'=>wc_get_order_status_name($o->get_status()),'status_slug'=>$o->get_status(),'total'=>$o->get_formatted_order_total(),'date'=>$o->get_date_created()->date('M j, Y'),'customer'=>$o->get_formatted_billing_full_name()];
            }
        }
        $this->send_json( true, [ 'rows' => $data, 'total_pages' => $pages, 'current_page' => $page ] );
    }
    public function get_settings() {
        $store_id = $this->verify_request('manage_team');
        $stripe_id = get_term_meta( $store_id, 'stripe_user_id', true );
        $stripe_url = Max_Store_Stripe_Connect::get_authorize_url();
        $this->send_json( true, [ 'paypal_email' => get_term_meta( $store_id, 'vendor_paypal_email', true ), 'stripe_status' => $stripe_id ? 'Connected' : 'Not Connected', 'stripe_url' => $stripe_url, 'is_stripe_connected' => !empty($stripe_id) ]);
    }
    public function save_settings() {
        $store_id = $this->verify_request('manage_team');
        if(isset($_POST['paypal_email'])) update_term_meta($store_id, 'vendor_paypal_email', sanitize_email($_POST['paypal_email']));
        $this->send_json(true, 'Saved');
    }
    public function create_product() {
        $store_id = $this->verify_request();
        $pid = wp_insert_post(['post_title'=>sanitize_text_field($_POST['name']),'post_content'=>wp_kses_post($_POST['desc']),'post_status'=>'publish','post_type'=>'product']);
        if(is_wp_error($pid)) $this->send_json(false, $pid->get_error_message());
        wp_set_object_terms($pid, 'simple', 'product_type'); wp_set_object_terms($pid, [$store_id], MAXSTORE_TAXONOMY);
        $p=wc_format_decimal($_POST['price']); $s=(int)$_POST['stock'];
        update_post_meta($pid,'_regular_price',$p); update_post_meta($pid,'_price',$p); update_post_meta($pid,'_manage_stock','yes'); update_post_meta($pid,'_stock',$s);
        Max_Store_Inventory_DB::set($store_id, $pid, $p, $s);
        $aid = $this->handle_image_upload( 'image', $pid ); if ( $aid ) set_post_thumbnail( $pid, $aid );
        $this->send_json(true, 'Product Created');
    }
    public function get_customers() { 
        $store_id = $this->verify_request(); global $wpdb;
        $order_ids = $wpdb->get_col( $wpdb->prepare("SELECT DISTINCT order_id FROM {$wpdb->prefix}woocommerce_order_itemmeta JOIN {$wpdb->prefix}woocommerce_order_items USING(order_item_id) WHERE meta_key = '_max_store_id' AND meta_value = %d", $store_id));
        $customers = [];
        foreach ( $order_ids as $oid ) {
            $order = wc_get_order( $oid ); if ( ! $order ) continue;
            $email = $order->get_billing_email(); if ( ! $email ) continue;
            if ( ! isset( $customers[ $email ] ) ) $customers[ $email ] = ['id'=>md5($email), 'name'=>$order->get_formatted_billing_full_name()?:'Guest', 'email'=>$email, 'orders'=>0, 'spent'=>0];
            $customers[ $email ]['orders']++;
            foreach ( $order->get_items() as $item ) { if ( (int) $item->get_meta( '_max_store_id' ) === $store_id ) $customers[ $email ]['spent'] += (float) $item->get_total(); }
        }
        foreach ( $customers as &$c ) $c['spent'] = wc_price( $c['spent'] );
        $this->send_json( true, array_values( $customers ) ); 
    }
    public function get_earnings() { $this->get_dashboard_stats(); }
    public function get_team() { 
        $store_id = $this->verify_request('manage_team'); $users = get_objects_in_term($store_id, MAXSTORE_TAXONOMY); $data=[]; 
        foreach($users as $uid) { $u=get_userdata($uid); if($u) { $is_owner = in_array('max_store_owner', $u->roles); $is_self = ($uid === get_current_user_id()); $data[]=['id'=>$uid, 'name'=>$u->display_name, 'email'=>$u->user_email, 'role'=>$is_owner?'Owner':'Manager', 'can_delete'=>(!$is_owner && !$is_self)]; } }
        $this->send_json(true, $data);
    }
    public function create_team_member() {
        $store_id=$this->verify_request('manage_team'); $e=sanitize_email($_POST['email']); if(email_exists($e)) $this->send_json(false,'Email exists');
        $uid=wp_create_user($e,$_POST['password'],$e); if(is_wp_error($uid)) $this->send_json(false,'Error');
        wp_update_user(['ID'=>$uid,'display_name'=>sanitize_text_field($_POST['name']),'role'=>'max_store_manager']); wp_set_object_terms($uid,[$store_id],MAXSTORE_TAXONOMY); $this->send_json(true,'Added');
    }
    /**
     * Remove a manager from the caller's own store.
     *
     * Until 2.1.1 this deleted any user who was not a store owner, an administrator included,
     * together with that user's posts. Now the target must hold the manager role and no other,
     * and must belong to the caller's store; anything they created goes to the owner.
     * See docs/KNOWN-ISSUES.md, "Closed in 2.1.1", and issue 4 for what this check cannot see.
     */
    public function delete_team_member() {
        $store_id = $this->verify_request( 'manage_team' );
        $tid      = isset( $_POST['user_id'] ) ? absint( $_POST['user_id'] ) : 0;
        $u        = $tid ? get_userdata( $tid ) : false;
        if ( ! $u || $tid === get_current_user_id() ) $this->send_json( false, 'Error' );
        if ( array_values( (array) $u->roles ) !== [ 'max_store_manager' ] ) $this->send_json( false, 'Error' );
        $their_stores = wp_get_object_terms( $tid, MAXSTORE_TAXONOMY, [ 'fields' => 'ids' ] );
        if ( is_wp_error( $their_stores ) || ! in_array( (int) $store_id, array_map( 'intval', $their_stores ), true ) ) $this->send_json( false, 'Error' );
        require_once ABSPATH . 'wp-admin/includes/user.php';
        wp_delete_user( $tid, get_current_user_id() );
        $this->send_json( true, 'Removed' );
    }
    /**
     * Change the status of an order of the caller's own store.
     *
     * Until 2.1.1 this changed any order on the site to any status. Now the order must
     * belong to the caller's store, and the status must be one the portal offers.
     * See docs/KNOWN-ISSUES.md, "Closed in 2.1.1".
     */
    public function update_order_status() {
        $this->verify_request();
        $order_id = isset( $_POST['order_id'] ) ? absint( $_POST['order_id'] ) : 0;
        $status   = isset( $_POST['status'] ) ? sanitize_key( wp_unslash( $_POST['status'] ) ) : '';
        if ( ! $order_id || ! Max_Store_Helpers::can_manage_object( $order_id ) ) $this->send_json( false, 'Access Denied' );
        if ( ! in_array( $status, [ 'processing', 'completed', 'on-hold', 'cancelled' ], true ) ) $this->send_json( false, 'Invalid status' );
        $order = wc_get_order( $order_id );
        if ( ! $order ) $this->send_json( false, 'Order not found' );
        $order->update_status( $status, 'Portal Update' );
        $this->send_json( true, 'Updated' );
    }
    public function request_store_closure() { update_term_meta($this->verify_request('manage_team'),'store_status','closure_requested'); $this->send_json(true,'Requested'); }
}
new Max_Store_Portal_Ajax();