<?php
if ( ! defined( 'ABSPATH' ) ) exit;

class Max_Store_Portal {

    public function __construct() {
        add_shortcode( 'max_store_portal', [ $this, 'render_portal' ] );
        add_action( 'wp_enqueue_scripts', [ $this, 'enqueue_assets' ] );
        add_filter( 'template_include', [ $this, 'load_canvas_template' ], 99 );
        add_action( 'woocommerce_before_account_navigation', [ $this, 'add_back_to_portal_btn' ], 5 );
        add_filter( 'woocommerce_account_menu_items', [ $this, 'clean_vendor_account_menu' ] );
        add_filter( 'logout_redirect', [ $this, 'force_portal_logout' ], 99, 3 );
        add_filter( 'woocommerce_logout_default_redirect_url', [ $this, 'force_portal_logout_url' ], 99 );
        add_filter( 'login_redirect', [ $this, 'redirect_vendor_after_login' ], 10, 3 );
    }

    public function redirect_vendor_after_login( $redirect_to, $request, $user ) {
        if ( isset( $user->roles ) && is_array( $user->roles ) ) {
            if ( in_array( 'max_store_owner', $user->roles ) || in_array( 'max_store_manager', $user->roles ) ) {
                return home_url( '/store-portal/' );
            }
        }
        return $redirect_to;
    }

    public function force_portal_logout( $redirect_to, $requested_redirect_to, $user ) { return home_url( '/store-portal/' ); }
    public function force_portal_logout_url( $redirect_url ) { return home_url( '/store-portal/' ); }

    public function load_canvas_template( $template ) {
        global $post;
        $is_portal = is_a( $post, 'WP_Post' ) && has_shortcode( $post->post_content, 'max_store_portal' );
        $is_register = is_a( $post, 'WP_Post' ) && has_shortcode( $post->post_content, 'max_store_register' );
        $is_vendor_user = current_user_can( 'manage_max_store' ) || current_user_can( 'manage_options' );
        $is_account  = is_account_page() && is_user_logged_in() && $is_vendor_user;

        if ( $is_portal || $is_register || $is_account ) {
            $custom = MAXSTORE_PATH . 'templates/portal-canvas.php';
            if ( file_exists( $custom ) ) return $custom;
        }
        return $template;
    }

    public function enqueue_assets() {
        global $post;
        $is_portal = is_a( $post, 'WP_Post' ) && has_shortcode( $post->post_content, 'max_store_portal' );
        $is_register = is_a( $post, 'WP_Post' ) && has_shortcode( $post->post_content, 'max_store_register' );
        $is_account  = is_account_page();

        if ( $is_portal || $is_register || $is_account ) {
            wp_enqueue_style( 'dashicons' );
            wp_enqueue_style( 'max-store-css', MAXSTORE_URL . 'assets/css/max-store-portal.css', [], MAXSTORE_VERSION );
            if ( $is_portal ) {
                wp_enqueue_script( 'max-store-js', MAXSTORE_URL . 'assets/js/max-store-portal.js', [], MAXSTORE_VERSION, true );
                wp_localize_script( 'max-store-js', 'maxStoreConfig', [ 'ajaxUrl' => admin_url( 'admin-ajax.php' ), 'nonce' => wp_create_nonce( 'max_store_portal_nonce' ) ] );
                wp_enqueue_script( 'alpine-js', 'https://cdn.jsdelivr.net/npm/alpinejs@3.13.3/dist/cdn.min.js', [], '3.13.3', true );
            }
        }
    }

    public function add_back_to_portal_btn() {
        if ( current_user_can( 'manage_max_store' ) || current_user_can( 'manage_options' ) ) {
            echo '<a href="' . home_url( '/store-portal/' ) . '" class="btn btn-secondary" style="margin-bottom:20px; display:inline-block;">&larr; Back to Portal</a>';
        }
    }

    public function clean_vendor_account_menu( $items ) {
        if ( current_user_can( 'manage_max_store' ) ) { unset( $items['orders'], $items['downloads'] ); }
        return $items;
    }

