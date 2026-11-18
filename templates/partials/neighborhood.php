<?php
/**
 * Listing page Neighborhood section (1.10.0): nearby places, nearest public
 * schools, FEMA flood zone — from /api/v1/listings/{id}/neighborhood.
 * Rendered into the page itself, so search engines read it with the listing.
 *
 * Expects $listing. Prints nothing if the platform has no data for it.
 *
 * @package SeamlessIDX
 */

namespace SeamlessIDX;

if ( ! defined( 'ABSPATH' ) ) exit;

$seamlessidx_nbhd = ApiClient::get_neighborhood( $listing['mlsId'] ?? '' );
if ( ! is_array( $seamlessidx_nbhd ) ) {
	return;
}
$seamlessidx_nbhd_places  = is_array( $seamlessidx_nbhd['places'] ?? null ) ? $seamlessidx_nbhd['places'] : [];
$seamlessidx_nbhd_schools = is_array( $seamlessidx_nbhd['schools'] ?? null ) ? $seamlessidx_nbhd['schools'] : [];
$seamlessidx_nbhd_flood   = is_array( $seamlessidx_nbhd['flood'] ?? null ) ? $seamlessidx_nbhd['flood'] : null;
// Platform 2026-11-17+: no risk zone found → floodNotMapped (flood stays null).
if ( ! $seamlessidx_nbhd_flood && ! empty( $seamlessidx_nbhd['floodNotMapped'] ) ) {
	$seamlessidx_nbhd_flood = [ 'zone' => '', 'label' => __( 'Not in a FEMA-mapped flood zone', 'seamlessidx' ), 'highRisk' => false ];
}
if ( ! $seamlessidx_nbhd_places && ! $seamlessidx_nbhd_schools && ! $seamlessidx_nbhd_flood ) {
	return;
}

