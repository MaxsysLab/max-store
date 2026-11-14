<?php
if ( ! defined( 'ABSPATH' ) ) exit;

class Max_Store_Core {

    public function __construct() {
        add_action( 'init', [ $this, 'register_taxonomy' ], 10 );
        add_action( 'init', [ $this, 'add_roles' ] );
        add_action( 'admin_init', [ $this, 'add_to_users' ] );
        add_action( 'init', [ $this, 'manage_admin_bar' ] );

        // Admin Columns
        add_filter( 'manage_edit-' . MAXSTORE_TAXONOMY . '_columns', [ $this, 'add_admin_columns' ] );
        add_action( 'manage_' . MAXSTORE_TAXONOMY . '_custom_column', [ $this, 'render_admin_columns' ], 10, 3 );
        
        // Term Meta Fields (Status)
        add_action( MAXSTORE_TAXONOMY . '_edit_form_fields', [ $this, 'edit_term_fields' ], 10, 2 );
        add_action( 'edited_' . MAXSTORE_TAXONOMY, [ $this, 'save_term_fields' ], 10, 1 );

        // Email Branding
        add_filter( 'woocommerce_email_header_image_src', [ $this, 'filter_email_logo' ], 10, 3 );
        add_filter( 'woocommerce_email_styles', [ $this, 'filter_email_styles' ], 10, 2 );

        // Account Integration
        add_action( 'woocommerce_edit_account_form', [ $this, 'render_vendor_account_fields' ] );
        add_action( 'woocommerce_save_account_details', [ $this, 'save_vendor_account_fields' ] );
        add_action( 'woocommerce_edit_account_form_tag', [ $this, 'add_enctype_to_form' ] );
    }

    public function register_taxonomy() {
        if ( taxonomy_exists( MAXSTORE_TAXONOMY ) ) return;
        register_taxonomy( MAXSTORE_TAXONOMY, [ 'product', 'shop_order', 'shop_coupon', 'user' ], [
            'hierarchical' => false, 
            'labels' => [ 'name' => 'Max Stores', 'singular_name' => 'Store', 'menu_name' => 'Max Stores' ],
            'show_ui' => true, 'show_admin_column' => true, 'query_var' => true, 'rewrite' => [ 'slug' => 'store' ], 'show_in_rest' => true, 'public' => true, 'show_in_menu' => true
        ]);
    }

    public function add_roles() {
        add_role( 'max_store_owner', 'Store Owner', [ 'read' => true, 'upload_files' => true, 'manage_max_store' => true, 'view_earnings' => true, 'manage_team' => true ]);
        add_role( 'max_store_manager', 'Store Manager', [ 'read' => true, 'upload_files' => true, 'manage_max_store' => true, 'view_earnings' => false, 'manage_team' => false ]);
    }

    public function add_to_users() { register_taxonomy_for_object_type( MAXSTORE_TAXONOMY, 'user' ); }

    public function manage_admin_bar() {
        if ( is_user_logged_in() && ! current_user_can( 'manage_options' ) && current_user_can( 'manage_max_store' ) ) {
            show_admin_bar( false );
        }
    }

    // --- Account Integration (Branding) ---

    public function add_enctype_to_form() { echo ' enctype="multipart/form-data"'; }

    public function render_vendor_account_fields() {
        if ( ! current_user_can( 'manage_max_store' ) ) return;
        $store_id = Max_Store_Helpers::get_current_user_store_id();
        if ( ! $store_id ) return;

        $store = get_term( $store_id );
        $logo_url = get_term_meta( $store_id, 'store_logo_url', true );
        $color = get_term_meta( $store_id, 'store_email_color', true ) ?: '#111827';
        ?>
        <fieldset>
            <legend><?php _e( 'Store Branding', 'max-store' ); ?></legend>
            
            <p class="woocommerce-form-row woocommerce-form-row--wide form-row form-row-wide">
                <label for="max_store_name"><?php _e( 'Store Name', 'max-store' ); ?> <span class="required">*</span></label>
                <input type="text" class="woocommerce-Input woocommerce-Input--text input-text" name="max_store_name" id="max_store_name" value="<?php echo esc_attr( $store->name ); ?>" />
            </p>

            <p class="woocommerce-form-row woocommerce-form-row--wide form-row form-row-wide">
                <label for="max_store_email_color"><?php _e( 'Brand Color (Emails)', 'max-store' ); ?></label>
                <input type="color" class="input-text" name="max_store_email_color" id="max_store_email_color" value="<?php echo esc_attr( $color ); ?>" style="height:40px; width:100px; padding:2px; cursor:pointer;" />
                <span style="font-size: 0.85em; color: #666; margin-left: 10px;">Used for header backgrounds in customer emails.</span>
            </p>
            
            <p class="woocommerce-form-row woocommerce-form-row--wide form-row form-row-wide">
                <label for="max_store_logo"><?php _e( 'Store Logo', 'max-store' ); ?></label>
                <?php if($logo_url): ?>
                    <img src="<?php echo esc_url($logo_url); ?>" style="height: 60px; display: block; margin-bottom: 10px; border-radius: 4px; border: 1px solid #ddd;">
                <?php endif; ?>
                <input type="file" class="input-text" name="max_store_logo" id="max_store_logo" accept="image/*" />
            </p>
        </fieldset>
        <?php
    }

