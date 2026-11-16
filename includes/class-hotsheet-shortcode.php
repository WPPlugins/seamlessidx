<?php
namespace SeamlessIDX;

if ( ! defined( 'ABSPATH' ) ) exit;

/**
 * [seamlessidx_hotsheet id="…"] — one of the client's hotsheets, rendered in
 * the page's own HTML (1.9.0). The iframe/widget embed loads its homes from
 * seamlessidx.com/embed, which robots.txt blocks, so search engines never
 * counted them as part of the agent's page; here they're ordinary page
 * content, and each home links to this site's listing page. Same homes,
 * limit and "See all" as the embed (/api/v1/hotsheets/{id}).
 *
 * Attributes: id (required, from Portal → Hotsheets), title="1" to show the
 * hotsheet's name as a heading (off by default — the page usually has its
 * own).
 */
class HotsheetShortcode {

	const TAG = 'seamlessidx_hotsheet';

	/** The MLS co-op disclaimer shown under sold homes, as on hosted hotsheets. */
	const SOLD_DISCLAIMER = 'Properties displayed may be listed or sold by various participants in the MLS.';

	public function init() {
		add_shortcode( self::TAG, [ __CLASS__, 'render' ] );
		add_action( 'wp_enqueue_scripts', [ __CLASS__, 'maybe_enqueue' ] );
	}

	/** Load the stylesheet in <head> on pages that use the shortcode. */
	public static function maybe_enqueue() {
		$post = get_post();
		if ( $post instanceof \WP_Post && has_shortcode( $post->post_content, self::TAG ) && Settings::is_connected() ) {
			Assets::enqueue_base_style();
		}
	}

	/**
	 * @param array|string $atts
	 * @return string
	 */
	public static function render( $atts ) {
		$atts = shortcode_atts( [ 'id' => '', 'title' => '' ], $atts, self::TAG );
		$id   = preg_replace( '/[^A-Za-z0-9_-]/', '', (string) $atts['id'] );

		if ( ! Settings::is_connected() || $id === '' ) {
			return current_user_can( 'edit_posts' )
				? '<p class="seamlessidx-hotsheet-notice">' . esc_html__( 'SeamlessIDX hotsheet: connect the plugin under Settings → SeamlessIDX and copy the shortcode from Portal → Hotsheets.', 'seamlessidx' ) . '</p>'
				: '';
		}

		$data = ApiClient::get_hotsheet( $id );
		if ( ! is_array( $data ) || empty( $data['hotsheet'] ) ) {
			// Not found / not this client's / platform unreachable: nothing for
			// visitors; a hint for editors.
			return current_user_can( 'edit_posts' )
				? '<p class="seamlessidx-hotsheet-notice">' . esc_html__( 'SeamlessIDX hotsheet: this hotsheet couldn\'t be loaded. Check the id in Portal → Hotsheets.', 'seamlessidx' ) . '</p>'
				: '';
		}

		Assets::enqueue_base_style(); // In case the shortcode came from a widget/template, not post content.

		ob_start();
		Render::render_template_public( 'hotsheet', [
			'hotsheet'   => $data['hotsheet'],
			'listings'   => $data['listings'] ?? [],
			'show_title' => ! empty( $atts['title'] ) && $atts['title'] !== '0',
		] );
		return ob_get_clean();
	}
}
