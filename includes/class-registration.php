<?php
if ( ! defined( 'ABSPATH' ) ) exit;

class Max_Store_Registration {

    public function __construct() {
        add_shortcode( 'max_store_register', [ $this, 'render_form' ] );
        add_action( 'init', [ $this, 'process_registration' ] );
    }

    public function render_form() {
        if ( is_user_logged_in() ) {
            return '<div class="max-store-wrapper" style="justify-content:center; align-items:center;"><div class="max-store-login-wrapper" style="text-align:center;"><p>' . __( 'You are already logged in.', 'max-store' ) . '</p><a href="' . home_url('/store-portal/') . '" class="btn btn-primary">' . __( 'Go to Portal', 'max-store' ) . '</a></div></div>';
        }

        ob_start();
        ?>
        <div class="max-store-wrapper" style="justify-content:center; align-items:center; background:#f3f4f6;">
            <div class="max-store-registration-wrapper">
                <h2 style="text-align:center; margin-bottom: 30px;"><?php esc_html_e( 'Partner Registration', 'max-store' ); ?></h2>
                
                <form method="post" class="max-store-form">
                    <?php wp_nonce_field( 'max_store_register_action', 'max_store_register_nonce' ); ?>
                    
                    <p>
                        <label for="vendor_email"><?php esc_html_e( 'Email Address', 'max-store' ); ?> <span class="required">*</span></label>
                        <input type="email" name="vendor_email" id="vendor_email" required placeholder="you@company.com">
                    </p>

                    <p>
                        <label for="vendor_store_name"><?php esc_html_e( 'Store / Brand Name', 'max-store' ); ?> <span class="required">*</span></label>
                        <input type="text" name="vendor_store_name" id="vendor_store_name" required placeholder="My Awesome Store" pattern=".{3,}" title="At least 3 characters">
                    </p>

                    <p>
                        <label for="vendor_password"><?php esc_html_e( 'Password', 'max-store' ); ?> <span class="required">*</span></label>
                        <input type="password" name="vendor_password" id="vendor_password" required placeholder="••••••••">
                        <span style="font-size:12px; color:#666; display:block; margin-top:5px;">
                            <?php esc_html_e( 'Min 8 chars, 1 uppercase, 1 number.', 'max-store' ); ?>
                        </span>
                    </p>

                    <p>
                        <input type="submit" name="max_store_submit_register" value="<?php esc_attr_e( 'Create Account', 'max-store' ); ?>" class="btn btn-primary" style="width:100%;">
                    </p>

                    <?php if ( isset( $_GET['registration'] ) ) : ?>
                        <div class="error" style="color: #b91c1c; background: #fee2e2; padding: 10px; border-radius: 6px; text-align: center; margin-top:15px; font-size: 14px;">
                            <?php 
                            switch ( $_GET['registration'] ) {
                                case 'weak_password': _e( 'Password too weak (Use 8+ chars, Uppercase & Number).', 'max-store' ); break;
                                case 'email_exists': _e( 'Email already exists. Please login.', 'max-store' ); break;
                                case 'store_taken': _e( 'Store name is already taken. Please choose another.', 'max-store' ); break;
                                case 'failed': default: _e( 'Registration Failed. Please try again.', 'max-store' ); break;
                            }
                            ?>
                        </div>
                    <?php endif; ?>
                </form>
                
                <div style="text-align:center; margin-top:20px; border-top:1px solid #eee; padding-top:20px;">
                    <p style="color:#666; margin-bottom:10px;">Already have an account?</p>
                    <a href="<?php echo home_url('/store-portal/'); ?>" style="color:#2563eb; text-decoration:none; font-weight:600;">Login Here</a>
                </div>
            </div>
        </div>
        <?php
        return ob_get_clean();
    }

    public function process_registration() {
        if ( ! isset( $_POST['max_store_submit_register'] ) ) return;

        if ( ! isset( $_POST['max_store_register_nonce'] ) || ! wp_verify_nonce( $_POST['max_store_register_nonce'], 'max_store_register_action' ) ) {
            wp_die( __( 'Security check failed.', 'max-store' ) );
        }

        $email    = sanitize_email( $_POST['vendor_email'] );
        $store    = sanitize_text_field( $_POST['vendor_store_name'] );
        $password = $_POST['vendor_password'];

        if ( ! is_email( $email ) || empty( $store ) || empty( $password ) ) {
            $this->redirect_with_error('failed');
        }

        if ( email_exists( $email ) || username_exists( $email ) ) {
            $this->redirect_with_error('email_exists');
        }

        $slug_check = sanitize_title( $store );
        if ( term_exists( $slug_check, MAXSTORE_TAXONOMY ) ) {
            $this->redirect_with_error('store_taken');
        }

        if ( strlen( $password ) < 8 || ! preg_match( "#[0-9]+#", $password ) || ! preg_match( "#[A-Z]+#", $password ) ) {
            $this->redirect_with_error('weak_password');
        }

        $user_id = wp_create_user( $email, $password, $email );
        if ( is_wp_error( $user_id ) ) {
            $this->redirect_with_error('failed');
        }

        $user = new WP_User( $user_id );
        $user->set_role( 'max_store_owner' ); 
        $user->display_name = $store . ' Owner';
        wp_update_user( $user );

        $term = wp_insert_term( $store, MAXSTORE_TAXONOMY, [ 'slug' => $slug_check ] );
        
        if ( ! is_wp_error( $term ) ) {
            $term_id = $term['term_id'];
            wp_set_object_terms( $user_id, [ $term_id ], MAXSTORE_TAXONOMY );
            
            $auto_approve = get_option( 'maxstore_auto_approve', 'no' );
            $status = ( 'yes' === $auto_approve ) ? 'active' : 'pending';
            update_term_meta( $term_id, 'store_status', $status );

            wp_set_auth_cookie( $user_id, true );
            wp_redirect( home_url( '/store-portal/' ) );
            exit;
        } else {
            wp_delete_user( $user_id );
            $this->redirect_with_error('failed');
        }
    }

    private function redirect_with_error( $code ) {
        wp_redirect( add_query_arg( 'registration', $code, get_permalink() ) );
        exit;
    }
}
new Max_Store_Registration();