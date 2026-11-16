<?php
/**
 * @var array $listing Current listing (listing-detail.php's scope).
 * One shared modal for both "Ask a Question" and "Schedule a Tour" —
 * mirrors ContactForm.tsx. Opened by any [data-lead-open] trigger (see
 * listing-stats-card.php's CTA buttons); assets/js/seamlessidx.js's
 * initLeadModal() swaps the title/default message by the trigger's
 * data-lead-open value ("question"|"tour") and POSTs to admin-ajax.php on
 * submit — see includes/class-leads.php for why it goes through WordPress
 * rather than calling the SeamlessIDX API directly from the browser.
 */
namespace SeamlessIDX;

if ( ! defined( 'ABSPATH' ) ) exit;

$full_address = ( $listing['address']['street'] ?? '' ) . ', ' . ( $listing['address']['city'] ?? '' ) . ', ' . ( $listing['address']['state'] ?? '' );
?>
<div class="seamlessidx-modal-backdrop" id="seamlessidx-lead-modal" hidden>
	<div class="seamlessidx-modal" role="dialog" aria-modal="true" aria-labelledby="seamlessidx-lead-modal-title">
		<button type="button" class="seamlessidx-modal-close" data-lead-close aria-label="<?php esc_attr_e( 'Close', 'seamlessidx' ); ?>">
			<?php Icons::the( 'x', 18 ); ?>
		</button>

		<h2 id="seamlessidx-lead-modal-title" class="seamlessidx-modal-title"><?php esc_html_e( 'Ask a Question', 'seamlessidx' ); ?></h2>

		<form id="seamlessidx-lead-form" class="seamlessidx-lead-form">
			<input type="hidden" name="action" value="seamlessidx_lead" />
			<input type="hidden" name="nonce" value="<?php echo esc_attr( wp_create_nonce( Leads::NONCE_ACTION ) ); ?>" />
			<input type="hidden" name="type" value="question" />
			<input type="hidden" name="listing_address" value="<?php echo esc_attr( $full_address ); ?>" />
			<input type="hidden" name="listing_mls_id" value="<?php echo esc_attr( $listing['mlsId'] ?? '' ); ?>" />

			<?php /* Honeypot — hidden via CSS (.seamlessidx-hp), never `type="hidden"`, and never shown to real visitors. */ ?>
			<div class="seamlessidx-hp">
				<label for="seamlessidx-hp-field"><?php esc_html_e( 'Leave this field empty', 'seamlessidx' ); ?></label>
				<input type="text" id="seamlessidx-hp-field" name="seamlessidx_hp" tabindex="-1" autocomplete="off" />
			</div>

			<div class="seamlessidx-form-field">
				<label for="seamlessidx-lead-name"><?php esc_html_e( 'Name', 'seamlessidx' ); ?></label>
				<input type="text" id="seamlessidx-lead-name" name="name" required />
			</div>
			<div class="seamlessidx-form-field">
				<label for="seamlessidx-lead-email"><?php esc_html_e( 'Email', 'seamlessidx' ); ?></label>
				<input type="email" id="seamlessidx-lead-email" name="email" required />
			</div>
			<div class="seamlessidx-form-field">
				<label for="seamlessidx-lead-phone"><?php esc_html_e( 'Phone', 'seamlessidx' ); ?> <span class="seamlessidx-optional"><?php esc_html_e( '(optional)', 'seamlessidx' ); ?></span></label>
				<input type="tel" id="seamlessidx-lead-phone" name="phone" />
			</div>
			<div class="seamlessidx-form-field">
				<label for="seamlessidx-lead-message"><?php esc_html_e( 'Message', 'seamlessidx' ); ?></label>
				<textarea id="seamlessidx-lead-message" name="message" rows="4"></textarea>
			</div>

			<button type="submit" class="seamlessidx-btn-primary seamlessidx-lead-submit"><?php esc_html_e( 'Send', 'seamlessidx' ); ?></button>

			<p class="seamlessidx-lead-status" role="status" aria-live="polite"></p>
		</form>

		<div class="seamlessidx-lead-success" hidden>
			<?php Icons::the( 'circle-check', 40 ); ?>
			<p><?php esc_html_e( "Thanks — we'll be in touch shortly.", 'seamlessidx' ); ?></p>
		</div>
	</div>
</div>
