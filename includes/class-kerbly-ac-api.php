<?php
/**
 * Talks to the Kerbly scan service.
 *
 * Requests are only made when a logged-in administrator starts a scan from
 * the Tools > Accessibility Check page. Nothing runs in the background.
 *
 * @package KerblyAccessibilityChecker
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Small client for the Kerbly scan API.
 */
class Kerbly_AC_API {

	/**
	 * User agent sent with every request, so the service can identify the plugin.
	 *
	 * @return string
	 */
	private static function user_agent() {
		return 'KerblyAccessibilityChecker/' . KERBLY_AC_VERSION . '; ' . home_url( '/' );
	}

	/**
	 * Turn a failed or unexpected response into a WP_Error with a readable message.
	 *
	 * @param array|WP_Error $response Response from wp_safe_remote_*.
	 * @return array|WP_Error Decoded JSON body, or an error.
	 */
	private static function decode( $response ) {
		if ( is_wp_error( $response ) ) {
			return new WP_Error(
				'kerbly_unreachable',
				__( 'Could not reach the Kerbly service. Please try again in a moment.', 'kerbly-accessibility-checker' )
			);
		}

		$code = (int) wp_remote_retrieve_response_code( $response );
		$data = json_decode( wp_remote_retrieve_body( $response ), true );

		if ( 429 === $code ) {
			return new WP_Error(
				'kerbly_rate_limited',
				__( 'The free scan limit was reached for now. Please try again in about an hour, or scan on the Kerbly website.', 'kerbly-accessibility-checker' )
			);
		}

		if ( $code < 200 || $code >= 300 || ! is_array( $data ) ) {
			$message = ( is_array( $data ) && ! empty( $data['error'] ) && is_string( $data['error'] ) )
				? $data['error']
				: __( 'The Kerbly service returned an unexpected answer.', 'kerbly-accessibility-checker' );
			return new WP_Error( 'kerbly_bad_response', sanitize_text_field( $message ) );
		}

		return $data;
	}

	/**
	 * Start a scan of one page.
	 *
	 * @param string $url Page address (already checked to belong to this site).
	 * @return string|WP_Error Scan id, or an error.
	 */
	public static function start_scan( $url ) {
		$response = wp_safe_remote_post(
			KERBLY_AC_SERVICE_URL . 'api/scan',
			array(
				'timeout'    => 20,
				'user-agent' => self::user_agent(),
				'headers'    => array( 'Content-Type' => 'application/json' ),
				'body'       => wp_json_encode(
					array(
						'url'    => $url,
						'source' => 'wordpress-plugin',
					)
				),
			)
		);

		$data = self::decode( $response );
		if ( is_wp_error( $data ) ) {
			return $data;
		}

		if ( empty( $data['scanId'] ) || ! self::is_valid_id( $data['scanId'] ) ) {
			return new WP_Error( 'kerbly_bad_response', __( 'The Kerbly service returned an unexpected answer.', 'kerbly-accessibility-checker' ) );
		}

		return $data['scanId'];
	}

	/**
	 * Fetch the status and (when finished) the result of a scan.
	 *
	 * @param string $scan_id Scan id returned by start_scan().
	 * @return array|WP_Error Clean, trimmed result, or an error.
	 */
	public static function get_scan( $scan_id ) {
		if ( ! self::is_valid_id( $scan_id ) ) {
			return new WP_Error( 'kerbly_bad_id', __( 'Invalid scan id.', 'kerbly-accessibility-checker' ) );
		}

		$response = wp_safe_remote_get(
			KERBLY_AC_SERVICE_URL . 'api/scan/' . rawurlencode( $scan_id ),
			array(
				'timeout'    => 20,
				'user-agent' => self::user_agent(),
			)
		);

		$data = self::decode( $response );
		if ( is_wp_error( $data ) ) {
			return $data;
		}

		$status = isset( $data['status'] ) ? sanitize_text_field( (string) $data['status'] ) : 'PENDING';

		$result = array(
			'id'            => $scan_id,
			'status'        => $status,
			'score'         => isset( $data['score'] ) && is_numeric( $data['score'] ) ? (int) $data['score'] : null,
			'pagesScanned'  => isset( $data['pagesScanned'] ) ? (int) $data['pagesScanned'] : 0,
			'error'         => ! empty( $data['errorMessage'] ) ? sanitize_text_field( (string) $data['errorMessage'] ) : '',
			'totalIssues'   => isset( $data['totalIssueCount'] ) ? (int) $data['totalIssueCount'] : 0,
			'counts'        => array(
				'CRITICAL' => 0,
				'SERIOUS'  => 0,
				'MODERATE' => 0,
				'MINOR'    => 0,
			),
			'issues'        => array(),
			'reportUrl'     => KERBLY_AC_SERVICE_URL . 'scan/' . rawurlencode( $scan_id ),
		);

		if ( isset( $data['countsByImpact'] ) && is_array( $data['countsByImpact'] ) ) {
			foreach ( $result['counts'] as $impact => $unused ) {
				if ( isset( $data['countsByImpact'][ $impact ] ) ) {
					$result['counts'][ $impact ] = (int) $data['countsByImpact'][ $impact ];
				}
			}
		}

		if ( isset( $data['issues'] ) && is_array( $data['issues'] ) ) {
			foreach ( array_slice( $data['issues'], 0, 5 ) as $issue ) {
				if ( ! is_array( $issue ) ) {
					continue;
				}
				$result['issues'][] = array(
					'title'    => isset( $issue['help'] ) ? sanitize_text_field( (string) $issue['help'] ) : '',
					'impact'   => isset( $issue['impact'] ) ? sanitize_text_field( (string) $issue['impact'] ) : '',
					'plain'    => isset( $issue['plainLanguage'] ) ? sanitize_text_field( (string) $issue['plainLanguage'] ) : '',
					'elements' => isset( $issue['nodeCount'] ) ? (int) $issue['nodeCount'] : 0,
				);
			}
		}

		return $result;
	}

	/**
	 * Scan ids are generated by the service; accept only that shape.
	 *
	 * @param mixed $id Value to check.
	 * @return bool
	 */
	public static function is_valid_id( $id ) {
		return is_string( $id ) && 1 === preg_match( '/^[A-Za-z0-9-]{8,64}$/', $id );
	}
}
