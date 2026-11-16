<?php
/**
 * @var array $listing Current listing (listing-detail.php's scope).
 * Mirrors ListingStats.tsx: status/days-on-market, price, address, a 3-col
 * stat grid, CTA buttons that open the lead modal (templates/partials/
 * lead-modal.php), a property snapshot list, and an agent card. Included
 * twice from listing-detail.php (mobile, above the fold; desktop, in the
 * sticky sidebar) — see that file's docblock for why.
 *
 * Save opens a shared login-prompt modal (templates/partials/save-login-modal.php)
 * rather than actually toggling a saved state — a buyer account lives on
 * the client's own SeamlessIDX subdomain, which this page has no session
 * for, so it can never know whether a given anonymous visitor is logged in
 * or already has this listing saved. Same behavior the hosted site itself
 * shows an anonymous visitor (see SaveLoginPromptModal.tsx) — the modal
 * just links out to that subdomain's real login/signup instead of gating
 * on local React state.
 */
namespace SeamlessIDX;

if ( ! defined( 'ABSPATH' ) ) exit;

$status      = $listing['status'] ?? '';
$is_closed   = 'Closed' === $status;
$status_dot = [
	'Active'                => '#22c55e',
	'Pending'               => '#eab308',
	'Closed'                => '#9ca3af',
	'Active Under Contract' => '#f97316',
][ $status ] ?? '#9ca3af';

$stats_display_price = ( $is_closed && ! empty( $listing['soldPrice'] ) ) ? $listing['soldPrice'] : $listing['listPrice'];
$price_per_sqft = ! empty( $listing['sqft'] )
	? Render::format_price( round( $stats_display_price / $listing['sqft'] ) ) . '/sqft'
	: '';

$stats = [
	[ __( 'Beds', 'seamlessidx' ), $listing['beds'] ?? '' ],
	[ __( 'Baths', 'seamlessidx' ), Render::baths_label( $listing['baths'] ?? 0, $listing['halfBaths'] ?? 0 ) ],
	[ __( 'Sq Ft', 'seamlessidx' ), number_format_i18n( $listing['sqft'] ?? 0 ) ],
	[ __( 'Built', 'seamlessidx' ), $listing['yearBuilt'] ?? '' ],
	/* translators: %d: number of garage spaces. */
	[ __( 'Garage', 'seamlessidx' ), empty( $listing['garage'] ) ? __( 'None', 'seamlessidx' ) : sprintf( __( '%d Car', 'seamlessidx' ), $listing['garage'] ) ],
	[ __( 'Pool', 'seamlessidx' ), ! empty( $listing['pool'] ) ? __( 'Yes', 'seamlessidx' ) : __( 'No', 'seamlessidx' ) ],
];

