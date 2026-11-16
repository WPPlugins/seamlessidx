<?php
/**
 * @var array $args Current search filters (search-results.php's scope, API shape).
 * @var int $count Current result count (search-results.php's scope).
 * Mirrors SaveSearchModal.tsx — unlike the listing-save heart, this needs
 * no buyer account at all (just an email address), so it's a real working
 * form here, not another login-prompt redirect. Opened by
 * [data-save-search-open] (see search-results.php's header row); submits
 * via admin-ajax.php to includes/class-saved-searches.php, which relays it
 * server-to-server through ApiClient::submit_saved_search() the same way
 * the lead form does — the API key still never reaches the browser.
 */
namespace SeamlessIDX;

if ( ! defined( 'ABSPATH' ) ) exit;

// Mirrors SaveSearchModal.tsx's own buildLabel() exactly, so the alert name
// placeholder reads the same on both surfaces.
$label_parts = [];
if ( ! empty( $args['city'] ) ) {
	$label_parts[] = $args['city'];
}
if ( ! empty( $args['minPrice'] ) || ! empty( $args['maxPrice'] ) ) {
	$min = ! empty( $args['minPrice'] ) ? '$' . number_format( $args['minPrice'] ) : '';
	$max = ! empty( $args['maxPrice'] ) ? '$' . number_format( $args['maxPrice'] ) : '';
	$label_parts[] = ( $min && $max ) ? "{$min}\u{2013}{$max}" : ( $min ?: $max );
}
if ( ! empty( $args['minBeds'] ) ) {
	/* translators: %s: minimum bedroom count */
	$label_parts[] = sprintf( __( '%s+ beds', 'seamlessidx' ), $args['minBeds'] );
}
$selected_types = ! empty( $args['propertyType'] ) ? explode( ',', $args['propertyType'] ) : [];
if ( $selected_types ) {
	$label_parts[] = implode( ', ', $selected_types );
}
$label = $label_parts ? implode( ' · ', $label_parts ) : __( 'All listings', 'seamlessidx' );

