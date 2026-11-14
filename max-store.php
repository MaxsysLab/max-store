<?php
/**
 * Plugin Name: Max Store – Enterprise Edition
 * Description: High-performance multi-tenant WooCommerce platform.
 * Version: 2.1.0
 * Author: Your Company
 * Text Domain: max-store
 */

if ( ! defined( 'ABSPATH' ) ) exit;

// UPDATE THIS CONSTANT TO FORCE CACHE CLEAR
define( 'MAXSTORE_VERSION', '2.1.0' ); 

define( 'MAXSTORE_FILE', __FILE__ );
define( 'MAXSTORE_PATH', plugin_dir_path( __FILE__ ) );
define( 'MAXSTORE_URL', plugin_dir_url( __FILE__ ) );
define( 'MAXSTORE_TAXONOMY', 'max_store' );
define( 'MAXSTORE_DB_VERSION', '1.0' );

class Max_Store {
    private static $instance = null;
    public static function instance() { if ( is_null( self::$instance ) ) self::$instance = new self(); return self::$instance; }
    public function __construct() { register_activation_hook( __FILE__, [ $this, 'activate' ] ); add_action( 'plugins_loaded', [ $this, 'init' ], 20 ); }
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