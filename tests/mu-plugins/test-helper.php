<?php
// Test harness only, never part of a plugin: lets the test script look inside the throwaway site.
add_action( 'rest_api_init', function () {
	register_rest_route( 'mstest/v1', '/state', array(
		'methods'             => 'GET',
		'permission_callback' => '__return_true',
		'callback'            => function () {
			global $wpdb;
			$users = array_map( function ( $u ) { return array( 'id' => $u->ID, 'login' => $u->user_login, 'roles' => array_values( $u->roles ) ); }, get_users() );
			$orders = array();
			if ( function_exists( 'wc_get_orders' ) ) {
				foreach ( wc_get_orders( array( 'limit' => 20, 'status' => 'any' ) ) as $o ) {
					$orders[] = array( 'id' => $o->get_id(), 'status' => $o->get_status() );
				}
			}
			$products = array();
			foreach ( get_posts( array( 'post_type' => 'product', 'post_status' => 'any', 'numberposts' => 50 ) ) as $p ) {
				$products[] = array( 'id' => $p->ID, 'title' => $p->post_title, 'status' => $p->post_status, 'stores' => wp_get_object_terms( $p->ID, 'max_store', array( 'fields' => 'slugs' ) ) );
			}
			$stores = array();
			$terms  = get_terms( array( 'taxonomy' => 'max_store', 'hide_empty' => false ) );
			foreach ( is_array( $terms ) ? $terms : array() as $t ) {
				$stores[] = array( 'id' => $t->term_id, 'slug' => $t->slug, 'name' => $t->name, 'status' => get_term_meta( $t->term_id, 'store_status', true ), 'stripe' => get_term_meta( $t->term_id, 'stripe_user_id', true ) );
			}
			$inv   = $wpdb->get_results( "SELECT store_id, product_id, custom_price, custom_stock FROM {$wpdb->prefix}max_store_inventory", ARRAY_A );
			$posts = array_map( function ( $p ) { return array( 'id' => $p->ID, 'title' => $p->post_title, 'status' => $p->post_status ); }, get_posts( array( 'post_type' => 'post', 'post_status' => 'any', 'numberposts' => 20 ) ) );
			$hpos  = class_exists( 'Automattic\WooCommerce\Utilities\OrderUtil' ) ? \Automattic\WooCommerce\Utilities\OrderUtil::custom_orders_table_usage_is_enabled() : null;
			$pages = array_map( function ( $p ) { return $p->post_name; }, get_posts( array( 'post_type' => 'page', 'numberposts' => 20 ) ) );
			return compact( 'users', 'orders', 'products', 'stores', 'inv', 'posts', 'hpos', 'pages' );
		},
	) );
} );

// Test-only write routes: make a user, a product that belongs to no store, and an order tagged to a store (or to none).
add_action( 'rest_api_init', function () {
	register_rest_route( 'mstest/v1', '/make-user', array(
		'methods'             => 'POST',
		'permission_callback' => '__return_true',
		'callback'            => function ( $r ) {
			$id = wp_insert_user( array( 'user_login' => $r['login'], 'user_pass' => wp_generate_password(), 'user_email' => $r['login'] . '@example.org', 'role' => $r['role'] ) );
			if ( is_wp_error( $id ) ) { return array( 'error' => $id->get_error_message() ); }
			if ( ! empty( $r['post'] ) ) { wp_insert_post( array( 'post_title' => $r['post'], 'post_content' => 'x', 'post_status' => 'publish', 'post_author' => $id ) ); }
			if ( ! empty( $r['extra_role'] ) ) { ( new WP_User( $id ) )->add_role( $r['extra_role'] ); }
			if ( ! empty( $r['store'] ) ) { wp_set_object_terms( $id, array( (int) $r['store'] ), 'max_store' ); }
			return array( 'id' => $id );
		},
	) );
	register_rest_route( 'mstest/v1', '/make-product', array(
		'methods'             => 'POST',
		'permission_callback' => '__return_true',
		'callback'            => function ( $r ) {
			$p = new WC_Product_Simple();
			$p->set_name( $r['name'] );
			$p->set_regular_price( '10' );
			return array( 'id' => $p->save() );
		},
	) );
	register_rest_route( 'mstest/v1', '/make-order', array(
		'methods'             => 'POST',
		'permission_callback' => '__return_true',
		'callback'            => function ( $r ) {
			$o = wc_create_order();
			$p = wc_get_product( (int) $r['product'] );
			if ( $p ) { $o->add_product( $p, 1 ); }
			$o->calculate_totals();
			$o->set_status( 'processing' );
			$o->save();
			if ( ! empty( $r['store'] ) ) { wp_set_object_terms( $o->get_id(), array( (int) $r['store'] ), 'max_store' ); }
			return array( 'id' => $o->get_id() );
		},
	) );
} );
