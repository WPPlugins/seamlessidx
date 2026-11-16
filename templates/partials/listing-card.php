<?php
/**
 * @var array $listing Single Listing object from the API (foreach scope in search-results.php).
 * Mirrors ListingCard.tsx's markup/structure. Treat every field here as
 * untrusted external input — it's MLS data passed through from the API,
 * not something this plugin generated. Namespaced — see
 * search-results.php's docblock for why bare Rewrite::/Render:: calls
 * below need this.
 *
 * "Stretched link" pattern, not one big wrapping <a> — the save button
 * below is interactive content, and interactive elements can't nest inside
 * an <a> (same reasoning as ListingCard.tsx's own version of this). The
 * invisible full-card <a> handles navigation; the save button sits in
 * normal sibling position with a higher z-index so its clicks land on the
 * button instead of passing through to the link beneath it.
 */
namespace SeamlessIDX;

if ( ! defined( 'ABSPATH' ) ) exit;

$photo  = ! empty( $listing['photos'][0]['url'] ) ? $listing['photos'][0]['url'] : '';
$slug   = Render::build_listing_slug( $listing );
// Hotsheet shortcode options (templates/hotsheet.php): the client's own
// listing-link template, no save button (its login modal only exists on the
// plugin's pages), and the MLS attribution line hotsheets show.
$url    = ! empty( $seamlessidx_card_href ) ? $seamlessidx_card_href : Rewrite::listing_url( $slug );
$status = $listing['status'] ?? '';
?>
<div class="seamlessidx-card">
	<a
		class="seamlessidx-card-linkoverlay"
		href="<?php echo esc_url( $url ); ?>"
		aria-label="<?php echo esc_attr( sprintf(
			/* translators: 1: street address, 2: city */
			__( 'View details for %1$s, %2$s', 'seamlessidx' ),
			$listing['address']['street'],
			$listing['address']['city']
		) ); ?>"
	></a>

	<div class="seamlessidx-card-media">
		<?php if ( $photo ) : ?>
			<img
				class="seamlessidx-card-photo"
				src="<?php echo esc_url( $photo ); ?>"
				alt="<?php echo esc_attr( $listing['address']['street'] ); ?>"
				<?php
				// The first cards are on screen when the page opens, and the first
				// photo is usually the page's largest element (what Google times as
				// Largest Contentful Paint): load those right away, the first one
				// at high priority. Lazy-loading them only delays that paint.
				$seamlessidx_card_pos = isset( $seamlessidx_card_index ) ? (int) $seamlessidx_card_index : 99;
				if ( $seamlessidx_card_pos === 0 ) {
					echo 'fetchpriority="high"';
				} elseif ( $seamlessidx_card_pos >= 4 ) {
					echo 'loading="lazy"';
				}
				?>
			/>
		<?php endif; ?>

		<?php if ( $status ) : ?>
			<span class="seamlessidx-badge seamlessidx-badge-status" style="background-color:<?php echo esc_attr( Render::status_color( $status ) ); ?>">
				<?php echo esc_html( Render::status_label( $status ) ); ?>
			</span>
		<?php endif; ?>

		<?php if ( ! empty( $listing['openHouseBadge'] ) ) : ?>
			<span class="seamlessidx-badge seamlessidx-badge-open-house"><?php echo esc_html( $listing['openHouseBadge'] ); ?></span>
		<?php endif; ?>

		<?php if ( ! empty( $listing['virtualTourLabel'] ) ) : ?>
			<span class="seamlessidx-badge seamlessidx-badge-tour"><?php echo esc_html( $listing['virtualTourLabel'] ); ?></span>
		<?php endif; ?>

		<?php if ( ! empty( $listing['pool'] ) ) : ?>
			<span class="seamlessidx-badge seamlessidx-badge-pool"><?php esc_html_e( 'Pool', 'seamlessidx' ); ?></span>
		<?php endif; ?>

		<?php if ( empty( $seamlessidx_card_no_save ) ) : ?>
		<button
			type="button"
			class="seamlessidx-card-save"
			data-save-trigger
			aria-label="<?php esc_attr_e( 'Save this home', 'seamlessidx' ); ?>"
		><?php Icons::the( 'heart', 16 ); ?></button>
		<?php endif; ?>
	</div>

	<div class="seamlessidx-card-body">
		<?php if ( 'Closed' === $status && ! empty( $listing['soldPrice'] ) ) : ?>
			<p class="seamlessidx-card-price">
				<?php echo esc_html( Render::format_price( $listing['soldPrice'] ) ); ?>
				<span class="seamlessidx-card-price-secondary"><?php echo esc_html( sprintf(
					/* translators: %s: original list price */
					__( 'List %s', 'seamlessidx' ),
					Render::format_price( $listing['listPrice'] )
				) ); ?></span>
			</p>
		<?php else : ?>
			<p class="seamlessidx-card-price"><?php echo esc_html( Render::format_price( $listing['listPrice'] ) ); ?></p>
		<?php endif; ?>

		<?php if ( ! empty( $listing['monthlyPayment'] ) ) : ?>
			<p class="seamlessidx-card-payment">
				<?php
				/* translators: %s: estimated monthly payment, e.g. "$2,500" */
				echo esc_html( sprintf( __( 'Est. %s/mo', 'seamlessidx' ), Render::format_price( $listing['monthlyPayment'] ) ) );
				?>
			</p>
		<?php endif; ?>

		<p class="seamlessidx-card-address">
			<?php Icons::the( 'map-pin', 14, 'seamlessidx-icon-pin' ); ?>
			<span>
				<?php echo esc_html( $listing['address']['street'] . ', ' . $listing['address']['city'] . ', ' . $listing['address']['state'] . ' ' . $listing['address']['zip'] ); ?>
			</span>
		</p>

		<div class="seamlessidx-card-stats">
			<span><?php Icons::the( 'bed', 15 ); ?><?php echo esc_html( $listing['beds'] ); ?> bd</span>
			<span><?php Icons::the( 'bath', 15 ); ?><?php echo esc_html( Render::baths_label( $listing['baths'], $listing['halfBaths'] ?? 0 ) ); ?> ba</span>
			<span><?php Icons::the( 'maximize-2', 15 ); ?><?php echo esc_html( number_format_i18n( $listing['sqft'] ) ); ?> sqft</span>
		</div>

		<p class="seamlessidx-card-footer">
			<?php if ( ! empty( $seamlessidx_card_attribution ) ) : ?>
				<?php
				// IDX rules (MLS Grid Rule 22), as on hosted hotsheets: listing
				// brokerage and listing number with every home.
				$seamlessidx_brokerage = $listing['listingAgent']['brokerage'] ?? '';
				echo esc_html( ( $seamlessidx_brokerage ? sprintf(
					/* translators: %s: listing brokerage */
					__( 'Listed by %s', 'seamlessidx' ),
					$seamlessidx_brokerage
				) . ' · ' : '' ) . 'MLS# ' . Render::mls_number( $listing ) );
				?>
			<?php else : ?>
				<?php echo esc_html( ( $listing['propertyType'] ?? '' ) . ' · MLS ' . Render::mls_number( $listing ) ); ?>
			<?php endif; ?>
		</p>
	</div>
</div>
