<?php
if ( ! defined( 'ABSPATH' ) ) exit;

class Max_Store_Stripe_Connect {

    public function __construct() {
        // Handle the return from Stripe
        add_action( 'wp_ajax_max_store_stripe_return', [ $this, 'handle_oauth_return' ] );
        add_action( 'wp_ajax_nopriv_max_store_stripe_return', [ $this, 'handle_oauth_return' ] );
    }

    /**
     * Generate the "Connect with Stripe" Button URL
     */
    public static function get_authorize_url() {
        $is_test = get_option( 'maxstore_stripe_test_mode' ) === 'yes';
        $client_id = $is_test ? get_option( 'maxstore_stripe_test_client_id' ) : get_option( 'maxstore_stripe_live_client_id' );
        
        if ( ! $client_id ) return '#';

        $redirect_uri = admin_url( 'admin-ajax.php?action=max_store_stripe_return' );
        
        // CSRF Protection
        $state = wp_create_nonce( 'max_stripe_connect_' . get_current_user_id() );

        $params = [
            'response_type' => 'code',
            'client_id'     => $client_id,
            'scope'         => 'read_write',
            'redirect_uri'  => $redirect_uri,
            'state'         => $state
        ];

        return 'https://connect.stripe.com/oauth/authorize?' . http_build_query( $params );
    }

    /**
     * Handle the Redirect back from Stripe
     */
    public function handle_oauth_return() {
        if ( ! isset( $_GET['code'], $_GET['state'] ) ) {
            wp_die( 'Invalid Request from Stripe.' );
        }

        $code = sanitize_text_field( $_GET['code'] );
        $state = sanitize_text_field( $_GET['state'] );
        $user_id = get_current_user_id(); // Note: User must be logged in to connect

        if ( ! $user_id || ! wp_verify_nonce( $state, 'max_stripe_connect_' . $user_id ) ) {
            wp_die( 'Security check failed. Please log in to the portal and try again.' );
        }

        $store_id = Max_Store_Helpers::get_current_user_store_id();
        if ( ! $store_id ) wp_die( 'No store found.' );

        // Exchange Code for Access Token
        $response = $this->exchange_code( $code );

        if ( is_wp_error( $response ) ) {
            wp_die( 'Stripe Error: ' . $response->get_error_message() );
        }

        $body = json_decode( wp_remote_retrieve_body( $response ), true );

        if ( isset( $body['error'] ) ) {
            wp_die( 'Stripe API Error: ' . esc_html( $body['error_description'] ) );
        }

        // Success! Save the Account ID.
        $stripe_user_id = sanitize_text_field( $body['stripe_user_id'] );
        update_term_meta( $store_id, 'stripe_user_id', $stripe_user_id );
        
        // Save access token if you need to perform actions on their behalf later
        // update_term_meta( $store_id, 'stripe_access_token', sanitize_text_field( $body['access_token'] ) );

        // Redirect back to Portal
        wp_redirect( home_url( '/store-portal/' ) );
        exit;
    }

    private function exchange_code( $code ) {
        $is_test = get_option( 'maxstore_stripe_test_mode' ) === 'yes';
        $secret_key = $is_test ? get_option( 'maxstore_stripe_test_secret_key' ) : get_option( 'maxstore_stripe_live_secret_key' );

        $body = [
            'client_secret' => $secret_key,
            'code'          => $code,
            'grant_type'    => 'authorization_code'
        ];

        return wp_remote_post( 'https://connect.stripe.com/oauth/token', [
            'body' => $body
        ] );
    }
}
new Max_Store_Stripe_Connect();