<?php
/**
 * @var array $template_vars {reason: 'not_connected'|'api_unreachable'|'not_found'|'unauthorized'}
 * Only reached when there's truly no cache at all to fall back to (see
 * ApiClient::cached_get()) — a normal transient API blip serves the stale
 * cached copy instead of ever reaching this template.
 */
if ( ! defined( 'ABSPATH' ) ) exit;

$reason = $template_vars['reason'];

$messages = [
	'not_connected'   => __( 'This SeamlessIDX search isn\'t connected yet.', 'seamlessidx' ),
	'api_unreachable' => __( 'Listing search is temporarily unavailable. Please try again shortly.', 'seamlessidx' ),
	'not_found'       => __( 'That listing couldn\'t be found — it may no longer be available.', 'seamlessidx' ),
	// Distinct from 'not_connected': the site key was set up at some point
	// but the platform now rejects it (revoked/rotated), rather than never
	// having been entered. Same admin-only fix-it link either way — both
	// point at the same Settings screen.
	'unauthorized'    => __( 'This SeamlessIDX search is temporarily unavailable — the connection needs to be re-authorized.', 'seamlessidx' ),
];
$message = $messages[ $reason ] ?? $messages['api_unreachable'];
?>
<div class="seamlessidx seamlessidx-unavailable">
	<p><?php echo esc_html( $message ); ?></p>
	<?php if ( in_array( $reason, [ 'not_connected', 'unauthorized' ], true ) && current_user_can( 'manage_options' ) ) : ?>
		<p>
			<a href="<?php echo esc_url( admin_url( 'options-general.php?page=seamlessidx' ) ); ?>">
				<?php esc_html_e( 'Finish connecting your SeamlessIDX account', 'seamlessidx' ); ?>
			</a>
		</p>
	<?php endif; ?>
</div>