// SearchFilters-shaped payload (matches src/types/listing.ts's SearchFilters
// exactly — 'query' not 'q', propertyType as a real array, booleans as
// booleans) so a saved search stays directly re-runnable server-side later,
// not just a display string.
$filters_payload = array_filter(
	[
		'query'           => $args['q'] ?? null,
		'city'            => $args['city'] ?? null,
		'minPrice'        => isset( $args['minPrice'] ) ? (int) $args['minPrice'] : null,
		'maxPrice'        => isset( $args['maxPrice'] ) ? (int) $args['maxPrice'] : null,
		'minBeds'         => isset( $args['minBeds'] ) ? (int) $args['minBeds'] : null,
		'minBaths'        => isset( $args['minBaths'] ) ? (int) $args['minBaths'] : null,
		'propertyType'    => $selected_types ?: null,
		'status'          => $args['status'] ?? null,
		'minYearBuilt'    => isset( $args['minYearBuilt'] ) ? (int) $args['minYearBuilt'] : null,
		'maxDaysOnMarket' => isset( $args['maxDaysOnMarket'] ) ? (int) $args['maxDaysOnMarket'] : null,
		'pool'            => isset( $args['pool'] ) ? true : null,
		'garage'          => isset( $args['garage'] ) ? true : null,
		'openHouse'       => isset( $args['openHouse'] ) ? true : null,
		'virtualTour'     => isset( $args['virtualTour'] ) ? true : null,
		'maxPayment'      => isset( $args['maxPayment'] ) ? (int) $args['maxPayment'] : null,
		'paymentDownPct'  => isset( $args['down'] ) ? (float) $args['down'] : null,
		'paymentRate'     => isset( $args['rate'] ) ? (float) $args['rate'] : null,
	],
	static function ( $v ) {
		return $v !== null;
	}
);
?>
<div class="seamlessidx-modal-backdrop" id="seamlessidx-save-search-modal" hidden>
	<div class="seamlessidx-modal" role="dialog" aria-modal="true" aria-labelledby="seamlessidx-save-search-title">
		<button type="button" class="seamlessidx-modal-close" data-save-search-close aria-label="<?php esc_attr_e( 'Close', 'seamlessidx' ); ?>">
			<?php Icons::the( 'x', 18 ); ?>
		</button>

		<div class="seamlessidx-save-search-form-view">
			<div class="seamlessidx-save-search-heading">
				<span class="seamlessidx-save-search-icon"><?php Icons::the( 'bell', 18 ); ?></span>
				<div>
					<h2 id="seamlessidx-save-search-title" class="seamlessidx-modal-title"><?php esc_html_e( 'Save This Search', 'seamlessidx' ); ?></h2>
					<p class="seamlessidx-save-search-subtitle"><?php esc_html_e( 'Get emailed when new listings match', 'seamlessidx' ); ?></p>
				</div>
			</div>

			<div class="seamlessidx-save-search-summary">
				<p class="seamlessidx-save-search-summary-label"><?php esc_html_e( 'Saving search for', 'seamlessidx' ); ?></p>
				<p class="seamlessidx-save-search-summary-value"><?php echo esc_html( $label ); ?></p>
				<p class="seamlessidx-save-search-summary-count">
					<?php
					echo esc_html(
						sprintf(
							/* translators: %d: number of current matching listings */
							_n( '%d current match', '%d current matches', $count, 'seamlessidx' ),
							$count
						)
					);
					?>
				</p>
			</div>

			<form id="seamlessidx-save-search-form" class="seamlessidx-lead-form">
				<input type="hidden" name="action" value="seamlessidx_save_search" />
				<input type="hidden" name="nonce" value="<?php echo esc_attr( wp_create_nonce( SavedSearches::NONCE_ACTION ) ); ?>" />
				<input type="hidden" name="filters" value="<?php echo esc_attr( wp_json_encode( $filters_payload ) ); ?>" />

				<?php /* Honeypot — hidden via CSS, never type="hidden". */ ?>
				<div class="seamlessidx-hp">
					<label for="seamlessidx-search-hp-field"><?php esc_html_e( 'Leave this field empty', 'seamlessidx' ); ?></label>
					<input type="text" id="seamlessidx-search-hp-field" name="seamlessidx_hp" tabindex="-1" autocomplete="off" />
				</div>

				<div class="seamlessidx-form-field">
					<label for="seamlessidx-search-label"><?php esc_html_e( 'Alert name', 'seamlessidx' ); ?> <span class="seamlessidx-optional"><?php esc_html_e( '(optional)', 'seamlessidx' ); ?></span></label>
					<input type="text" id="seamlessidx-search-label" name="label" value="<?php echo esc_attr( $label ); ?>" />
				</div>
				<div class="seamlessidx-form-field">
					<label for="seamlessidx-search-email"><?php esc_html_e( 'Email address', 'seamlessidx' ); ?> <span class="seamlessidx-required">*</span></label>
					<input type="email" id="seamlessidx-search-email" name="email" required />
				</div>

				<button type="submit" class="seamlessidx-btn-primary seamlessidx-lead-submit"><?php esc_html_e( 'Save & Get Alerts', 'seamlessidx' ); ?></button>
				<p class="seamlessidx-save-search-unsubscribe"><?php esc_html_e( 'Unsubscribe anytime via the link in the email.', 'seamlessidx' ); ?></p>

				<p class="seamlessidx-lead-status" role="status" aria-live="polite"></p>
			</form>
		</div>

		<div class="seamlessidx-save-search-success" hidden>
			<?php Icons::the( 'circle-check', 40 ); ?>
			<h3><?php esc_html_e( 'Search Saved!', 'seamlessidx' ); ?></h3>
			<p>
				<?php esc_html_e( "We'll email you when new listings match", 'seamlessidx' ); ?>
				<strong class="seamlessidx-save-search-success-label"><?php echo esc_html( $label ); ?></strong>.
			</p>
			<button type="button" class="seamlessidx-btn-primary" data-save-search-close><?php esc_html_e( 'Done', 'seamlessidx' ); ?></button>
		</div>
	</div>
</div>
