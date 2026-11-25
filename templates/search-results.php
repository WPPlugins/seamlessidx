<?php
/**
 * @var array $template_vars {brand, listings, page, has_more, args, city_context?, area_context?}
 * $area_context is the /api/v1/areas/{city}/{area} payload when
 * Render::maybe_render_area() rendered this (a community or price range).
 * Included via Render::render_template() — see class-render.php.
 * $city_context ({city,state,slug,count}) is only present when
 * Render::maybe_render_city() rendered this — see that method's docblock.
 *
 * Namespaced like the rest of the plugin (not the WP convention for plain
 * template files) — include() resolves bare class names against the
 * FILE's own namespace, not the includer's, so Rewrite::/Render:: calls
 * below would otherwise fail with "Class not found" despite being
 * included from inside SeamlessIDX\Render.
 */
namespace SeamlessIDX;

if ( ! defined( 'ABSPATH' ) ) exit;

$brand        = $template_vars['brand'];
$listings     = $template_vars['listings'];
$args         = $template_vars['args'];
$city_context = $template_vars['city_context'] ?? null;
$area_context = $template_vars['area_context'] ?? null;

if ( $area_context ) {
	$heading = Seo::area_heading( $area_context );
} elseif ( $city_context ) {
	/* translators: 1: city name, 2: state abbreviation */
	$heading = sprintf( __( 'Homes for Sale in %1$s, %2$s', 'seamlessidx' ), $city_context['city'], $city_context['state'] );
} elseif ( ! empty( $args['q'] ) ) {
	/* translators: %s: the visitor's search text */
	$heading = sprintf( __( 'Results for "%s"', 'seamlessidx' ), $args['q'] );
} else {
	$heading = __( 'Property Search', 'seamlessidx' );
}

$count = count( $listings );
// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Read-only search parameter.
$view  = ( isset( $_GET['view'] ) && $_GET['view'] === 'grid' ) ? 'grid' : 'map';

