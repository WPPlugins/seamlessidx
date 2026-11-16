<?php
/**
 * @var array $brand Current brand (search-results.php/listing-detail.php's scope).
 * Mirrors SaveLoginPromptModal.tsx. Every [data-save-trigger] heart button
 * on the page (search cards, the listing detail stats card) opens this
 * same shared modal — see assets/js/seamlessidx.js's initSaveModal().
 *
 * Log In / Create Free Account link out to the client's own
 * {subdomain}.seamlessidx.com — buyer accounts are a hosted-platform
 * feature this plugin's own domain has no session for (see
 * listing-stats-card.php's docblock). $brand['subdomain'] comes from
 * /api/v1/brand; every client has one even if their WordPress site is now
 * their primary public-facing domain, since the hosted subdomain is
 * provisioned automatically and keeps running underneath.
 */
namespace SeamlessIDX;

if ( ! defined( 'ABSPATH' ) ) exit;

if ( empty( $brand['subdomain'] ) ) {
	return;
}

$base = 'https://' . $brand['subdomain'] . '.seamlessidx.com';
?>
<div class="seamlessidx-modal-backdrop" id="seamlessidx-save-modal" hidden>
	<div class="seamlessidx-modal" role="dialog" aria-modal="true" aria-labelledby="seamlessidx-save-modal-title">
		<button type="button" class="seamlessidx-modal-close" data-save-close aria-label="<?php esc_attr_e( 'Close', 'seamlessidx' ); ?>">
			<?php Icons::the( 'x', 18 ); ?>
		</button>

		<div class="seamlessidx-save-modal-heading">
			<?php Icons::the( 'heart', 20, 'seamlessidx-save-modal-icon' ); ?>
			<h2 id="seamlessidx-save-modal-title" class="seamlessidx-modal-title"><?php esc_html_e( 'Save this listing', 'seamlessidx' ); ?></h2>
		</div>
		<p class="seamlessidx-save-modal-text">
			<?php esc_html_e( 'Log in or create a free account to save homes and find them again from any device.', 'seamlessidx' ); ?>
		</p>

		<a class="seamlessidx-btn-primary" href="<?php echo esc_url( $base . '/account/login' ); ?>">
			<?php esc_html_e( 'Log In', 'seamlessidx' ); ?>
		</a>
		<a class="seamlessidx-btn-outline seamlessidx-save-modal-signup" href="<?php echo esc_url( $base . '/account/signup' ); ?>">
			<?php esc_html_e( 'Create Free Account', 'seamlessidx' ); ?>
		</a>
	</div>
</div>