$seamlessidx_nbhd_icons = [
	'grocery'    => 'shopping-cart',
	'coffee'     => 'coffee',
	'restaurant' => 'utensils',
	'park'       => 'trees',
];
$seamlessidx_nbhd_labels = [
	'grocery'    => __( 'Groceries', 'seamlessidx' ),
	'coffee'     => __( 'Coffee', 'seamlessidx' ),
	'restaurant' => __( 'Restaurants', 'seamlessidx' ),
	'park'       => __( 'Parks', 'seamlessidx' ),
];
$seamlessidx_nbhd_levels = [
	'Elementary' => __( 'Elementary', 'seamlessidx' ),
	'Middle'     => __( 'Middle', 'seamlessidx' ),
	'High'       => __( 'High', 'seamlessidx' ),
];
$seamlessidx_nbhd_miles = static function ( $mi ) {
	$mi = (float) $mi;
	/* translators: %s: distance in miles, e.g. 1.2 */
	return $mi < 0.1 ? __( '< 0.1 mi', 'seamlessidx' ) : sprintf( __( '%s mi', 'seamlessidx' ), number_format_i18n( $mi, 1 ) );
};
?>
<div class="seamlessidx-block seamlessidx-neighborhood">
	<h2 class="seamlessidx-block-heading"><?php Icons::the( 'map-pin', 18 ); ?> <?php esc_html_e( 'Neighborhood', 'seamlessidx' ); ?></h2>

	<?php if ( $seamlessidx_nbhd_places ) : ?>
		<h3 class="seamlessidx-nbhd-subheading"><?php esc_html_e( 'Nearby', 'seamlessidx' ); ?></h3>
		<div class="seamlessidx-nbhd-places">
			<?php foreach ( $seamlessidx_nbhd_places as $seamlessidx_group ) : ?>
				<?php
				$seamlessidx_cat = (string) ( $seamlessidx_group['category'] ?? '' );
				$seamlessidx_items = is_array( $seamlessidx_group['places'] ?? null ) ? $seamlessidx_group['places'] : [];
				if ( ! $seamlessidx_items ) continue;
				?>
				<div class="seamlessidx-nbhd-group">
					<p class="seamlessidx-nbhd-group-label"><?php Icons::the( $seamlessidx_nbhd_icons[ $seamlessidx_cat ] ?? 'map-pin', 14 ); ?> <?php echo esc_html( $seamlessidx_nbhd_labels[ $seamlessidx_cat ] ?? ( $seamlessidx_group['label'] ?? '' ) ); ?></p>
					<ul>
						<?php foreach ( $seamlessidx_items as $seamlessidx_place ) : ?>
							<li>
								<span class="seamlessidx-nbhd-name"><?php echo esc_html( $seamlessidx_place['name'] ?? '' ); ?></span>
								<span class="seamlessidx-nbhd-dist"><?php echo esc_html( $seamlessidx_nbhd_miles( $seamlessidx_place['distanceMi'] ?? 0 ) ); ?></span>
							</li>
						<?php endforeach; ?>
					</ul>
				</div>
			<?php endforeach; ?>
		</div>
	<?php endif; ?>

	<?php if ( $seamlessidx_nbhd_schools ) : ?>
		<h3 class="seamlessidx-block-heading seamlessidx-nbhd-heading"><?php Icons::the( 'graduation-cap', 18 ); ?> <?php esc_html_e( 'Nearby Schools', 'seamlessidx' ); ?></h3>
		<div class="seamlessidx-schools-list">
			<?php foreach ( $seamlessidx_nbhd_schools as $seamlessidx_school ) : ?>
				<?php
				$seamlessidx_meta = [ $seamlessidx_nbhd_levels[ $seamlessidx_school['level'] ?? '' ] ?? ( $seamlessidx_school['level'] ?? '' ) ];
				/* translators: %s: grade range, e.g. K–5 */
				if ( ! empty( $seamlessidx_school['grades'] ) ) $seamlessidx_meta[] = sprintf( __( 'Grades %s', 'seamlessidx' ), $seamlessidx_school['grades'] );
				if ( ! empty( $seamlessidx_school['charter'] ) ) $seamlessidx_meta[] = __( 'Charter', 'seamlessidx' );
				if ( ! empty( $seamlessidx_school['district'] ) ) $seamlessidx_meta[] = $seamlessidx_school['district'];
				?>
				<div class="seamlessidx-school-row">
					<div>
						<p class="seamlessidx-school-name"><?php echo esc_html( $seamlessidx_school['name'] ?? '' ); ?></p>
						<p class="seamlessidx-school-meta"><?php echo esc_html( implode( ' · ', array_filter( $seamlessidx_meta ) ) ); ?></p>
					</div>
					<span class="seamlessidx-nbhd-dist"><?php echo esc_html( $seamlessidx_nbhd_miles( $seamlessidx_school['distanceMi'] ?? 0 ) ); ?></span>
				</div>
			<?php endforeach; ?>
		</div>
		<p class="seamlessidx-schools-disclaimer"><?php esc_html_e( 'Nearest public schools by distance, not assigned schools. Check attendance boundaries with the school district. Source: U.S. Dept. of Education (NCES).', 'seamlessidx' ); ?></p>
	<?php endif; ?>

	<?php if ( $seamlessidx_nbhd_flood ) : ?>
		<h3 class="seamlessidx-block-heading seamlessidx-nbhd-heading"><?php Icons::the( 'waves', 18 ); ?> <?php esc_html_e( 'Flood Zone', 'seamlessidx' ); ?></h3>
		<p class="seamlessidx-nbhd-flood">
			<strong class="<?php echo ! empty( $seamlessidx_nbhd_flood['highRisk'] ) ? 'seamlessidx-nbhd-flood-high' : ''; ?>"><?php echo esc_html( $seamlessidx_nbhd_flood['label'] ?? '' ); ?></strong>
			<?php if ( ! empty( $seamlessidx_nbhd_flood['zone'] ) ) : ?>
				<?php /* translators: %s: FEMA flood zone code, e.g. AE */ ?>
				<span> · <?php echo esc_html( sprintf( __( 'FEMA zone %s', 'seamlessidx' ), $seamlessidx_nbhd_flood['zone'] ) ); ?></span>
			<?php endif; ?>
		</p>
		<p class="seamlessidx-schools-disclaimer">
			<?php if ( ! empty( $seamlessidx_nbhd_flood['highRisk'] ) ) esc_html_e( 'Lenders usually require flood insurance in this zone.', 'seamlessidx' ); ?>
			<?php if ( ! empty( $seamlessidx_nbhd_flood['zone'] ) ) : ?>
				<?php esc_html_e( 'From FEMA flood maps for this location.', 'seamlessidx' ); ?>
			<?php else : ?>
				<?php esc_html_e( 'Areas FEMA has not studied can still flood.', 'seamlessidx' ); ?>
			<?php endif; ?>
			<?php esc_html_e( 'Confirm with a flood zone determination before you buy.', 'seamlessidx' ); ?>
		</p>
	<?php endif; ?>

	<?php if ( $seamlessidx_nbhd_places ) : ?>
		<p class="seamlessidx-schools-disclaimer"><?php esc_html_e( 'Places from Mapbox. Distances are straight-line.', 'seamlessidx' ); ?></p>
	<?php endif; ?>
</div>
