<?php
/**
 * @var array $template_vars {brand, listing, nearby, soldComps}
 *
 * Mirrors ListingDetailClient.tsx's layout: sticky nav, photo gallery, a
 * two-column body (main content + a stats/CTA sidebar that's sticky on
 * desktop and re-shown above the fold on mobile — see
 * partials/listing-stats-card.php, included twice below for exactly that
 * responsive reason, same as the platform's own `lg:hidden` duplicate
 * render). Deliberately NOT ported: the Save/Heart button (needs a
 * SeamlessIDX portal buyer account, which has no login bridge onto a
 * client's separate WordPress domain). Everything else — gallery, stats,
 * AI Insights, features, property details, schools, mortgage calculator,
 * location map, nearby listings, MLS attribution, and a real working lead
 * form — is here.
 *
 * Registration wall: this file only ever renders for a NOT-walled visitor —
 * Render::maybe_render_listing() checks Render::is_listing_walled() first
 * and renders templates/registration-wall-teaser.php as a full replacement
 * instead when walled (never an overlay on top of this template; that would
 * still ship the real content in the response, defeating the entire point
 * of a wall). See that method's docblock for the soft-mode view-count
 * cookie / hard-mode logic.
 *
 * Namespaced — see search-results.php's docblock for why bare
 * Rewrite::/Render:: calls below need this.
 */
namespace SeamlessIDX;

if ( ! defined( 'ABSPATH' ) ) exit;

$brand      = $template_vars['brand'];
$listing    = $template_vars['listing'];
$nearby     = $template_vars['nearby'];
$sold_comps = $template_vars['soldComps'] ?? [];

$full_address = ( $listing['address']['street'] ?? '' ) . ', ' . ( $listing['address']['city'] ?? '' ) . ', ' . ( $listing['address']['state'] ?? '' ) . ' ' . ( $listing['address']['zip'] ?? '' );

// Property Details table rows — mirrors ListingDetailClient.tsx's local
// PropertyDetails() function; kept inline here too since it's single-use.
$details = $listing['details'] ?? [];
$detail_rows = [
	[ __( 'Property Type', 'seamlessidx' ), $listing['propertyType'] ?? '' ],
	[ __( 'Sale Type', 'seamlessidx' ), $listing['saleType'] ?? '' ],
	[ __( 'Status', 'seamlessidx' ), Render::status_label( $listing['status'] ?? '' ) ],
	[ __( 'MLS Number', 'seamlessidx' ), Render::mls_number( $listing ) ],
	[ __( 'MLS Source', 'seamlessidx' ), $listing['mlsSource'] ?? '' ],
	[ __( 'County', 'seamlessidx' ), $listing['address']['county'] ?? '' ],
	/* translators: %d: number of garage spaces. */
	[ __( 'Garage', 'seamlessidx' ), empty( $listing['garage'] ) ? __( 'None', 'seamlessidx' ) : sprintf( __( '%d Car', 'seamlessidx' ), $listing['garage'] ) ],
	[ __( 'Pool', 'seamlessidx' ), ! empty( $listing['pool'] ) ? __( 'Yes', 'seamlessidx' ) : __( 'No', 'seamlessidx' ) ],
];
if ( ! empty( $details['subdivision'] ) ) $detail_rows[] = [ __( 'Subdivision', 'seamlessidx' ), $details['subdivision'] ];
if ( ! empty( $details['zoning'] ) ) $detail_rows[] = [ __( 'Zoning', 'seamlessidx' ), $details['zoning'] ];
if ( ! empty( $details['coolingType'] ) ) $detail_rows[] = [ __( 'Cooling', 'seamlessidx' ), $details['coolingType'] ];
if ( ! empty( $details['heatingType'] ) ) $detail_rows[] = [ __( 'Heating', 'seamlessidx' ), $details['heatingType'] ];
if ( ! empty( $details['roofType'] ) ) $detail_rows[] = [ __( 'Roof', 'seamlessidx' ), $details['roofType'] ];
if ( ! empty( $details['constructionMaterials'] ) ) $detail_rows[] = [ __( 'Construction', 'seamlessidx' ), implode( ', ', $details['constructionMaterials'] ) ];
if ( ! empty( $listing['lotSqft'] ) ) $detail_rows[] = [ __( 'Lot Size', 'seamlessidx' ), number_format_i18n( $listing['lotSqft'] ) . ' sqft' ];
if ( isset( $details['hoaFee'] ) ) $detail_rows[] = [ __( 'HOA Fee', 'seamlessidx' ), Render::format_price( $details['hoaFee'] ) . '/' . mb_strtolower( $details['hoaFrequency'] ?? 'mo' ) ];
if ( ! empty( $details['propertyTax'] ) ) $detail_rows[] = [ __( 'Est. Annual Tax', 'seamlessidx' ), Render::format_price( $details['propertyTax'] ) ];