// Map pin payload — only the fields the client-side Mapbox renderer needs
// (see assets/js/seamlessidx.js's initSearchMap()). Coordinates come from
// the same Listing objects the cards below render; a listing without them
// (shouldn't happen given the API's own contract, but defensive) just isn't
// plotted rather than breaking the map.
$map_points = [];
foreach ( $listings as $l ) {
	if ( empty( $l['coordinates']['lat'] ) || empty( $l['coordinates']['lng'] ) ) {
		continue;
	}
	$map_points[] = [
		'lat'    => (float) $l['coordinates']['lat'],
		'lng'    => (float) $l['coordinates']['lng'],
		'pin'    => Render::format_price_pin( $l['listPrice'] ),
		'price'  => Render::format_price( $l['listPrice'] ),
		'status' => $l['status'] ?? '',
		'url'    => Rewrite::listing_url( Render::build_listing_slug( $l ) ),
		'street' => $l['address']['street'] ?? '',
		'photo'  => $l['photos'][0]['url'] ?? '',
		'beds'   => $l['beds'] ?? 0,
		'baths'  => Render::baths_label( $l['baths'] ?? 0, $l['halfBaths'] ?? 0 ),
		'sqft'   => isset( $l['sqft'] ) ? number_format_i18n( $l['sqft'] ) : '',
	];
}
?>
<div class="seamlessidx seamlessidx-search">
	<div class="seamlessidx-results-header-wrap">
		<div class="seamlessidx-container seamlessidx-results-header">
			<h1 class="seamlessidx-heading"><?php echo esc_html( $heading ); ?></h1>
			<div class="seamlessidx-header-actions">
				<p class="seamlessidx-count">
					<?php
					echo esc_html(
						sprintf(
							/* translators: %d: number of listings shown */
							_n( '%d listing', '%d listings', $count, 'seamlessidx' ),
							$count
						)
					);
					?>
				</p>
				<button type="button" class="seamlessidx-save-search-trigger" data-save-search-open>
					<?php Icons::the( 'bell', 15 ); ?>
					<?php esc_html_e( 'Save Search', 'seamlessidx' ); ?>
				</button>
			</div>
			<?php if ( $area_context ) : ?>
				<p class="seamlessidx-city-intro">
					<?php
					echo esc_html( Seo::area_summary( $area_context ) );
					$seamlessidx_city_link = Render::city_page_url( $area_context['city']['city'] ?? '', $area_context['city']['state'] ?? '' );
					if ( $seamlessidx_city_link ) {
						echo ' <a href="' . esc_url( $seamlessidx_city_link ) . '">' . esc_html( sprintf(
							/* translators: %s: city name */
							__( 'See all homes in %s', 'seamlessidx' ),
							$area_context['city']['name'] ?? ''
						) ) . '</a>';
					}
					?>
				</p>
			<?php endif; ?>
			<?php if ( $city_context ) : ?>
				<?php
				// A line of real, current numbers for this city, so each city page
				// says something of its own beyond a heading and a grid (thin,
				// near-identical city pages don't rank).
				$seamlessidx_city_total = (int) ( $city_context['count'] ?? 0 );
				$seamlessidx_city_min   = (int) ( $city_context['minPrice'] ?? 0 );
				$seamlessidx_city_max   = (int) ( $city_context['maxPrice'] ?? 0 );
				// The agent's own approved intro for this city (1.11.0), from
				// /api/v1/areas: plain-text paragraphs, above the live numbers.
				$seamlessidx_area_city = Render::areas_for_city( $city_context['city'] ?? '', $city_context['state'] ?? '' );
				$seamlessidx_agent_intro = ( is_array( $seamlessidx_area_city ) && ! empty( $seamlessidx_area_city['intro'] ) && is_array( $seamlessidx_area_city['intro'] ) ) ? $seamlessidx_area_city['intro'] : [];
				?>
				<?php if ( $seamlessidx_agent_intro ) : ?>
					<div class="seamlessidx-agent-intro">
						<?php foreach ( array_slice( $seamlessidx_agent_intro, 0, 6 ) as $seamlessidx_intro_paragraph ) : ?>
							<?php if ( is_string( $seamlessidx_intro_paragraph ) && '' !== trim( $seamlessidx_intro_paragraph ) ) : ?>
								<p><?php echo esc_html( $seamlessidx_intro_paragraph ); ?></p>
							<?php endif; ?>
						<?php endforeach; ?>
					</div>
				<?php endif; ?>
				<p class="seamlessidx-city-intro">
					<?php
					echo esc_html( sprintf(
						/* translators: 1: city, 2: state abbreviation */
						__( 'Browse homes for sale in %1$s, %2$s, updated live from the MLS.', 'seamlessidx' ),
						$city_context['city'],
						$city_context['state'] ?? ''
					) );
					if ( $seamlessidx_city_total > 0 ) {
						echo ' ';
						if ( $seamlessidx_city_min > 0 && $seamlessidx_city_max > $seamlessidx_city_min ) {
							echo esc_html( sprintf(
								/* translators: 1: number of homes, 2: lowest price, 3: highest price */
								_n( '%1$d home is listed right now, from %2$s to %3$s.', '%1$d homes are listed right now, from %2$s to %3$s.', $seamlessidx_city_total, 'seamlessidx' ),
								$seamlessidx_city_total,
								Render::format_price( $seamlessidx_city_min ),
								Render::format_price( $seamlessidx_city_max )
							) );
						} else {
							echo esc_html( sprintf(
								/* translators: %d: number of homes */
								_n( '%d home is listed right now.', '%d homes are listed right now.', $seamlessidx_city_total, 'seamlessidx' ),
								$seamlessidx_city_total
							) );
						}
					}
					?>
				</p>
			<?php endif; ?>
		</div>
	</div>

	<?php include SEAMLESSIDX_PATH . 'templates/partials/search-bar.php'; ?>

	<div class="seamlessidx-container">
		<?php if ( $map_points && $view !== 'grid' ) : ?>
			<div class="seamlessidx-map-wrap">
				<div
					id="seamlessidx-search-map"
					class="seamlessidx-map"
					data-points="<?php echo esc_attr( wp_json_encode( $map_points ) ); ?>"
				></div>
			</div>
		<?php endif; ?>

		<div class="seamlessidx-results">
			<?php if ( empty( $listings ) ) : ?>
				<div class="seamlessidx-empty">
					<p class="seamlessidx-empty-title"><?php esc_html_e( 'No listings match your search.', 'seamlessidx' ); ?></p>
					<p class="seamlessidx-empty-hint"><?php esc_html_e( 'Try adjusting your filters.', 'seamlessidx' ); ?></p>
				</div>
			<?php else : ?>
				<div class="seamlessidx-grid">
					<?php foreach ( array_values( $listings ) as $seamlessidx_card_index => $listing ) : ?>
						<?php include SEAMLESSIDX_PATH . 'templates/partials/listing-card.php'; ?>
					<?php endforeach; ?>
				</div>
			<?php endif; ?>
		</div>

		<?php include SEAMLESSIDX_PATH . 'templates/partials/pagination.php'; ?>

		<?php include SEAMLESSIDX_PATH . 'templates/partials/area-links.php'; ?>

		<?php include SEAMLESSIDX_PATH . 'templates/partials/area-faq.php'; ?>

		<?php include SEAMLESSIDX_PATH . 'templates/partials/browse-by-area.php'; ?>

		<?php include SEAMLESSIDX_PATH . 'templates/partials/listing-terms-link.php'; ?>
	</div>
</div>

<?php include SEAMLESSIDX_PATH . 'templates/partials/save-login-modal.php'; ?>
<?php include SEAMLESSIDX_PATH . 'templates/partials/save-search-modal.php'; ?>