    public function save_vendor_account_fields( $user_id ) {
        if ( ! current_user_can( 'manage_max_store' ) ) return;
        $store_id = Max_Store_Helpers::get_current_user_store_id();
        if ( ! $store_id ) return;

        if ( isset( $_POST['max_store_name'] ) && ! empty( $_POST['max_store_name'] ) ) {
            wp_update_term( $store_id, MAXSTORE_TAXONOMY, [ 'name' => sanitize_text_field( $_POST['max_store_name'] ) ] );
        }

        if ( isset( $_POST['max_store_email_color'] ) ) {
            update_term_meta( $store_id, 'store_email_color', sanitize_hex_color( $_POST['max_store_email_color'] ) );
        }

        if ( ! empty( $_FILES['max_store_logo']['name'] ) ) {
            require_once( ABSPATH . 'wp-admin/includes/image.php' );
            require_once( ABSPATH . 'wp-admin/includes/file.php' );
            require_once( ABSPATH . 'wp-admin/includes/media.php' );
            $check = wp_check_filetype( $_FILES['max_store_logo']['name'] );
            if ( str_starts_with( $check['type'], 'image/' ) ) {
                $aid = media_handle_upload( 'max_store_logo', 0 );
                if ( ! is_wp_error( $aid ) ) {
                    update_term_meta( $store_id, 'store_logo_url', wp_get_attachment_url( $aid ) );
                }
            }
        }
    }

    // --- Admin & Email Helpers ---

    public function add_admin_columns($c) { $n=[]; if(isset($c['cb'])) $n['cb']=$c['cb']; if(isset($c['name'])) $n['name']=$c['name']; $n['store_status']='Status'; $n['store_stripe']='Stripe Connect'; $n['posts']='Products'; return array_merge($n,$c); }
    public function render_admin_columns($c,$n,$id) {
        if($n==='store_status') { $s=get_term_meta($id,'store_status',true); $cl=($s==='active')?'#10b981':(($s==='pending')?'#f59e0b':'#6b7280'); echo "<span style='color:white;background:{$cl};padding:3px 8px;border-radius:4px;font-size:11px;font-weight:bold;'>".ucfirst($s?:'Unknown')."</span>"; }
        if($n==='store_stripe') { $id=get_term_meta($id,'stripe_user_id',true); echo $id?'<span style="color:#635bff; font-weight:bold;">Connected</span>':'<span style="color:#999;">Not connected</span>'; }
    }
    public function edit_term_fields($t) {
        $s=get_term_meta($t->term_id,'store_status',true); $id=get_term_meta($t->term_id,'stripe_user_id',true);
        echo '<tr class="form-field"><th scope="row"><label>Store Status</label></th><td><select name="store_status"><option value="pending" '.selected($s,'pending',false).'>Pending</option><option value="active" '.selected($s,'active',false).'>Active</option><option value="closed" '.selected($s,'closed',false).'>Closed</option></select></td></tr>';
        echo '<tr class="form-field"><th scope="row"><label>Stripe Connected ID</label></th><td><input type="text" name="stripe_user_id" value="'.esc_attr($id).'"></td></tr>';
    }
    public function save_term_fields($id) {
        if(isset($_POST['store_status'])) update_term_meta($id,'store_status',sanitize_text_field($_POST['store_status']));
        if(isset($_POST['stripe_user_id'])) update_term_meta($id,'stripe_user_id',sanitize_text_field($_POST['stripe_user_id']));
    }
    public function filter_email_logo($img,$e) {
        if(!is_object($e->object)) return $img; $o=is_a($e->object,'WC_Order')?$e->object:null; if(!$o) return $img;
        $t=wp_get_object_terms($o->get_id(),MAXSTORE_TAXONOMY,['fields'=>'ids']); 
        if(!empty($t)) { $l=get_term_meta($t[0],'store_logo_url',true); if($l) return $l; } return $img;
    }
    public function filter_email_styles($css,$e) {
        if(!is_object($e->object)) return $css; $o=is_a($e->object,'WC_Order')?$e->object:null; if(!$o) return $css;
        $t=wp_get_object_terms($o->get_id(),MAXSTORE_TAXONOMY,['fields'=>'ids']);
        if(!empty($t)) { $c=get_term_meta($t[0],'store_email_color',true); if($c) $css.="#template_header { background-color: {$c} !important; }"; } return $css;
    }
}
new Max_Store_Core();