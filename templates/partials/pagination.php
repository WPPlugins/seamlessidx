<?php
/**
 * @var array $template_vars {page, has_more, args, ...}
 * Progressive-enhancement only in spirit — plain links, no JS required,
 * so pagination works and is crawlable even with JS disabled.
 * Namespaced — see search-results.php's docblock for why bare
 * Rewrite::/Render:: calls below need this.
 */
namespace SeamlessIDX;

if ( ! defined( 'ABSPATH' ) ) exit;

$page     = $template_vars['page'];
$has_more = $template_vars['has_more'];
$args     = $template_vars['args'];

if ( $page <= 1 && ! $has_more ) {
	return;
}

// Map API arg names back to the plugin's own $_GET query var names (see
// Render::build_search_args()) so a "next"/"previous" link preserves the
// current filters.
$query_args = [
	'q'                  => $args['q'] ?? null,
	'city'               => $args['city'] ?? null,
	'min_price'          => $args['minPrice'] ?? null,
	'max_price'          => $args['maxPrice'] ?? null,
	'beds'               => $args['minBeds'] ?? null,
	'baths'              => $args['minBaths'] ?? null,
	'open_house'         => isset( $args['openHouse'] ) ? '1' : null,
	'virtual_tour'       => isset( $args['virtualTour'] ) ? '1' : null,
	'max_payment'        => $args['maxPayment'] ?? null,
	'down'               => $args['down'] ?? null,
	'rate'               => $args['rate'] ?? null,
	'status'             => $args['status'] ?? null,
	'min_year_built'     => $args['minYearBuilt'] ?? null,
	'max_days_on_market' => $args['maxDaysOnMarket'] ?? null,
	'pool'               => $args['pool'] ?? null,
	'garage'             => $args['garage'] ?? null,
];
$query_args = array_filter( $query_args, static fn( $v ) => $v !== null );

if ( ! empty( $args['propertyType'] ) ) {
	$query_args['type'] = explode( ',', $args['propertyType'] );
}

// On a city page, page 2+ stays on the city page (/homes/city/orlando/?sidx_page=2)
// rather than turning into a city filter on the general search page, so each
// page has its own URL and canonical (Seo::meta_tags()).
$seamlessidx_page_url = static function ( $n ) use ( $query_args, $city_context, $area_context ) {
	if ( ! empty( $area_context['city']['slug'] ) ) {
		$base = Rewrite::area_url( $area_context['city']['slug'], $area_context['slug'] );
		return $n > 1 ? add_query_arg( 'sidx_page', $n, $base ) : $base;
	}
	if ( ! empty( $city_context['slug'] ) ) {
		$rest = $query_args;
		unset( $rest['city'] );
		$rest['sidx_page'] = $n > 1 ? $n : null;
		return add_query_arg( array_filter( $rest, static fn( $v ) => $v !== null ), Rewrite::city_url( $city_context['slug'] ) );
	}
	return Rewrite::search_url( array_merge( $query_args, $n > 1 ? [ 'sidx_page' => $n ] : [] ) );
};
?>
<nav class="seamlessidx-pagination">
	<?php if ( $page > 1 ) : ?>
		<a href="<?php echo esc_url( $seamlessidx_page_url( $page - 1 ) ); ?>">
			&larr; <?php esc_html_e( 'Previous', 'seamlessidx' ); ?>
		</a>
	<?php endif; ?>

	<?php if ( $has_more ) : ?>
		<a href="<?php echo esc_url( $seamlessidx_page_url( $page + 1 ) ); ?>">
			<?php esc_html_e( 'Next', 'seamlessidx' ); ?> &rarr;
		</a>
	<?php endif; ?>
</nav>
