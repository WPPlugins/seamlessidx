<?php
/**
 * Links to a city's automatic area pages (communities and price ranges,
 * /api/v1/areas) — on a city page and on each area page. Internal links are
 * how search engines (and buyers) find these pages. Skipped when there are
 * none, e.g. a client still on sample listings or an older platform.
 *
 * Included from search-results.php ($city_context / $area_context in scope).
 */
namespace SeamlessIDX;

if ( ! defined( 'ABSPATH' ) ) exit;

$seamlessidx_groups = [];
if ( ! empty( $area_context['city']['slug'] ) ) {
	$seamlessidx_city      = $area_context['city'];
	$seamlessidx_is_comm   = ( $area_context['kind'] ?? '' ) === 'community';
	$seamlessidx_groups[]  = [
		/* translators: %s: city name */
		'title' => sprintf( $seamlessidx_is_comm ? __( 'Other communities in %s', 'seamlessidx' ) : __( 'Communities in %s', 'seamlessidx' ), $seamlessidx_city['name'] ),
		'items' => $area_context['communities'] ?? [],
		'label' => 'name',
	];
	$seamlessidx_groups[] = [
		/* translators: %s: city name */
		'title' => sprintf( $seamlessidx_is_comm ? __( '%s by price', 'seamlessidx' ) : __( 'Other price ranges in %s', 'seamlessidx' ), $seamlessidx_city['name'] ),
		'items' => $area_context['priceBands'] ?? [],
		'label' => 'label',
	];
	$seamlessidx_city_slug = $seamlessidx_city['slug'];
} elseif ( ! empty( $city_context['city'] ) ) {
	$seamlessidx_entry = Render::areas_for_city( $city_context['city'], $city_context['state'] ?? '' );
	if ( $seamlessidx_entry ) {
		$seamlessidx_groups[] = [
			/* translators: %s: city name */
			'title' => sprintf( __( 'Communities in %s', 'seamlessidx' ), $seamlessidx_entry['name'] ),
			'items' => array_slice( $seamlessidx_entry['communities'] ?? [], 0, 30 ),
			'label' => 'name',
		];
		$seamlessidx_groups[] = [
			/* translators: %s: city name */
			'title' => sprintf( __( '%s by price', 'seamlessidx' ), $seamlessidx_entry['name'] ),
			'items' => $seamlessidx_entry['priceBands'] ?? [],
			'label' => 'label',
		];
		$seamlessidx_city_slug = $seamlessidx_entry['slug'];
	}
}

foreach ( $seamlessidx_groups as $seamlessidx_group ) :
	if ( empty( $seamlessidx_group['items'] ) ) {
		continue;
	}
	?>
	<div class="seamlessidx-browse-area">
		<h2 class="seamlessidx-browse-area-title"><?php echo esc_html( $seamlessidx_group['title'] ); ?></h2>
		<div class="seamlessidx-browse-area-links">
			<?php foreach ( $seamlessidx_group['items'] as $seamlessidx_item ) : ?>
				<?php if ( empty( $seamlessidx_item['slug'] ) ) continue; ?>
				<a class="seamlessidx-browse-area-link" href="<?php echo esc_url( Rewrite::area_url( $seamlessidx_city_slug, $seamlessidx_item['slug'] ) ); ?>">
					<?php echo esc_html( ( $seamlessidx_item[ $seamlessidx_group['label'] ] ?? '' ) . ' (' . (int) ( $seamlessidx_item['count'] ?? 0 ) . ')' ); ?>
				</a>
			<?php endforeach; ?>
		</div>
	</div>
<?php endforeach; ?>
