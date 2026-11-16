<?php
/**
 * @var array $listing Current listing (listing-detail.php's scope).
 * Single-marker Mapbox map, initialized by assets/js/seamlessidx.js's
 * initListingMap() from this element's data-lat/data-lng. See
 * includes/class-map-styles.php's docblock for why Mapbox (not the hosted
 * site's Google Maps Embed iframe, which needs a referrer-restricted key
 * this plugin's arbitrary client domains can't satisfy).
 */
namespace SeamlessIDX;

if ( ! defined( 'ABSPATH' ) ) exit;

$lat = $listing['coordinates']['lat'] ?? null;
$lng = $listing['coordinates']['lng'] ?? null;

if ( ! $lat || ! $lng ) {
	return;
}
?>
<div class="seamlessidx-block">
	<h2 class="seamlessidx-block-heading"><?php esc_html_e( 'Location', 'seamlessidx' ); ?></h2>
	<p class="seamlessidx-block-subheading">
		<?php echo esc_html( ( $listing['address']['street'] ?? '' ) . ', ' . ( $listing['address']['city'] ?? '' ) . ', ' . ( $listing['address']['state'] ?? '' ) . ' ' . ( $listing['address']['zip'] ?? '' ) ); ?>
	</p>
	<div
		id="seamlessidx-listing-map"
		class="seamlessidx-map seamlessidx-map-listing"
		data-lat="<?php echo esc_attr( $lat ); ?>"
		data-lng="<?php echo esc_attr( $lng ); ?>"
	></div>
</div>