$agent      = $listing['listingAgent'] ?? [];
$agent_name = $agent['name'] ?? '';
$initials   = '';
foreach ( array_slice( explode( ' ', trim( $agent_name ) ), 0, 2 ) as $part ) {
	$initials .= mb_substr( $part, 0, 1 );
}
?>
<div class="seamlessidx-stats-card">
	<div class="seamlessidx-stats-top">
		<div class="seamlessidx-stats-badges">
			<span class="seamlessidx-status-chip">
				<span class="seamlessidx-status-dot" style="background-color:<?php echo esc_attr( $status_dot ); ?>"></span>
				<?php echo esc_html( Render::status_label( $status ) ); ?>
			</span>
			<?php if ( $is_closed && ! empty( $listing['soldDate'] ) ) : ?>
				<span class="seamlessidx-dom">
					<?php echo esc_html( sprintf(
						/* translators: %s: sold date */
						__( 'Sold %s', 'seamlessidx' ),
						date_i18n( get_option( 'date_format' ), strtotime( $listing['soldDate'] ) )
					) ); ?>
				</span>
			<?php elseif ( isset( $listing['daysOnMarket'] ) ) : ?>
				<span class="seamlessidx-dom">
					<?php
					echo esc_html(
						sprintf(
							/* translators: %d: number of days */
							_n( '%d day on market', '%d days on market', $listing['daysOnMarket'], 'seamlessidx' ),
							$listing['daysOnMarket']
						)
					);
					?>
				</span>
			<?php endif; ?>
		</div>

		<div class="seamlessidx-stats-price-row">
			<p class="seamlessidx-stats-price">
				<?php echo esc_html( Render::format_price( $stats_display_price ) ); ?>
				<?php if ( $is_closed && ! empty( $listing['soldPrice'] ) ) : ?>
					<span class="seamlessidx-stats-price-secondary"><?php echo esc_html( sprintf(
						/* translators: %s: original list price */
						__( 'List %s', 'seamlessidx' ),
						Render::format_price( $listing['listPrice'] )
					) ); ?></span>
				<?php endif; ?>
			</p>
			<button
				type="button"
				class="seamlessidx-stats-price-save"
				data-save-trigger
				aria-label="<?php esc_attr_e( 'Save this home', 'seamlessidx' ); ?>"
			><?php Icons::the( 'heart', 16 ); ?></button>
		</div>
		<?php if ( $price_per_sqft ) : ?>
			<p class="seamlessidx-stats-persqft"><?php echo esc_html( $price_per_sqft . ' · ' . ( $listing['propertyType'] ?? '' ) ); ?></p>
		<?php endif; ?>

		<?php
		// The page's one <h1> is the address, in the first (mobile) copy of
		// this card — the copy Google's mobile-first indexing renders. The
		// desktop copy uses a <div> so there's only ever one <h1>.
		$seamlessidx_address_tag = ! empty( $seamlessidx_stats_is_h1 ) ? 'h1' : 'div';
		?>
		<<?php echo esc_html( $seamlessidx_address_tag ); ?> class="seamlessidx-stats-address">
			<span class="seamlessidx-stats-street"><?php echo esc_html( $listing['address']['street'] ?? '' ); ?></span>
			<span class="seamlessidx-stats-citystate"><?php echo esc_html( ( $listing['address']['city'] ?? '' ) . ', ' . ( $listing['address']['state'] ?? '' ) . ' ' . ( $listing['address']['zip'] ?? '' ) ); ?></span>
		</<?php echo esc_html( $seamlessidx_address_tag ); ?>>
	</div>

	<div class="seamlessidx-stats-grid">
		<?php foreach ( $stats as [ $label, $value ] ) : ?>
			<div class="seamlessidx-stats-tile">
				<p class="seamlessidx-stats-tile-value"><?php echo esc_html( $value ); ?></p>
				<p class="seamlessidx-stats-tile-label"><?php echo esc_html( $label ); ?></p>
			</div>
		<?php endforeach; ?>
	</div>

	<div class="seamlessidx-stats-cta">
		<button type="button" class="seamlessidx-btn-primary" data-lead-open="tour">
			<?php esc_html_e( 'Schedule a Tour', 'seamlessidx' ); ?>
		</button>
		<button type="button" class="seamlessidx-btn-secondary" data-lead-open="question">
			<?php esc_html_e( 'Ask a Question', 'seamlessidx' ); ?>
		</button>
		<?php if ( ! empty( $listing['virtualTourUrl'] ) ) : ?>
			<a class="seamlessidx-btn-outline" href="<?php echo esc_url( $listing['virtualTourUrl'] ); ?>" target="_blank" rel="noopener noreferrer">
				<?php Icons::the( 'circle-play', 15 ); ?>
				<?php
				$tour_label = $listing['virtualTourLabel'] ?? '';
				if ( 'Video' === $tour_label ) {
					esc_html_e( 'Take the video tour', 'seamlessidx' );
				} elseif ( '3D Tour' === $tour_label ) {
					esc_html_e( 'Take the 3D tour', 'seamlessidx' );
				} else {
					esc_html_e( 'Take the virtual tour', 'seamlessidx' );
				}
				?>
			</a>
		<?php endif; ?>
		<div class="seamlessidx-stats-cta-row">
			<button type="button" class="seamlessidx-btn-outline" data-save-trigger>
				<?php Icons::the( 'heart', 15 ); ?>
				<?php esc_html_e( 'Save', 'seamlessidx' ); ?>
			</button>
			<button type="button" class="seamlessidx-btn-outline" data-share-url="<?php echo esc_url( Rewrite::listing_url( Render::build_listing_slug( $listing ) ) ); ?>">
				<?php Icons::the( 'share-2', 15 ); ?>
				<span class="seamlessidx-share-label"><?php esc_html_e( 'Share', 'seamlessidx' ); ?></span>
			</button>
		</div>
	</div>

	<div class="seamlessidx-stats-snapshot">
		<p class="seamlessidx-snapshot-title"><?php esc_html_e( 'Property Snapshot', 'seamlessidx' ); ?></p>
		<dl>
			<div class="seamlessidx-snapshot-row">
				<dt><?php esc_html_e( 'MLS#', 'seamlessidx' ); ?></dt>
				<dd><?php echo esc_html( Render::mls_number( $listing ) ); ?></dd>
			</div>
			<?php if ( ! empty( $listing['details']['subdivision'] ) ) : ?>
				<div class="seamlessidx-snapshot-row">
					<dt><?php esc_html_e( 'Subdivision', 'seamlessidx' ); ?></dt>
					<dd><?php echo esc_html( $listing['details']['subdivision'] ); ?></dd>
				</div>
			<?php endif; ?>
			<?php if ( isset( $listing['details']['hoaFee'] ) ) : ?>
				<div class="seamlessidx-snapshot-row">
					<dt><?php esc_html_e( 'HOA', 'seamlessidx' ); ?></dt>
					<dd><?php echo esc_html( Render::format_price( $listing['details']['hoaFee'] ) . '/' . mb_strtolower( mb_substr( $listing['details']['hoaFrequency'] ?? 'mo', 0, 2 ) ) ); ?></dd>
				</div>
			<?php endif; ?>
			<?php if ( ! empty( $listing['details']['propertyTax'] ) ) : ?>
				<div class="seamlessidx-snapshot-row">
					<dt><?php esc_html_e( 'Est. Tax/yr', 'seamlessidx' ); ?></dt>
					<dd><?php echo esc_html( Render::format_price( $listing['details']['propertyTax'] ) ); ?></dd>
				</div>
			<?php endif; ?>
			<?php if ( ! empty( $listing['lotSqft'] ) ) : ?>
				<div class="seamlessidx-snapshot-row">
					<dt><?php esc_html_e( 'Lot Size', 'seamlessidx' ); ?></dt>
					<dd><?php echo esc_html( number_format_i18n( $listing['lotSqft'] ) . ' sqft' ); ?></dd>
				</div>
			<?php endif; ?>
			<div class="seamlessidx-snapshot-row">
				<dt><?php esc_html_e( 'County', 'seamlessidx' ); ?></dt>
				<dd><?php echo esc_html( $listing['address']['county'] ?? '' ); ?></dd>
			</div>
			<?php if ( ! empty( $listing['listedDate'] ) ) : ?>
				<div class="seamlessidx-snapshot-row">
					<dt><?php esc_html_e( 'Listed', 'seamlessidx' ); ?></dt>
					<dd><?php echo esc_html( date_i18n( get_option( 'date_format' ), strtotime( $listing['listedDate'] ) ) ); ?></dd>
				</div>
			<?php endif; ?>
		</dl>
	</div>

	<?php if ( $agent_name ) : ?>
		<div class="seamlessidx-agent-card">
			<span class="seamlessidx-agent-avatar"><?php echo esc_html( $initials ); ?></span>
			<div>
				<p class="seamlessidx-agent-name"><?php echo esc_html( $agent_name ); ?></p>
				<?php if ( ! empty( $agent['brokerage'] ) ) : ?>
					<p class="seamlessidx-agent-brokerage"><?php echo esc_html( $agent['brokerage'] ); ?></p>
				<?php endif; ?>
			</div>
		</div>
	<?php endif; ?>
</div>