$schools = $listing['schools'] ?? [];
$school_order = [ 'Elementary' => 0, 'Middle' => 1, 'High' => 2 ];
usort( $schools, static fn( $a, $b ) => ( $school_order[ $a['type'] ?? '' ] ?? 9 ) <=> ( $school_order[ $b['type'] ?? '' ] ?? 9 ) );
?>
<div class="seamlessidx seamlessidx-listing">
	<?php include SEAMLESSIDX_PATH . 'templates/partials/breadcrumbs.php'; ?>

	<?php // With a registration wall on, this is the part visitors must sign up to see — Seo::json_ld() marks it as gated for Google. ?>
	<div class="seamlessidx-listing-body<?php echo Render::wall_enabled( $brand ) ? ' seamlessidx-gated' : ''; ?>">
		<div class="seamlessidx-listing-gallery-wrap">
			<?php include SEAMLESSIDX_PATH . 'templates/partials/listing-gallery.php'; ?>
		</div>

		<div class="seamlessidx-listing-grid">
			<div class="seamlessidx-listing-main">

				<div class="seamlessidx-stats-card-mobile">
					<?php $seamlessidx_stats_is_h1 = true; ?>
					<?php include SEAMLESSIDX_PATH . 'templates/partials/listing-stats-card.php'; ?>
				</div>

				<?php if ( ! empty( $listing['description'] ) ) : ?>
						<div class="seamlessidx-block">
							<h2 class="seamlessidx-block-heading"><?php esc_html_e( 'About This Home', 'seamlessidx' ); ?></h2>
							<div class="seamlessidx-listing-description"><?php echo wp_kses_post( wpautop( $listing['description'] ) ); ?></div>
							<div class="seamlessidx-quicktiles">
								<div class="seamlessidx-quicktile">
									<p class="seamlessidx-quicktile-value"><?php echo esc_html( $listing['beds'] ?? '' ); ?></p>
									<p class="seamlessidx-quicktile-label"><?php esc_html_e( 'Beds', 'seamlessidx' ); ?></p>
								</div>
								<div class="seamlessidx-quicktile">
									<p class="seamlessidx-quicktile-value"><?php echo esc_html( Render::baths_label( $listing['baths'] ?? 0, $listing['halfBaths'] ?? 0 ) ); ?></p>
									<p class="seamlessidx-quicktile-label"><?php esc_html_e( 'Baths', 'seamlessidx' ); ?></p>
								</div>
								<div class="seamlessidx-quicktile">
									<p class="seamlessidx-quicktile-value"><?php echo esc_html( number_format_i18n( $listing['sqft'] ?? 0 ) ); ?></p>
									<p class="seamlessidx-quicktile-label"><?php esc_html_e( 'Sq Ft', 'seamlessidx' ); ?></p>
								</div>
								<div class="seamlessidx-quicktile">
									<p class="seamlessidx-quicktile-value"><?php echo esc_html( $listing['yearBuilt'] ?? '' ); ?></p>
									<p class="seamlessidx-quicktile-label"><?php esc_html_e( 'Year Built', 'seamlessidx' ); ?></p>
								</div>
							</div>
						</div>
					<?php endif; ?>

					<?php include SEAMLESSIDX_PATH . 'templates/partials/listing-open-houses.php'; ?>

					<?php include SEAMLESSIDX_PATH . 'templates/partials/ai-insights.php'; ?>

					<?php include SEAMLESSIDX_PATH . 'templates/partials/listing-features.php'; ?>

					<div class="seamlessidx-block">
						<h2 class="seamlessidx-block-heading"><?php esc_html_e( 'Property Details', 'seamlessidx' ); ?></h2>
						<div class="seamlessidx-details-table">
							<?php foreach ( $detail_rows as [ $label, $value ] ) : ?>
								<?php if ( $value === '' || $value === null ) continue; ?>
								<div class="seamlessidx-details-row">
									<span class="seamlessidx-details-label"><?php echo esc_html( $label ); ?></span>
									<span class="seamlessidx-details-value"><?php echo esc_html( $value ); ?></span>
								</div>
							<?php endforeach; ?>
						</div>
					</div>

					<?php include SEAMLESSIDX_PATH . 'templates/partials/listing-map.php'; ?>

					<?php if ( ! empty( $schools ) ) : ?>
						<div class="seamlessidx-block">
							<h2 class="seamlessidx-block-heading"><?php Icons::the( 'graduation-cap', 18 ); ?> <?php esc_html_e( 'Nearby Schools', 'seamlessidx' ); ?></h2>
							<div class="seamlessidx-schools-list">
								<?php foreach ( $schools as $school ) : ?>
									<div class="seamlessidx-school-row">
										<div>
											<p class="seamlessidx-school-name"><?php echo esc_html( $school['name'] ?? '' ); ?></p>
											<p class="seamlessidx-school-meta"><?php echo esc_html( ( $school['type'] ?? '' ) . ' · ' . ( $school['distance'] ?? '' ) ); ?></p>
										</div>
										<?php if ( isset( $school['rating'] ) ) : ?>
											<span class="seamlessidx-school-rating"><?php Icons::the( 'star', 13 ); ?><?php echo esc_html( $school['rating'] ); ?>/10</span>
										<?php endif; ?>
									</div>
								<?php endforeach; ?>
							</div>
							<p class="seamlessidx-schools-disclaimer"><?php esc_html_e( 'School ratings sourced from GreatSchools. Boundaries subject to change — verify with district.', 'seamlessidx' ); ?></p>
						</div>
					<?php endif; ?>

					<?php include SEAMLESSIDX_PATH . 'templates/partials/mortgage-calculator.php'; ?>

					<?php if ( ! empty( $nearby ) ) : ?>
						<div class="seamlessidx-block">
							<h2 class="seamlessidx-block-heading"><?php esc_html_e( 'Similar Homes Nearby', 'seamlessidx' ); ?></h2>
							<div class="seamlessidx-nearby-grid">
								<?php
								// Deliberately $nearby_listing, not $listing — this file still
								// needs the outer $listing (agent/listed-date/MLS source) below
								// for the attribution block, and a foreach loop variable named
								// $listing would silently overwrite it for good past this loop.
								foreach ( $nearby as $nearby_listing ) :
									include SEAMLESSIDX_PATH . 'templates/partials/nearby-listing-item.php';
								endforeach;
								?>
							</div>
						</div>
					<?php endif; ?>

					<?php if ( ! empty( $sold_comps ) ) : ?>
						<div class="seamlessidx-block">
							<h2 class="seamlessidx-block-heading"><?php esc_html_e( 'Recently Sold Nearby', 'seamlessidx' ); ?></h2>
							<p class="seamlessidx-block-subheading"><?php esc_html_e( 'Comparable homes that recently closed in the area.', 'seamlessidx' ); ?></p>
							<div class="seamlessidx-nearby-grid">
								<?php
								// Same $nearby_listing-not-$listing reasoning as the Similar
								// Homes Nearby loop above.
								foreach ( $sold_comps as $nearby_listing ) :
									include SEAMLESSIDX_PATH . 'templates/partials/sold-comp-item.php';
								endforeach;
								?>
							</div>
						</div>
					<?php endif; ?>

					<div class="seamlessidx-mls-attribution">
						<?php if ( ! empty( $listing['listingAgent']['name'] ) || ! empty( $listing['listingAgent']['brokerage'] ) ) : ?>
							<p>
								<?php
								printf(
									/* translators: 1: agent name, 2: brokerage name */
									esc_html__( 'Listing courtesy of %1$s%2$s.', 'seamlessidx' ),
									'<strong>' . esc_html( $listing['listingAgent']['name'] ?? '' ) . '</strong>',
									! empty( $listing['listingAgent']['brokerage'] ) ? ', <strong>' . esc_html( $listing['listingAgent']['brokerage'] ) . '</strong>' : ''
								);
								?>
								<?php if ( ! empty( $listing['listedDate'] ) ) : ?>
									<?php
									/* translators: %s: date the home was listed. */
									echo esc_html( sprintf( __( 'Listed %s.', 'seamlessidx' ), date_i18n( 'F j, Y', strtotime( $listing['listedDate'] ) ) ) );
									?>
								<?php endif; ?>
							</p>
						<?php endif; ?>
						<p>
							<?php
							printf(
								/* translators: %s: MLS source name */
								esc_html__( 'The data relating to real estate for sale on this web site comes in part from the Internet Data Exchange (IDX) program of the %s. All information is deemed reliable but is not guaranteed and should be independently verified.', 'seamlessidx' ),
								'<strong>' . esc_html( $listing['mlsSource'] ?? '' ) . '</strong>'
							);
							?>
						</p>
						<p>
							<?php
							printf(
								/* translators: 1: current year, 2: MLS source name */
								esc_html__( 'Copyright %1$s %2$s. All rights reserved.', 'seamlessidx' ),
								esc_html( gmdate( 'Y' ) ),
								esc_html( $listing['mlsSource'] ?? '' )
							);
							?>
						</p>
						<?php
						// When the MLS last changed this listing (sent by SeamlessIDX as
						// lastUpdated). Required by MLS display rules; never today's date.
						$seamlessidx_updated = ! empty( $listing['lastUpdated'] ) ? strtotime( $listing['lastUpdated'] ) : false;
						?>
						<?php if ( $seamlessidx_updated ) : ?>
							<p>
								<?php
								/* translators: %s: date the MLS last updated this listing. */
								echo esc_html( sprintf( __( 'Information last updated: %s.', 'seamlessidx' ), wp_date( 'F j, Y', $seamlessidx_updated ) ) );
								?>
							</p>
						<?php endif; ?>
						<?php include SEAMLESSIDX_PATH . 'templates/partials/listing-terms-link.php'; ?>
					</div>
			</div>

			<div class="seamlessidx-listing-sidebar">
				<div class="seamlessidx-listing-sidebar-sticky">
					<?php $seamlessidx_stats_is_h1 = false; ?>
					<?php include SEAMLESSIDX_PATH . 'templates/partials/listing-stats-card.php'; ?>
				</div>
			</div>
		</div>
	</div>
</div>

<?php include SEAMLESSIDX_PATH . 'templates/partials/lead-modal.php'; ?>
<?php include SEAMLESSIDX_PATH . 'templates/partials/save-login-modal.php'; ?>
<?php include SEAMLESSIDX_PATH . 'templates/partials/listing-chat-widget.php'; ?>
