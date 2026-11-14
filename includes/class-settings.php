<?php
if ( ! defined( 'ABSPATH' ) ) exit;

class Max_Store_Settings {

    public function __construct() {
        add_filter( 'woocommerce_settings_tabs_array', [ $this, 'add_settings_tab' ], 50 );
        add_action( 'woocommerce_settings_tabs_max_store', [ $this, 'settings_tab' ] );
        add_action( 'woocommerce_update_options_max_store', [ $this, 'update_settings' ] );
    }

    public function add_settings_tab( $settings_tabs ) {
        $settings_tabs['max_store'] = __( 'Max Store', 'max-store' );
        return $settings_tabs;
    }

    public function settings_tab() {
        woocommerce_admin_fields( $this->get_settings() );
        
        // Helper for Stripe Redirect URI
        echo '<div style="margin-top:20px; padding:20px; background:#fff; border:1px solid #ccc;">';
        echo '<h3>' . __( 'Stripe Connect Redirect URI', 'max-store' ) . '</h3>';
        echo '<p>' . __( 'Copy this URL and paste it into your Stripe Dashboard > Connect > Settings > Redirects:', 'max-store' ) . '</p>';
        echo '<code>' . admin_url( 'admin-ajax.php?action=max_store_stripe_return' ) . '</code>';
        echo '</div>';
    }

    public function update_settings() {
        woocommerce_update_options( $this->get_settings() );
    }

    public function get_settings() {
        $settings = [
            'section_title' => [
                'name' => __( 'Platform Configuration', 'max-store' ),
                'type' => 'title',
                'desc' => __( 'Settings for the multi-tenant environment.', 'max-store' ),
                'id'   => 'maxstore_section_title'
            ],
            
            // Onboarding
            'onboarding_title' => [ 'name' => __( 'Onboarding', 'max-store' ), 'type' => 'title', 'desc' => '', 'id' => 'maxstore_onboarding_title' ],
            'auto_approve' => [
                'name'    => __( 'Auto-Approve Vendors', 'max-store' ),
                'type'    => 'checkbox',
                'desc'    => __( 'Automatically activate stores upon registration.', 'max-store' ),
                'id'      => 'maxstore_auto_approve',
                'default' => 'no'
            ],

            // Financials
            'financial_title' => [ 'name' => __( 'Stripe Connect', 'max-store' ), 'type' => 'title', 'desc' => __( 'Credentials from your Stripe Dashboard.', 'max-store' ), 'id'   => 'maxstore_financial_title' ],
            
            'stripe_test_mode' => [
                'name'    => __( 'Test Mode', 'max-store' ),
                'type'    => 'checkbox',
                'desc'    => __( 'Enable Stripe Test Mode', 'max-store' ),
                'id'      => 'maxstore_stripe_test_mode',
                'default' => 'yes'
            ],
            
            'stripe_live_client_id' => [ 'name' => __( 'Live Client ID', 'max-store' ), 'type' => 'text', 'id' => 'maxstore_stripe_live_client_id' ],
            'stripe_live_secret_key' => [ 'name' => __( 'Live Secret Key', 'max-store' ), 'type' => 'password', 'id' => 'maxstore_stripe_live_secret_key' ],
            
            'stripe_test_client_id' => [ 'name' => __( 'Test Client ID', 'max-store' ), 'type' => 'text', 'id' => 'maxstore_stripe_test_client_id' ],
            'stripe_test_secret_key' => [ 'name' => __( 'Test Secret Key', 'max-store' ), 'type' => 'password', 'id' => 'maxstore_stripe_test_secret_key' ],

            'default_commission' => [
                'name'    => __( 'Platform Commission (%)', 'max-store' ),
                'type'    => 'number',
                'default' => '10',
                'custom_attributes' => ['min' => 0, 'max' => 100, 'step' => '0.01'],
                'id'      => 'maxstore_default_commission_rate'
            ],

            'section_end' => [ 'type' => 'sectionend', 'id' => 'maxstore_section_end' ]
        ];

        return apply_filters( 'maxstore_settings', $settings );
    }
}
new Max_Store_Settings();