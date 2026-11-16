<?php
namespace SeamlessIDX;

if ( ! defined( 'ABSPATH' ) ) exit;

/**
 * Handles the "Ask a Question"/"Schedule a Tour" lead form (see
 * templates/partials/lead-modal.php) via admin-ajax.php — the standard
 * WordPress mechanism for a public-facing (not-logged-in) form action, as
 * opposed to Settings::handle_deactivate_site()'s admin_post.php, which is
 * only ever reached by a logged-in admin.
 *
 * The browser never sees the client's SeamlessIDX API key: it POSTs to this
 * WordPress endpoint, which sanitizes the input and relays it server-to-
 * server via ApiClient::submit_lead(). Exposing the key to client-side JS
 * would let any site visitor read/write this client's SeamlessIDX account
 * data directly, not just submit leads.
 */
class Leads {

	const NONCE_ACTION = 'seamlessidx_lead';

	public function init() {
		add_action( 'wp_ajax_seamlessidx_lead', [ __CLASS__, 'handle' ] );
		add_action( 'wp_ajax_nopriv_seamlessidx_lead', [ __CLASS__, 'handle' ] );
	}

	public static function handle() {
		check_ajax_referer( self::NONCE_ACTION, 'nonce' );

		// Honeypot — a real visitor never sees or fills this field (hidden via
		// CSS, not `type="hidden"`, so basic bots that skip hidden inputs but
		// still fill visible-looking ones don't get a free pass either).
		if ( ! empty( $_POST['seamlessidx_hp'] ) ) {
			wp_send_json_success(); // Pretend success — don't tip off the bot.
		}

		$listing_address = isset( $_POST['listing_address'] ) ? sanitize_text_field( wp_unslash( $_POST['listing_address'] ) ) : '';
		if ( ! $listing_address ) {
			wp_send_json_error( [ 'message' => __( 'Missing listing address.', 'seamlessidx' ) ], 400 );
		}

		$email = isset( $_POST['email'] ) ? sanitize_email( wp_unslash( $_POST['email'] ) ) : '';

		$type = isset( $_POST['type'] ) ? sanitize_key( wp_unslash( $_POST['type'] ) ) : '';

		$payload = [
			'name'            => isset( $_POST['name'] ) ? sanitize_text_field( wp_unslash( $_POST['name'] ) ) : '',
			'email'           => $email,
			'phone'           => isset( $_POST['phone'] ) ? sanitize_text_field( wp_unslash( $_POST['phone'] ) ) : '',
			'message'         => isset( $_POST['message'] ) ? sanitize_textarea_field( wp_unslash( $_POST['message'] ) ) : '',
			'listingAddress'  => $listing_address,
			'listingMlsId'    => isset( $_POST['listing_mls_id'] ) ? sanitize_text_field( wp_unslash( $_POST['listing_mls_id'] ) ) : '',
			'type'            => in_array( $type, [ 'question', 'tour' ], true ) ? $type : 'question',
		];

		$ok = ApiClient::submit_lead( $payload );

		if ( $ok ) {
			wp_send_json_success();
		}
		wp_send_json_error( [ 'message' => __( 'Something went wrong. Please try again.', 'seamlessidx' ) ], 502 );
	}
}
