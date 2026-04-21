<?php
/**
 * DoorSplit API client.
 *
 * Wraps all DoorSplit REST API calls used by the admin panel.
 * Bearer JWT is read from the encrypted WordPress option each request.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class DoorSplit_API {

	/**
	 * Make an authenticated request to the DoorSplit API.
	 *
	 * @param string $method  HTTP method (GET, POST, PUT, DELETE).
	 * @param string $path    API path (e.g. "/organizations").
	 * @param array  $body    Optional JSON body.
	 * @param array  $query   Optional query parameters.
	 * @return array|WP_Error Decoded JSON response or WP_Error.
	 */
	public static function request( $method, $path, $body = null, $query = array() ) {
		$token = self::get_token();
		if ( empty( $token ) ) {
			return new WP_Error( 'doorsplit_no_token', __( 'Not authenticated. Please sign in via the DoorSplit settings page.', 'doorsplit' ) );
		}

		$url = DOORSPLIT_API_BASE . $path;
		if ( ! empty( $query ) ) {
			$url = add_query_arg( $query, $url );
		}

		$args = array(
			'method'  => strtoupper( $method ),
			'timeout' => 30,
			'headers' => array(
				'Authorization' => 'Bearer ' . $token,
				'Content-Type'  => 'application/json',
				'Accept'        => 'application/json',
			),
		);

		if ( $body !== null && in_array( $args['method'], array( 'POST', 'PUT' ), true ) ) {
			$args['body'] = wp_json_encode( $body );
		}

		$response = wp_remote_request( $url, $args );

		if ( is_wp_error( $response ) ) {
			return $response;
		}

		$code    = wp_remote_retrieve_response_code( $response );
		$decoded = json_decode( wp_remote_retrieve_body( $response ), true );

		if ( $code >= 400 ) {
			$message = isset( $decoded['error'] ) ? $decoded['error'] : __( 'API request failed.', 'doorsplit' );
			return new WP_Error( 'doorsplit_api_error', $message, array( 'status' => $code ) );
		}

		return $decoded;
	}

	/**
	 * Make a public (unauthenticated) request to the DoorSplit API.
	 */
	public static function public_request( $method, $path, $body = null, $query = array() ) {
		$url = DOORSPLIT_API_BASE . $path;
		if ( ! empty( $query ) ) {
			$url = add_query_arg( $query, $url );
		}

		$args = array(
			'method'  => strtoupper( $method ),
			'timeout' => 30,
			'headers' => array(
				'Content-Type' => 'application/json',
				'Accept'       => 'application/json',
			),
		);

		if ( $body !== null && in_array( $args['method'], array( 'POST', 'PUT' ), true ) ) {
			$args['body'] = wp_json_encode( $body );
		}

		$response = wp_remote_request( $url, $args );

		if ( is_wp_error( $response ) ) {
			return $response;
		}

		$code    = wp_remote_retrieve_response_code( $response );
		$decoded = json_decode( wp_remote_retrieve_body( $response ), true );

		if ( $code >= 400 ) {
			$message = isset( $decoded['error'] ) ? $decoded['error'] : __( 'API request failed.', 'doorsplit' );
			return new WP_Error( 'doorsplit_api_error', $message, array( 'status' => $code ) );
		}

		return $decoded;
	}

	/* ------------------------------------------------------------------
	 * Token helpers
	 * ----------------------------------------------------------------*/

	public static function save_token( $token ) {
		update_option( 'doorsplit_access_token', self::encrypt( $token ) );
	}

	public static function get_token() {
		$encrypted = get_option( 'doorsplit_access_token', '' );
		if ( empty( $encrypted ) ) {
			return '';
		}
		return self::decrypt( $encrypted );
	}

	public static function clear_token() {
		delete_option( 'doorsplit_access_token' );
	}

	public static function is_authenticated() {
		return ! empty( self::get_token() );
	}

	/* ------------------------------------------------------------------
	 * Encryption using WordPress salts
	 * ----------------------------------------------------------------*/

	private static function encrypt( $value ) {
		if ( ! function_exists( 'openssl_encrypt' ) ) {
			return base64_encode( $value );
		}

		$key    = self::encryption_key();
		$iv     = openssl_random_pseudo_bytes( 16 );
		$cipher = openssl_encrypt( $value, 'aes-256-cbc', $key, OPENSSL_RAW_DATA, $iv );

		return base64_encode( $iv . $cipher );
	}

	private static function decrypt( $value ) {
		$raw = base64_decode( $value, true );

		if ( ! function_exists( 'openssl_decrypt' ) || $raw === false || strlen( $raw ) < 17 ) {
			return base64_decode( $value );
		}

		$key    = self::encryption_key();
		$iv     = substr( $raw, 0, 16 );
		$cipher = substr( $raw, 16 );

		$plain = openssl_decrypt( $cipher, 'aes-256-cbc', $key, OPENSSL_RAW_DATA, $iv );
		return $plain !== false ? $plain : '';
	}

	private static function encryption_key() {
		return hash( 'sha256', ( defined( 'AUTH_KEY' ) ? AUTH_KEY : 'doorsplit-fallback' ) . 'doorsplit', true );
	}

	/* ------------------------------------------------------------------
	 * Convenience wrappers
	 * ----------------------------------------------------------------*/

	// Organizations
	public static function list_organizations() {
		return self::request( 'GET', '/organizations' );
	}

	public static function get_organization( $org_id ) {
		return self::request( 'GET', '/organizations/' . rawurlencode( $org_id ) );
	}

	public static function create_organization( $data ) {
		return self::request( 'POST', '/organizations', $data );
	}

	public static function update_organization( $org_id, $data ) {
		return self::request( 'PUT', '/organizations/' . rawurlencode( $org_id ), $data );
	}

	// Events
	public static function list_events( $org_id = null ) {
		$query = array();
		if ( $org_id ) {
			$query['org_id'] = $org_id;
		}
		return self::request( 'GET', '/events', null, $query );
	}

	public static function get_event( $event_id ) {
		return self::request( 'GET', '/events/' . rawurlencode( $event_id ) );
	}

	public static function create_event( $data ) {
		return self::request( 'POST', '/events', $data );
	}

	public static function update_event( $event_id, $data ) {
		return self::request( 'PUT', '/events/' . rawurlencode( $event_id ), $data );
	}

	public static function delete_event( $event_id ) {
		return self::request( 'DELETE', '/events/' . rawurlencode( $event_id ) );
	}

	// Widget Configurations
	public static function list_widget_configs( $org_id ) {
		return self::request( 'GET', '/organizations/' . rawurlencode( $org_id ) . '/widget-configs' );
	}

	public static function create_widget_config( $org_id, $data ) {
		return self::request( 'POST', '/organizations/' . rawurlencode( $org_id ) . '/widget-configs', $data );
	}

	public static function update_widget_config( $org_id, $config_id, $data ) {
		return self::request( 'PUT', '/organizations/' . rawurlencode( $org_id ) . '/widget-configs/' . rawurlencode( $config_id ), $data );
	}

	public static function delete_widget_config( $org_id, $config_id ) {
		return self::request( 'DELETE', '/organizations/' . rawurlencode( $org_id ) . '/widget-configs/' . rawurlencode( $config_id ) );
	}

	// User profile
	public static function get_me() {
		return self::request( 'GET', '/users/me' );
	}
}
