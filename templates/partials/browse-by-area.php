<?php
/**
 * @var array $brand Current brand (search-results.php's scope).
 * "Browse by area" links, mirrors the bottom of the platform's own
 * /listings page — cities come from ApiClient::get_cities(), which derives
 * them from the client's actual inventory rather than a hardcoded list, so
 * every client sees links relevant to their own market. Skipped entirely
 * (not even an empty heading) if the API call fails or the client has no
 * cities yet — same "don't show a dead-end section" reasoning as the
 * hosted site's own CITY_PAGES only listing cities with real listings
 * behind them.
 * Namespaced — see search-results.php's docblock for why bare
 * Rewrite:: calls below need this.
 */
namespace SeamlessIDX;

if ( ! defined( 'ABSPATH' ) ) exit;

$cities_data = ApiClient::get_cities();
// is_array() guard — get_cities() can now also return the
// ApiClient::UNAUTHORIZED sentinel string, and array-accessing a string
// (['cities']) is an illegal-offset warning, not a clean empty(). Same
// "skip this section" outcome either way, per this file's own docblock.
$cities      = is_array( $cities_data ) ? ( $cities_data['cities'] ?? [] ) : [];

if ( empty( $cities ) ) {
	return;
}
?>
<div class="seamlessidx-browse-area">
	<p class="seamlessidx-browse-area-title"><?php esc_html_e( 'Browse by area', 'seamlessidx' ); ?></p>
	<div class="seamlessidx-browse-area-links">
		<?php foreach ( $cities as $c ) : ?>
			<?php if ( empty( $c['slug'] ) || empty( $c['city'] ) ) continue; ?>
			<a class="seamlessidx-browse-area-link" href="<?php echo esc_url( Rewrite::city_url( $c['slug'] ) ); ?>">
				<?php echo esc_html( $c['city'] . ( ! empty( $c['state'] ) ? ', ' . $c['state'] : '' ) ); ?>
			</a>
		<?php endforeach; ?>
	</div>
</div>
