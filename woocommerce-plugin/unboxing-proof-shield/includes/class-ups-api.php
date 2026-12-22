<?php
/**
 * Shared Central Backend API Client for Unboxing Proof Shield (Zero Demo Data).
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class UPS_Shield_API {

	public static function get_settings() {
		$defaults = array(
			'api_base_url'   => 'https://unboxing-proof-shield.onrender.com',
			'api_key'        => '',
			'brand_color'    => '#0b6b53',
			'slip_text'      => 'Scan before you open. Record your unboxing to protect your refund.',
			'page_text'      => 'Record your unboxing to protect your refund.',
			'notify_email'   => get_option( 'admin_email' ),
			'plan_tier'      => 'free',
			'retention_days' => 7,
		);
		return wp_parse_args( get_option( 'ups_shield_settings', array() ), $defaults );
	}

	private static function request( $method, $path, $body = null ) {
		$settings = self::get_settings();
		$base_url = untrailingslashit( esc_url_raw( $settings['api_base_url'] ) );
		$args     = array(
			'method'  => $method,
			'timeout' => 15,
			'headers' => array(
				'Content-Type'  => 'application/json',
				'X-UPS-API-Key' => sanitize_text_field( $settings['api_key'] ),
			),
		);
		if ( null !== $body ) {
			$args['body'] = wp_json_encode( $body );
		}
		$response = wp_remote_request( $base_url . $path, $args );
		if ( is_wp_error( $response ) ) {
			return $response;
		}
		$code = wp_remote_retrieve_response_code( $response );
		$json = json_decode( wp_remote_retrieve_body( $response ), true );
		if ( $code >= 400 ) {
			$msg = ( is_array( $json ) && ! empty( $json['error'] ) ) ? $json['error'] : ( 'HTTP ' . $code );
			return new WP_Error( 'ups_api_http', $msg );
		}
		return is_array( $json ) ? $json : array();
	}

	/**
	 * Verifies API key & retrieves live store/plan status from the Central Backend.
	 */
	public static function verify_connection() {
		return self::request( 'GET', '/api/stores/verify' );
	}

	/**
	 * Registers a WooCommerce order on the central backend and returns a unique QR token & URL.
	 */
	public static function sync_order( $order ) {
		$items = array();
		foreach ( $order->get_items() as $item ) {
			$items[] = $item->get_name();
		}
		return self::request(
			'POST',
			'/api/webhooks/woocommerce/order-created',
			array(
				'id'              => $order->get_id(),
				'order_number'    => $order->get_order_number(),
				'customer_name'   => trim( $order->get_billing_first_name() . ' ' . $order->get_billing_last_name() ),
				'customer_email'  => $order->get_billing_email(),
				'product_summary' => implode( ', ', array_slice( $items, 0, 3 ) ),
				'total'           => $order->get_total(),
			)
		);
	}

	/**
	 * Fetches live orders & videos stored on the Central Backend for this WooCommerce store.
	 */
	public static function get_orders() {
		return self::request( 'GET', '/api/orders' );
	}

	/**
	 * Syncs branding settings to the Central Backend.
	 */
	public static function push_settings( $settings ) {
		return self::request(
			'PUT',
			'/api/store/settings',
			array(
				'name'       => get_bloginfo( 'name' ),
				'brandColor' => $settings['brand_color'],
				'slipText'   => $settings['slip_text'],
				'pageText'   => $settings['page_text'],
				'ownerEmail' => $settings['notify_email'],
				'domain'     => wp_parse_url( home_url(), PHP_URL_HOST ),
			)
		);
	}

	public static function flag_claim( $remote_order_id, $reason = 'No unboxing proof submitted' ) {
		return self::request(
			'POST',
			'/api/orders/' . rawurlencode( $remote_order_id ) . '/flag',
			array( 'reason' => sanitize_text_field( $reason ) )
		);
	}
}
