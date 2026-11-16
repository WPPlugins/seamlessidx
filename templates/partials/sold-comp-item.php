<?php
/**
 * @var array $nearby_listing A sold comp (foreach scope in listing-detail.php).
 * Mirrors SoldComps.tsx's own card — same compact-row structure as
 * nearby-listing-item.php, but shows sold price (falling back to list
 * price defensively) plus a sold date and a "Sold" badge instead of just
 * the list price. Named $nearby_listing for the same shadowing reason
 * documented in nearby-listing-item.php.
 * Namespaced — see search-results.php's docblock for why bare
 * Rewrite::/Render:: calls below need this.
 */
namespace SeamlessIDX;

if ( ! defined( 'ABSPATH' ) ) exit;

$photo      = $nearby_listing['photos'][0]['url'] ?? '';
$url        = Rewrite::listing_url( Render::build_listing_slug( $nearby_listing ) );
$sold_price = $nearby_listing['soldPrice'] ?? $nearby_listing['listPrice'];
$sold_date  = ! empty( $nearby_listing['soldDate'] )
	? date_i18n( get_option( 'date_format' ), strtotime( $nearby_listing['soldDate'] ) )
	: '';
?>
<a class="seamlessidx-nearby-item" href="<?php echo esc_url( $url ); ?>">
	<div class="seamlessidx-nearby-photo-wrap">
		<?php if ( $photo ) : ?>
			<img class="seamlessidx-nearby-photo" src="<?php echo esc_url( $photo ); ?>" alt="<?php echo esc_attr( $nearby_listing['address']['street'] ?? '' ); ?>" loading="lazy" />
		<?php endif; ?>
		<span class="seamlessidx-nearby-sold-badge"><?php esc_html_e( 'Sold', 'seamlessidx' ); ?></span>
	</div>
	<div class="seamlessidx-nearby-info">
		<p class="seamlessidx-nearby-price">
			<?php echo esc_html( Render::format_price( $sold_price ) ); ?>
			<?php if ( $sold_date ) : ?>
				<span class="seamlessidx-nearby-sold-date"> · <?php echo esc_html( $sold_date ); ?></span>
			<?php endif; ?>
		</p>
		<p class="seamlessidx-nearby-street"><?php echo esc_html( $nearby_listing['address']['street'] ?? '' ); ?></p>
		<p class="seamlessidx-nearby-city"><?php echo esc_html( ( $nearby_listing['address']['city'] ?? '' ) . ', ' . ( $nearby_listing['address']['state'] ?? '' ) ); ?></p>
		<div class="seamlessidx-nearby-stats">
			<span><?php Icons::the( 'bed', 12 ); ?><?php echo esc_html( $nearby_listing['beds'] ?? '' ); ?></span>
			<span><?php Icons::the( 'bath', 12 ); ?><?php echo esc_html( Render::baths_label( $nearby_listing['baths'] ?? 0, $nearby_listing['halfBaths'] ?? 0 ) ); ?></span>
			<span><?php Icons::the( 'maximize-2', 12 ); ?><?php echo esc_html( number_format_i18n( $nearby_listing['sqft'] ?? 0 ) ); ?></span>
		</div>
	</div>
</a>
