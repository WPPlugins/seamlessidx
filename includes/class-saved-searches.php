<?php
namespace SeamlessIDX;

if ( ! defined( 'ABSPATH' ) ) exit;

/**
 * Handles the "Save This Search" form (see templates/partials/
 * save-search-modal.php) via admin-ajax.php — same pattern as
 * class-leads.php, and for the same reason: the browser never sees the
 * client's SeamlessIDX API key, only WordPress does.
 */
class SavedSearches {

	const NONCE_ACTION = 'seamlessidx_save_search';

	public function init() {
		add_action( 'wp_ajax_seamlessidx_save_search', [ __CLASS__, 'handle' ] );
		add_action( 'wp_ajax_nopriv_seamlessidx_save_search', [ __CLASS__, 'handle' ] );
	}

	public static function handle() {
		check_ajax_referer( self::NONCE_ACTION, 'nonce' );

		if ( ! empty( $_POST['seamlessidx_hp'] ) ) {
			wp_send_json_success(); // Honeypot — pretend success, don't tip off the bot.
		}

		$email = isset( $_POST['email'] ) ? sanitize_email( wp_unslash( $_POST['email'] ) ) : '';
		if ( ! $email || ! is_email( $email ) ) {
			wp_send_json_error( [ 'message' => __( 'A valid email address is required.', 'seamlessidx' ) ], 400 );
		}

		// phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- JSON; each value is sanitized after decoding.
		$filters_json = isset( $_POST['filters'] ) ? wp_unslash( $_POST['filters'] ) : '';
		$filters      = json_decode( $filters_json, true );
		$filters      = is_array( $filters ) ? self::sanitize_filters( $filters ) : [];

		$payload = [
			'email'   => $email,
			'label'   => isset( $_POST['label'] ) ? sanitize_text_field( wp_unslash( $_POST['label'] ) ) : '',
			'filters' => $filters,
		];

		$ok = ApiClient::submit_saved_search( $payload );

		if ( $ok ) {
			wp_send_json_success();
		}
		wp_send_json_error( [ 'message' => __( 'Something went wrong. Please try again.', 'seamlessidx' ) ], 502 );
	}

	/** Sanitizes every text value in the decoded filters and keeps numbers and true/false as they are. */
	private static function sanitize_filters( array $filters ) {
		$clean = [];
		foreach ( $filters as $key => $value ) {
			$key = is_string( $key ) ? sanitize_text_field( $key ) : $key;
			if ( is_array( $value ) ) {
				$clean[ $key ] = self::sanitize_filters( $value );
			} elseif ( is_string( $value ) ) {
				$clean[ $key ] = sanitize_text_field( $value );
			} elseif ( is_int( $value ) || is_float( $value ) || is_bool( $value ) ) {
				$clean[ $key ] = $value;
			}
		}
		return $clean;
	}
}
