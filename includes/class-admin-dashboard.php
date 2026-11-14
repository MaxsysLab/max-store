<?php
if ( ! defined( 'ABSPATH' ) ) exit;

class Max_Store_Admin_Dashboard {

    public function __construct() {
        add_action( 'admin_menu', [ $this, 'register_menu' ] );
        add_action( 'admin_init', [ $this, 'handle_actions' ] );
    }

    public function register_menu() {
        add_submenu_page(
            'woocommerce', 
            'Max Stores', 
            'Max Stores', 
            'manage_woocommerce', 
            'max-store-list', 
            [ $this, 'render_page' ]
        );
    }

    public function handle_actions() {
        if ( ! isset( $_GET['action'], $_GET['store_id'], $_GET['_wpnonce'] ) ) return;

        $store_id = intval( $_GET['store_id'] );

        // Action: Delete Store
        if ( $_GET['action'] === 'max_delete_store' ) {
            if ( ! wp_verify_nonce( $_GET['_wpnonce'], 'max_delete_store_' . $store_id ) ) wp_die('Security Error');
            
            // Safety: Do not delete the user account, just remove their access.
            $this->deactivate_store_users( $store_id );
            
            // Delete the Term
            wp_delete_term( $store_id, MAXSTORE_TAXONOMY );
            
            wp_redirect( admin_url( 'admin.php?page=max-store-list&msg=deleted' ) );
            exit;
        }

        // Action: Approve Store
        if ( $_GET['action'] === 'max_approve_store' ) {
            if ( ! wp_verify_nonce( $_GET['_wpnonce'], 'max_approve_store_' . $store_id ) ) wp_die('Security Error');
            
            update_term_meta( $store_id, 'store_status', 'active' );
            
            wp_redirect( admin_url( 'admin.php?page=max-store-list&msg=approved' ) );
            exit;
        }
    }

    /**
     * Helper to downgrade users associated with a store so they don't retain admin access.
     */
    private function deactivate_store_users( $store_id ) {
        $user_ids = get_objects_in_term( $store_id, MAXSTORE_TAXONOMY );
        if ( ! empty( $user_ids ) && ! is_wp_error( $user_ids ) ) {
            foreach ( $user_ids as $uid ) {
                $user = get_userdata( $uid );
                // Only downgrade Owners/Managers, never Admins
                if ( $user && ! in_array( 'administrator', $user->roles ) ) {
                    $user->set_role( 'subscriber' );
                }
            }
        }
    }

    public function render_page() {
        // 1. Fetch All Stores
        $stores = get_terms( [ 
            'taxonomy' => MAXSTORE_TAXONOMY, 
            'hide_empty' => false 
        ] );

        // 2. Optimized Owner Fetching (Avoid N+1 Queries)
        // We fetch all users who are owners, then map them to stores in memory.
        $owners_map = [];
        $owners_query = new WP_User_Query( [
            'role' => 'max_store_owner',
            'fields' => ['ID', 'user_email', 'display_name']
        ] );

        $results = $owners_query->get_results();
        if ( $results ) {
            foreach ( $results as $owner ) {
                // Get the store ID for this user
                // This is still a small query per user, but better than per store if users < stores
                $terms = wp_get_object_terms( $owner->ID, MAXSTORE_TAXONOMY, [ 'fields' => 'ids' ] );
                if ( ! empty( $terms ) && ! is_wp_error( $terms ) ) {
                    $owners_map[ $terms[0] ] = $owner;
                }
            }
        }
        
        ?>
        <div class="wrap">
            <h1 class="wp-heading-inline">Max Stores (Digital Warehouses)</h1>
            <a href="<?php echo admin_url('edit-tags.php?taxonomy='.MAXSTORE_TAXONOMY); ?>" class="page-title-action">Manage Taxonomy</a>
            <hr class="wp-header-end">
            
            <?php if ( isset( $_GET['msg'] ) ) : ?>
                <div class="notice notice-success is-dismissible"><p>Action completed successfully.</p></div>
            <?php endif; ?>

            <table class="wp-list-table widefat fixed striped">
                <thead>
                    <tr>
                        <th>Store Name</th>
                        <th>Status</th>
                        <th>Slug / ID</th>
                        <th>Owner</th>
                        <th>Products</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if ( empty( $stores ) || is_wp_error( $stores ) ) : ?>
                        <tr><td colspan="6">No stores found.</td></tr>
                    <?php else : foreach ( $stores as $store ) : 
                        $status = get_term_meta( $store->term_id, 'store_status', true ) ?: 'pending';
                        $owner = isset( $owners_map[ $store->term_id ] ) ? $owners_map[ $store->term_id ] : null;
                    ?>
                        <tr>
                            <td>
                                <strong><a href="<?php echo get_edit_term_link( $store->term_id, MAXSTORE_TAXONOMY ); ?>">
                                    <?php echo esc_html( $store->name ); ?>
                                </a></strong>
                            </td>
                            <td>
                                <?php if($status === 'active'): ?>
                                    <span class="max-badge active" style="color:#059669; background:#d1fae5; padding:2px 8px; border-radius:10px; font-weight:600; font-size:11px;">Active</span>
                                <?php elseif($status === 'pending'): ?>
                                    <span class="max-badge pending" style="color:#d97706; background:#fef3c7; padding:2px 8px; border-radius:10px; font-weight:600; font-size:11px;">Pending</span>
                                <?php else: ?>
                                    <span class="max-badge other" style="color:#4b5563; background:#f3f4f6; padding:2px 8px; border-radius:10px; font-weight:600; font-size:11px;"><?php echo esc_html(ucfirst($status)); ?></span>
                                <?php endif; ?>
                            </td>
                            <td>
                                <code><?php echo esc_html( $store->slug ); ?></code>
                                <span style="color:#999; font-size:10px;">(#<?php echo $store->term_id; ?>)</span>
                            </td>
                            <td>
                                <?php if ( $owner ) : ?>
                                    <a href="<?php echo get_edit_user_link( $owner->ID ); ?>"><?php echo esc_html( $owner->display_name ); ?></a><br>
                                    <span style="font-size:11px; color:#666;"><?php echo esc_html( $owner->user_email ); ?></span>
                                <?php else : ?>
                                    <span style="color:#ef4444;">No Owner</span>
                                <?php endif; ?>
                            </td>
                            <td><?php echo $store->count; ?></td>
                            <td>
                                <?php if($status === 'pending'): ?>
                                    <a href="<?php echo wp_nonce_url( admin_url('admin.php?page=max-store-list&action=max_approve_store&store_id='.$store->term_id), 'max_approve_store_'.$store->term_id ); ?>" class="button button-small button-primary">Approve</a>
                                <?php endif; ?>
                                
                                <a href="<?php echo get_edit_term_link( $store->term_id, MAXSTORE_TAXONOMY ); ?>" class="button button-small">Edit</a>
                                
                                <a href="<?php echo wp_nonce_url( admin_url('admin.php?page=max-store-list&action=max_delete_store&store_id='.$store->term_id), 'max_delete_store_'.$store->term_id ); ?>" 
                                   class="button button-small button-link-delete" 
                                   onclick="return confirm('WARNING: This will close the store and downgrade the owner to a Subscriber. This cannot be undone. Continue?');">
                                   Close Store
                                </a>
                            </td>
                        </tr>
                    <?php endforeach; endif; ?>
                </tbody>
            </table>
        </div>
        <?php
    }
}

new Max_Store_Admin_Dashboard();