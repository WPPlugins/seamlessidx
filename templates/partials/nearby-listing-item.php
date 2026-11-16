<?php
/**
 * @var array $nearby_listing A nearby listing (foreach scope in listing-detail.php).
 * Compact horizontal row — mirrors NearbyListings.tsx's own card, which is
 * deliberately smaller/denser than the main search grid's listing-card.php.
 * Named $nearby_listing rather than $listing so this loop can't shadow the
 * outer $listing that listing-detail.php still needs after this include —
 * see that file's own comment on the foreach line.
 * Namespaced — see search-results.php's docblock for why bare
 * Rewrite::/Render:: calls below need this.
 */
namespace SeamlessIDX;

if ( ! defined( 'ABSPATH' ) ) exit;

$photo = $nearby_listing['photos'][0]['url'] ?? '';
$url   = Rewrite::listing_url( Render::build_listing_slug( $nearby_listing ) );
?>
<a class="seamlessidx-nearby-item" href="<?php echo esc_url( $url ); ?>">
	<?php if ( $photo ) : ?>
		<img class="seamlessidx-nearby-photo" src="<?php echo esc_url( $photo ); ?>" alt="<?php echo esc_attr( $nearby_listing['address']['street'] ?? '' ); ?>" loading="lazy" />
	<?php endif; ?>
	<div class="seamlessidx-nearby-info">
		<p class="seamlessidx-nearby-price"><?php echo esc_html( Render::format_price( $nearby_listing['listPrice'] ) ); ?></p>
		<p class="seamlessidx-nearby-street"><?php echo esc_html( $nearby_listing['address']['street'] ?? '' ); ?></p>
		<p class="seamlessidx-nearby-city"><?php echo esc_html( ( $nearby_listing['address']['city'] ?? '' ) . ', ' . ( $nearby_listing['address']['state'] ?? '' ) ); ?></p>
		<div class="seamlessidx-nearby-stats">
			<span><?php Icons::the( 'bed', 12 ); ?><?php echo esc_html( $nearby_listing['beds'] ?? '' ); ?></span>
			<span><?php Icons::the( 'bath', 12 ); ?><?php echo esc_html( Render::baths_label( $nearby_listing['baths'] ?? 0, $nearby_listing['halfBaths'] ?? 0 ) ); ?></span>
			<span><?php Icons::the( 'maximize-2', 12 ); ?><?php echo esc_html( number_format_i18n( $nearby_listing['sqft'] ?? 0 ) ); ?></span>
		</div>
	</div>
</a>
