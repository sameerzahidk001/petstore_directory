<?php
/**
 * Petstore API client with transient caching.
 *
 * @package PetstoreDirectory
 */

defined( 'ABSPATH' ) || exit;

/**
 * Class Petstore_Directory_API_Client
 */
class Petstore_Directory_API_Client {

	/**
	 * Allowed pet statuses from the Petstore API.
	 *
	 * @return string[]
	 */
	public static function allowed_statuses() {
		return array( 'available', 'pending', 'sold' );
	}

	/**
	 * Fetch pets by status, using a transient cache.
	 *
	 * @param string|null $status Optional status override. Falls back to admin default.
	 * @param bool        $force_refresh Bypass cache when true.
	 * @return array{pets: array, error: string|null, from_cache: bool}
	 */
	public static function get_pets( $status = null, $force_refresh = false ) {
		$settings = Petstore_Directory_Plugin::get_settings();
		$status   = self::sanitize_status( null !== $status ? $status : $settings['default_status'] );
		$cache_key = Petstore_Directory_Plugin::CACHE_PREFIX . md5( $settings['api_base_url'] . '|' . $status );

		if ( ! $force_refresh ) {
			$cached = get_transient( $cache_key );
			if ( false !== $cached && is_array( $cached ) ) {
				return array(
					'pets'       => isset( $cached['pets'] ) && is_array( $cached['pets'] ) ? $cached['pets'] : array(),
					'error'      => isset( $cached['error'] ) ? $cached['error'] : null,
					'from_cache' => true,
				);
			}
		}

		$result = self::request_pets( $settings['api_base_url'], $status );

		$ttl = isset( $settings['cache_ttl'] ) ? absint( $settings['cache_ttl'] ) : Petstore_Directory_Plugin::CACHE_TTL;
		if ( $ttl < MINUTE_IN_SECONDS ) {
			$ttl = MINUTE_IN_SECONDS;
		}

		// Cache successful responses and soft failures so a downed API does not hammer every page view.
		set_transient(
			$cache_key,
			array(
				'pets'  => $result['pets'],
				'error' => $result['error'],
			),
			$result['error'] ? min( $ttl, 5 * MINUTE_IN_SECONDS ) : $ttl
		);

		$result['from_cache'] = false;

		return $result;
	}

	/**
	 * Perform the remote HTTP request and normalize pet rows.
	 *
	 * @param string $base_url API base URL.
	 * @param string $status   Pet status filter.
	 * @return array{pets: array, error: string|null}
	 */
	private static function request_pets( $base_url, $status ) {
		$endpoint = trailingslashit( untrailingslashit( $base_url ) ) . 'pet/findByStatus';
		$url      = add_query_arg( 'status', $status, $endpoint );

		$response = wp_remote_get(
			$url,
			array(
				'timeout' => 12,
				'headers' => array(
					'Accept' => 'application/json',
				),
			)
		);

		if ( is_wp_error( $response ) ) {
			return array(
				'pets'  => array(),
				'error' => sprintf(
					/* translators: %s: error message from wp_remote_get */
					__( 'Unable to reach the Petstore API: %s', 'petstore-directory' ),
					$response->get_error_message()
				),
			);
		}

		$code = wp_remote_retrieve_response_code( $response );
		$body = wp_remote_retrieve_body( $response );

		if ( $code < 200 || $code >= 300 ) {
			return array(
				'pets'  => array(),
				'error' => sprintf(
					/* translators: %d: HTTP status code */
					__( 'Petstore API returned an unexpected status code (%d).', 'petstore-directory' ),
					(int) $code
				),
			);
		}

		$data = json_decode( $body, true );

		if ( ! is_array( $data ) ) {
			return array(
				'pets'  => array(),
				'error' => __( 'Petstore API returned invalid JSON.', 'petstore-directory' ),
			);
		}

		$pets = array();
		foreach ( $data as $item ) {
			if ( ! is_array( $item ) ) {
				continue;
			}
			$pets[] = self::normalize_pet( $item );
		}

		return array(
			'pets'  => $pets,
			'error' => null,
		);
	}

	/**
	 * Map API payload to the fields we render.
	 *
	 * @param array $item Raw pet object.
	 * @return array
	 */
	private static function normalize_pet( array $item ) {
		$category = '';
		if ( isset( $item['category'] ) && is_array( $item['category'] ) && ! empty( $item['category']['name'] ) ) {
			$category = (string) $item['category']['name'];
		}

		$photo = '';
		if ( ! empty( $item['photoUrls'] ) && is_array( $item['photoUrls'] ) ) {
			foreach ( $item['photoUrls'] as $candidate ) {
				$normalized = self::normalize_photo_url( $candidate );
				if ( '' !== $normalized ) {
					$photo = $normalized;
					break;
				}
			}
		}

		return array(
			'name'     => isset( $item['name'] ) ? (string) $item['name'] : '',
			'category' => $category,
			'status'   => isset( $item['status'] ) ? (string) $item['status'] : '',
			'photo'    => $photo,
		);
	}

	/**
	 * Accept only usable http(s) photo URLs.
	 *
	 * The public Petstore dataset often stores junk like "kangs url" in photoUrls.
	 *
	 * @param mixed $candidate Raw photo URL candidate.
	 * @return string
	 */
	private static function normalize_photo_url( $candidate ) {
		if ( ! is_string( $candidate ) ) {
			return '';
		}

		$candidate = trim( $candidate );
		if ( '' === $candidate ) {
			return '';
		}

		// Reject obvious non-URLs from the demo dataset.
		if ( ! preg_match( '#^https?://#i', $candidate ) ) {
			return '';
		}

		$url = esc_url_raw( $candidate );
		if ( '' === $url ) {
			return '';
		}

		$host = wp_parse_url( $url, PHP_URL_HOST );
		if ( empty( $host ) ) {
			return '';
		}

		// example.com / example.org are reserved and never serve real pet photos.
		$host = strtolower( (string) $host );
		if ( in_array( $host, array( 'example.com', 'www.example.com', 'example.org', 'www.example.org' ), true ) ) {
			return '';
		}

		return $url;
	}

	/**
	 * Sanitize status against the API enum.
	 *
	 * @param string $status Raw status.
	 * @return string
	 */
	public static function sanitize_status( $status ) {
		$status = sanitize_key( (string) $status );

		if ( ! in_array( $status, self::allowed_statuses(), true ) ) {
			return 'available';
		}

		return $status;
	}

	/**
	 * Sanitize API base URL.
	 *
	 * @param string $url Raw URL.
	 * @return string
	 */
	public static function sanitize_base_url( $url ) {
		$url = esc_url_raw( trim( (string) $url ) );

		if ( '' === $url ) {
			return Petstore_Directory_Plugin::default_settings()['api_base_url'];
		}

		return untrailingslashit( $url );
	}
}
