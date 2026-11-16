<?php
namespace SeamlessIDX;

if ( ! defined( 'ABSPATH' ) ) exit;

/**
 * Handles the "Show AI insights" button (templates/partials/ai-insights.php)
 * via admin-ajax.php, so the browser never sees the client's API key.
 *
 * Insights load only on the buyer's click, which is how MLS Grid's AI Use
 * Addendum permits AI use of listing data, and the hosted site works the same
 * way. The API enforces the plan gate and the AI kill switch on every request.
 *
 * Both handlers check a nonce (NONCE_ACTION, passed to the script as
 * SeamlessIDXData.aiNonce). They're public: visitors aren't logged in, so
 * there's no capability to check.
 */
class AiInsights {

	const NONCE_ACTION = 'seamlessidx_ai';

	const ASK_LIMIT = 30; // questions per visitor per 10 minutes

	public function init() {
		add_action( 'wp_ajax_seamlessidx_ai_insights', [ __CLASS__, 'handle' ] );
		add_action( 'wp_ajax_nopriv_seamlessidx_ai_insights', [ __CLASS__, 'handle' ] );
		add_action( 'wp_ajax_seamlessidx_ask_ai', [ __CLASS__, 'handle_ask' ] );
		add_action( 'wp_ajax_nopriv_seamlessidx_ask_ai', [ __CLASS__, 'handle_ask' ] );
	}

	public static function handle() {
		check_ajax_referer( self::NONCE_ACTION, 'nonce' );

		$mls_id = isset( $_POST['mls_id'] ) ? sanitize_text_field( wp_unslash( $_POST['mls_id'] ) ) : '';
		if ( ! $mls_id ) {
			wp_send_json_error( null, 400 );
		}

		$result = ApiClient::get_ai_insights( $mls_id );
		if ( ! $result ) {
			wp_send_json_error( null, 503 );
		}

		$bullets = array_values( array_filter( array_map(
			static function ( $line ) {
				return trim( preg_replace( '/^[-*]\s*/', '', $line ) );
			},
			explode( "\n", $result['insights'] )
		) ) );
		if ( ! $bullets ) {
			wp_send_json_error( null, 503 );
		}

		wp_send_json_success( [ 'bullets' => $bullets ] );
	}

	/**
	 * "Ask AI about this home". The buyer's browser keeps the conversation and
	 * sends it with each question; nothing is stored here. All of a site's
	 * visitors share one API rate limit, so each visitor also gets their own.
	 */
	public static function handle_ask() {
		check_ajax_referer( self::NONCE_ACTION, 'nonce' );

		$mls_id = isset( $_POST['mls_id'] ) ? sanitize_text_field( wp_unslash( $_POST['mls_id'] ) ) : '';
		// phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- JSON; clean_turns() sanitizes each message.
		$turns  = self::clean_turns( isset( $_POST['messages'] ) ? json_decode( wp_unslash( $_POST['messages'] ), true ) : null );
		if ( ! $mls_id || ! $turns ) {
			wp_send_json_error( [ 'message' => __( 'Ask a question about this home.', 'seamlessidx' ) ], 400 );
		}

		$limit_key = 'seamlessidx_ask_' . md5( isset( $_SERVER['REMOTE_ADDR'] ) ? sanitize_text_field( wp_unslash( $_SERVER['REMOTE_ADDR'] ) ) : '' );
		$asked     = (int) get_transient( $limit_key );
		if ( $asked >= self::ASK_LIMIT ) {
			wp_send_json_error( [ 'message' => __( 'That\'s a lot of questions! Please try again in a few minutes.', 'seamlessidx' ) ], 429 );
		}
		set_transient( $limit_key, $asked + 1, 10 * MINUTE_IN_SECONDS );

		$answer = ApiClient::ask_ai( $mls_id, $turns );
		if ( ! $answer ) {
			wp_send_json_error( [ 'message' => __( 'The assistant isn\'t available right now.', 'seamlessidx' ) ], 503 );
		}
		wp_send_json_success( [ 'answer' => $answer ] );
	}

	/** The API's own rules: at most 10 turns of 500 characters, ending with the buyer. */
	private static function clean_turns( $messages ) {
		if ( ! is_array( $messages ) ) {
			return null;
		}
		$turns = [];
		foreach ( array_slice( $messages, -10 ) as $message ) {
			$role    = $message['role'] ?? '';
			$content = is_string( $message['content'] ?? null ) ? trim( sanitize_textarea_field( $message['content'] ) ) : '';
			if ( ! in_array( $role, [ 'user', 'assistant' ], true ) || '' === $content ) {
				return null;
			}
			$turns[] = [ 'role' => $role, 'content' => mb_substr( $content, 0, 500 ) ];
		}
		return $turns && 'user' === end( $turns )['role'] ? $turns : null;
	}
}