    public function render_portal() {
        if ( ! is_user_logged_in() ) return $this->render_login_form();
        $store_id = Max_Store_Helpers::get_current_user_store_id();
        if ( ! $store_id || ! current_user_can( 'manage_max_store' ) ) return '<div class="max-store-wrapper" style="justify-content:center; align-items:center;"><h2>Access Denied</h2><a href="'.wp_logout_url(home_url()).'" class="btn btn-primary">Logout</a></div>';
        $store = get_term( $store_id );
        if ( ! $store || is_wp_error( $store ) ) return '<div class="max-store-wrapper">Store Not Found</div>';
        $logo_url = get_term_meta( $store_id, 'store_logo_url', true );
        $can_view_earnings = current_user_can( 'view_earnings' );
        
        ob_start();
        ?>
        <div class="max-store-wrapper" x-data="MaxStorePortal()" x-cloak>
            <aside class="max-store-sidebar">
                <div class="brand">
                    <div class="brand-left">
                        <?php if($logo_url): ?><img src="<?php echo esc_url($logo_url); ?>"><?php endif; ?>
                        <h2><?php echo esc_html( $store->name ); ?></h2>
                    </div>
                    <button class="mobile-toggle" @click="mobileMenuOpen = !mobileMenuOpen" aria-label="Toggle Menu"><span class="dashicons dashicons-menu"></span></button>
                </div>
                <nav class="store-nav" :class="{'open': mobileMenuOpen}">
                    <button @click="setTab('dashboard')" :class="{'active': tab === 'dashboard'}" class="nav-item"><span class="dashicons dashicons-chart-area"></span> Dashboard</button>
                    <button @click="setTab('orders')" :class="{'active': tab === 'orders'}" class="nav-item"><span class="dashicons dashicons-cart"></span> Orders</button>
                    <button @click="setTab('products')" :class="{'active': tab === 'products'}" class="nav-item"><span class="dashicons dashicons-products"></span> Products</button>
                    <button @click="setTab('customers')" :class="{'active': tab === 'customers'}" class="nav-item"><span class="dashicons dashicons-id"></span> Customers</button>
                    <?php if ( $can_view_earnings ) : ?>
                        <button @click="setTab('earnings')" :class="{'active': tab === 'earnings'}" class="nav-item"><span class="dashicons dashicons-money-alt"></span> Earnings</button>
                        <button @click="setTab('team')" :class="{'active': tab === 'team'}" class="nav-item"><span class="dashicons dashicons-groups"></span> Team</button>
                        <button @click="setTab('settings')" :class="{'active': tab === 'settings'}" class="nav-item"><span class="dashicons dashicons-admin-settings"></span> Settings</button>
                    <?php endif; ?>
                    <a href="<?php echo esc_url( wc_get_account_endpoint_url( 'dashboard' ) ); ?>" class="nav-item"><span class="dashicons dashicons-admin-users"></span> My Account</a>
                    <a href="<?php echo wp_logout_url( home_url('/store-portal/') ); ?>" class="nav-item logout-link nav-item"><span class="dashicons dashicons-exit"></span> Logout</a>
                </nav>
            </aside>

            <main class="max-store-content">
                <div class="toast-container"><div x-show="toast.show" x-transition :class="`toast toast-${toast.type}`"><span x-text="toast.message"></span></div></div>
                <div class="content-header">
                    <h1 x-text="tab.charAt(0).toUpperCase() + tab.slice(1)"></h1>
                    <div x-show="tab === 'products'"><button @click="openCreateModal()" class="btn btn-primary">+ Add Product</button></div>
                    <div x-show="tab === 'team'"><button @click="openTeamModal()" class="btn btn-primary">+ Add Manager</button></div>
                </div>
                <div x-show="isLoading" class="spinner"></div>

                <!-- DASHBOARD -->
                <div x-show="tab === 'dashboard' && !isLoading"><div class="stats-grid"><div class="stat-card"><h3>Revenue</h3><div class="value" x-html="stats.revenue || '$0.00'"></div></div><div class="stat-card"><h3>Active Orders</h3><div class="value" x-text="stats.orders || 0"></div></div><div class="stat-card"><h3>Low Stock</h3><div class="value" x-text="stats.low_stock || 0" :style="stats.low_stock > 0 ? 'color:var(--danger)' : ''"></div></div></div></div>
                <!-- EARNINGS -->
                <div x-show="tab === 'earnings' && !isLoading"><div class="stats-grid"><div class="stat-card"><h3>Net Revenue</h3><div class="value" x-html="stats.revenue || '$0.00'"></div></div></div><div style="background:white; padding:1.5rem; border-radius:0.5rem; border:1px solid var(--border);"><h3>Payout Status</h3><p style="color:var(--text-muted);">Payouts are not built in this version. The figure above is a record of what your store has earned; no money is sent by this plugin.</p><template x-if="settings.is_stripe_connected"><div style="padding:1rem; background:#f0f9ff; border:1px solid #bae6fd; border-radius:0.375rem; color:#0369a1;"><p style="margin:0;"><strong>Stripe account linked.</strong> Payouts are not built in this version.</p></div></template><template x-if="!settings.is_stripe_connected"><div style="padding:1rem; background:#fff7ed; border:1px solid #fed7aa; border-radius:0.375rem; color:#c2410c;"><p style="margin:0;"><strong>No Stripe account linked.</strong> You can link one in Settings. Payouts are not built in this version.</p></div></template></div></div>
                <!-- CUSTOMERS -->
                <div x-show="tab === 'customers' && !isLoading"><div class="table-responsive"><table class="portal-table"><thead><tr><th>Name</th><th>Email</th><th>Total Orders</th><th>Total Spent</th></tr></thead><tbody><template x-for="customer in items" :key="customer.id"><tr><td><strong x-text="customer.name"></strong></td><td x-text="customer.email"></td><td x-text="customer.orders"></td><td x-html="customer.spent"></td></tr></template><tr x-show="items.length === 0"><td colspan="4">No customers found.</td></tr></tbody></table></div></div>
                <!-- ORDERS -->
                <div x-show="tab === 'orders' && !isLoading"><div class="table-responsive"><table class="portal-table"><thead><tr><th>Order</th><th>Date</th><th>Customer</th><th>Total</th><th>Status</th><th>Action</th></tr></thead><tbody><template x-for="order in items" :key="order.id"><tr><td x-text="'#' + order.number"></td><td x-text="order.date"></td><td x-text="order.customer"></td><td x-html="order.total"></td><td><span :class="`status-badge status-${order.status_slug}`" x-text="order.status"></span></td><td><button @click="editOrder(order)" class="btn btn-sm btn-secondary">Update</button></td></tr></template><tr x-show="items.length === 0"><td colspan="6">No orders found.</td></tr></tbody></table></div><div class="pagination" x-show="totalPages > 1" style="margin-top:1.5rem; text-align:center; gap:0.5rem; display:flex; justify-content:center;"><button class="btn btn-secondary" :disabled="currentPage===1" @click="fetchData(currentPage-1)">Prev</button><span style="align-self:center;" x-text="`${currentPage} / ${totalPages}`"></span><button class="btn btn-secondary" :disabled="currentPage===totalPages" @click="fetchData(currentPage+1)">Next</button></div></div>
                <!-- PRODUCTS -->
                <div x-show="tab === 'products' && !isLoading"><div class="table-responsive"><table class="portal-table"><thead><tr><th>Product</th><th>Price</th><th>Stock</th><th>Action</th></tr></thead><tbody><template x-for="p in items" :key="p.id"><tr><td><div class="product-row-flex"><img :src="p.image" class="product-thumb"><strong x-text="p.name"></strong></div></td><td x-html="p.display_price"></td><td x-text="p.display_stock"></td><td><button @click="editProduct(p)" class="btn btn-sm btn-secondary">Edit</button></td></tr></template><tr x-show="items.length === 0"><td colspan="4">No products found.</td></tr></tbody></table></div><div class="pagination" x-show="totalPages > 1" style="margin-top:1.5rem; text-align:center; gap:0.5rem; display:flex; justify-content:center;"><button class="btn btn-secondary" :disabled="currentPage===1" @click="fetchData(currentPage-1)">Prev</button><span style="align-self:center;" x-text="`${currentPage} / ${totalPages}`"></span><button class="btn btn-secondary" :disabled="currentPage===totalPages" @click="fetchData(currentPage+1)">Next</button></div></div>
                <!-- TEAM -->
                <div x-show="tab === 'team' && !isLoading"><div class="table-responsive"><table class="portal-table"><thead><tr><th>Name</th><th>Email</th><th>Role</th><th>Action</th></tr></thead><tbody><template x-for="user in items" :key="user.id"><tr><td x-text="user.name"></td><td x-text="user.email"></td><td x-text="user.role"></td><td><button x-show="user.can_delete" @click="deleteTeam(user.id)" class="btn btn-sm btn-danger">Remove</button></td></tr></template></tbody></table></div></div>
                <!-- SETTINGS -->
                <div x-show="tab === 'settings' && !isLoading"><div style="background:white; padding:1.5rem; border-radius:0.75rem; border:1px solid var(--border); max-width:40rem;"><h3>Configuration</h3><form @submit.prevent="saveSettings"><div class="form-group"><label>PayPal Email</label><input type="email" x-model="settings.paypal_email" class="form-input"></div><hr style="border:0; border-top:1px solid var(--border); margin:1.5rem 0;"><div class="form-group"><label>Get Paid with Stripe</label><div x-show="settings.is_stripe_connected" style="padding:10px; background:#d1fae5; color:#065f46; border-radius:6px; font-weight:600;">Connected</div><div x-show="!settings.is_stripe_connected"><template x-if="settings.stripe_url !== '#'"><a :href="settings.stripe_url" class="btn" style="background:#635bff; color:white; width:100%; text-align:center;">Connect with Stripe</a></template><template x-if="settings.stripe_url === '#'"><div style="padding:10px; background:#fee2e2; color:#991b1b; border-radius:6px;">Stripe not configured by Admin.</div></template></div></div><button type="submit" class="btn btn-primary" :disabled="isSaving">Save General Settings</button></form></div></div>
            </main>

            <!-- EDIT MODAL -->
            <div x-show="showEditModal" class="modal-overlay" style="display:none;">
                <div class="modal-box" @click.away="showEditModal = false">
                    <div class="modal-header"><span x-text="modalTitle"></span><button @click="showEditModal = false" class="close-btn">&times;</button></div>
                    <div class="modal-body">
                        <!-- Product Edit Form -->
                        <template x-if="modalType === 'product'">
                            <form @submit.prevent="saveProduct">
                                <div class="form-group"><label>Name</label><input type="text" x-model="form.name" class="form-input"></div>
                                <div class="form-group"><label>Price</label><input type="number" step="0.01" x-model="form.price" class="form-input"></div>
                                <div class="form-group"><label>Stock</label><input type="number" x-model="form.stock" class="form-input"></div>
                                <div class="form-group"><label>Description</label><textarea x-model="form.desc" class="form-input" rows="4"></textarea></div>
                                <div class="form-group">
                                    <label>Current Image</label>
                                    <div x-show="form.image_preview" style="margin-bottom:10px;">
                                        <img :src="form.image_preview" style="width:80px; height:80px; object-fit:cover; border-radius:4px; border:1px solid #ddd;">
                                    </div>
                                    <label>Change Image</label>
                                    <input type="file" x-ref="editProductImage" class="form-input">
                                </div>
                                <div style="display:flex; justify-content:space-between; align-items:center; margin-top:20px;">
                                    <button type="button" @click="deleteProduct(form.id)" class="btn btn-danger">Delete Product</button>
                                    <button type="submit" class="btn btn-primary" :disabled="isSaving">Save Changes</button>
                                </div>
                            </form>
                        </template>
                        <!-- Order Edit Form -->
                        <template x-if="modalType === 'order'">
                            <form @submit.prevent="saveOrder"><div class="form-group"><label>Status</label><select x-model="form.status" class="form-input"><option value="processing">Processing</option><option value="completed">Completed</option><option value="on-hold">On Hold</option><option value="cancelled">Cancelled</option></select></div><button type="submit" class="btn btn-primary" style="width:100%;" :disabled="isSaving">Update Order</button></form>
                        </template>
                    </div>
                </div>
            </div>

            <!-- Create Product Modal -->
            <div x-show="showCreateModal" class="modal-overlay" style="display:none;"><div class="modal-box" @click.away="showCreateModal = false"><div class="modal-header"><h3>New Product</h3><button @click="showCreateModal=false" class="close-btn">&times;</button></div><div class="modal-body"><form @submit.prevent="createProduct"><div class="form-group"><label>Name *</label><input type="text" x-model="form.name" required class="form-input"></div><div class="form-group"><label>Price *</label><input type="number" step="0.01" x-model="form.price" required class="form-input"></div><div class="form-group"><label>Stock *</label><input type="number" x-model="form.stock" required class="form-input"></div><div class="form-group"><label>Description</label><textarea x-model="form.desc" class="form-input"></textarea></div><div class="form-group"><label>Image</label><input type="file" x-ref="productImage" class="form-input"></div><button type="submit" class="btn btn-primary" style="width:100%;" :disabled="isSaving">Create</button></form></div></div></div>
            <!-- Create Team Modal -->
            <div x-show="showTeamModal" class="modal-overlay" style="display:none;"><div class="modal-box" @click.away="showTeamModal = false"><div class="modal-header"><h3>Add Manager</h3><button @click="showTeamModal=false" class="close-btn">&times;</button></div><div class="modal-body"><form @submit.prevent="createTeam"><div class="form-group"><label>Name</label><input type="text" x-model="form.name" required class="form-input"></div><div class="form-group"><label>Email</label><input type="email" x-model="form.email" required class="form-input"></div><div class="form-group"><label>Password</label><input type="password" x-model="form.password" required class="form-input"></div><button type="submit" class="btn btn-primary" style="width:100%;" :disabled="isSaving">Add User</button></form></div></div></div>
        </div>
        <?php
        return ob_get_clean();
    }

    private function render_login_form() {
        $args = [ 'redirect' => home_url('/store-portal/'), 'label_username' => 'Email', 'label_password' => 'Password' ];
        return '<div class="max-store-wrapper" style="justify-content:center; align-items:center; background:#f3f4f6;"><div class="max-store-login-wrapper"><h2 style="text-align:center; margin-bottom:20px;">Vendor Login</h2>' . wp_login_form( [ 'echo' => false ] + $args ) . '<div style="margin-top:20px; text-align:center;"><a href="' . home_url('/vendor-register/') . '" class="btn btn-secondary" style="width:100%; text-align:center; display:block;">Create Account</a></div></div></div>';
    }
}
new Max_Store_Portal();