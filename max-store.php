<?php
/**
 * Plugin Name:       Max Store
 * Description:       Lab project, not for production. Several vendors' stores on one WooCommerce site: a vendor portal, vendor registration, and a price and stock per store. Its known issues are listed in docs/KNOWN-ISSUES.md.
 * Version:           2.1.1
 * Requires at least: 6.5
 * Requires PHP:      7.4
 * Requires Plugins:  woocommerce
 * Author:            MAXSYS Dev Team
 * Author URI:        https://maxsys.org
 * License:           GPL-2.0-or-later
 * License URI:       https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain:       max-store
 *
 * @package MaxStore
 */

if ( ! defined( 'ABSPATH' ) ) exit;

// UPDATE THIS CONSTANT TO FORCE CACHE CLEAR
define( 'MAXSTORE_VERSION', '2.1.1' );

define( 'MAXSTORE_FILE', __FILE__ );
define( 'MAXSTORE_PATH', plugin_dir_path( __FILE__ ) );
define( 'MAXSTORE_URL', plugin_dir_url( __FILE__ ) );
define( 'MAXSTORE_TAXONOMY', 'max_store' );
define( 'MAXSTORE_DB_VERSION', '1.0' );

class Max_Store {
    private static $instance = null;
    public static function instance() { if ( is_null( self::$instance ) ) self::$instance = new self(); return self::$instance; }
    public function __construct() {
        register_activation_hook( __FILE__, [ $this, 'activate' ] );
        add_action( 'plugins_loaded', [ $this, 'init' ], 20 );
        add_action( 'admin_notices', [ $this, 'lab_notice' ] );
    }

    /**
     * Says, on the Plugins screen and on this plugin's own screens, that this is a lab project.
     * Added in 2.1.1. It stays until a version is tested and recommended for production.
     */
    public function lab_notice() {
        if ( ! current_user_can( 'activate_plugins' ) ) return;
        $screen = function_exists( 'get_current_screen' ) ? get_current_screen() : null;
        $id     = $screen ? $screen->id : '';
        // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- read only, to decide whether to show a notice.
        $tab    = isset( $_GET['tab'] ) ? sanitize_key( wp_unslash( $_GET['tab'] ) ) : '';
        $ours   = in_array( $id, [ 'plugins', 'woocommerce_page_max-store-list', 'edit-' . MAXSTORE_TAXONOMY ], true )
            || ( 'woocommerce_page_wc-settings' === $id && 'max_store' === $tab );
        if ( ! $ours ) return;
        printf(
            '<div class="notice notice-warning"><p><strong>%1$s</strong> %2$s <a href="%3$s">%4$s</a></p></div>',
            esc_html__( 'Max Store is a lab project and is not for production.', 'max-store' ),
            esc_html__( 'It has known security problems, registration is open to anyone, and payouts are not built. Do not run it on a site with real customers, orders or money.', 'max-store' ),
            esc_url( 'https://github.com/MaxsysLab/max-store/blob/main/docs/KNOWN-ISSUES.md' ),
            esc_html__( 'The list of known issues', 'max-store' )
        );
    }
    public function activate() {
        require_once MAXSTORE_PATH . 'includes/class-activator.php'; Max_Store_Activator::activate();
        require_once MAXSTORE_PATH . 'includes/class-core.php'; $core = new Max_Store_Core(); $core->register_taxonomy(); $core->add_roles();
        $this->create_pages(); flush_rewrite_rules();
    }
    public function init() {
        if ( ! class_exists( 'WooCommerce' ) ) return;
        require_once MAXSTORE_PATH . 'includes/class-helpers.php';
        require_once MAXSTORE_PATH . 'includes/class-settings.php';
        require_once MAXSTORE_PATH . 'includes/class-inventory-db.php';
        require_once MAXSTORE_PATH . 'includes/class-core.php';
        require_once MAXSTORE_PATH . 'includes/class-isolation.php';
        require_once MAXSTORE_PATH . 'includes/class-product-data.php';
        require_once MAXSTORE_PATH . 'includes/class-commissions.php';
        require_once MAXSTORE_PATH . 'includes/class-stripe-connect.php';
        require_once MAXSTORE_PATH . 'includes/class-portal.php';
        require_once MAXSTORE_PATH . 'includes/class-portal-ajax.php';
        require_once MAXSTORE_PATH . 'includes/class-registration.php';
        if ( is_admin() ) require_once MAXSTORE_PATH . 'includes/class-admin-dashboard.php';
    }
    private function create_pages() {
        $p = [ 'store-portal' => '[max_store_portal]', 'vendor-register' => '[max_store_register]' ];
        foreach($p as $s=>$c) { if(!get_page_by_path($s)) wp_insert_post(['post_title'=>ucwords(str_replace('-',' ',$s)),'post_name'=>$s,'post_content'=>$c,'post_status'=>'publish','post_type'=>'page']); }
    }
}
Max_Store::instance();