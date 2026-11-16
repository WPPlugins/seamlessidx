<?php
/**
 * @var array $template_vars {brand, listing}
 * Full replacement for templates/listing-detail.php when
 * Render::is_listing_walled() is true — never an overlay on top of the real
 * template (that would still ship the gated content in the HTTP response).
 * Mirrors RegistrationWallTeaser.tsx: still surfaces the core facts (photo,
 * price, beds/baths, address) since those aren't the thing being gated,
 * just the deeper detail (full gallery, description, features, agent
 * contact, map). Never reached for a crawler or in "off" mode —
 * Render::is_listing_walled() already filters those out before this
 * template is ever selected.
 *
 * Namespaced — see search-results.php's docblock for why bare
 * Rewrite:: calls below need this.
 */
namespace SeamlessIDX;

if ( ! defined( 'ABSPATH' ) ) exit;

$brand   = $template_vars['brand'];
$listing = $template_vars['listing'];

$photo = $listing['photos'][0]['url'] ?? '';

if ( empty( $brand['subdomain'] ) ) {
	// No hosted subdomain to send a visitor to log in on — extremely
	// unlikely (every client gets one automatically) but if it ever
	// happens, showing a dead-end wall is worse than just not gating.
	$template_vars['nearby'] = $template_vars['nearby'] ?? [];
	include SEAMLESSIDX_PATH . 'templates/listing-detail.php';
	return;
}
$base = 'https://' . $brand['subdomain'] . '.seamlessidx.com';
?>
<div class="seamlessidx seamlessidx-wall-teaser">
	<div class="seamlessidx-wall-card">
		<div class="seamlessidx-wall-photo">
			<?php if ( $photo ) : ?>
				<img src="<?php echo esc_url( $photo ); ?>" alt="<?php echo esc_attr( $listing['address']['street'] ?? '' ); ?>" />
			<?php endif; ?>
		</div>
		<div class="seamlessidx-wall-card-body">
			<p class="seamlessidx-wall-price"><?php echo esc_html( Render::format_price( $listing['listPrice'] ) ); ?></p>
			<p class="seamlessidx-wall-address">
				<?php echo esc_html( ( $listing['address']['street'] ?? '' ) . ', ' . ( $listing['address']['city'] ?? '' ) . ', ' . ( $listing['address']['state'] ?? '' ) . ' ' . ( $listing['address']['zip'] ?? '' ) ); ?>
			</p>
			<p class="seamlessidx-wall-stats">
				<?php
				echo esc_html(
					sprintf(
						/* translators: 1: beds, 2: baths, 3: square footage */
						__( '%1$s bd · %2$s ba · %3$s sqft', 'seamlessidx' ),
						$listing['beds'] ?? '',
						Render::baths_label( $listing['baths'] ?? 0, $listing['halfBaths'] ?? 0 ),
						number_format_i18n( $listing['sqft'] ?? 0 )
					)
				);
				?>
			</p>
		</div>
	</div>

	<div class="seamlessidx-wall-cta">
		<?php Icons::the( 'lock', 22 ); ?>
		<h1 class="seamlessidx-wall-cta-title"><?php esc_html_e( 'See Full Details', 'seamlessidx' ); ?></h1>
		<p class="seamlessidx-wall-cta-text">
			<?php esc_html_e( 'Log in or create a free account to view all photos, property details, and schedule a tour.', 'seamlessidx' ); ?>
		</p>
		<div class="seamlessidx-wall-cta-buttons">
			<a class="seamlessidx-btn-primary" href="<?php echo esc_url( $base . '/account/login' ); ?>">
				<?php esc_html_e( 'Log In', 'seamlessidx' ); ?>
			</a>
			<a class="seamlessidx-btn-outline" href="<?php echo esc_url( $base . '/account/signup' ); ?>">
				<?php esc_html_e( 'Create Free Account', 'seamlessidx' ); ?>
			</a>
		</div>
	</div>

	<?php include SEAMLESSIDX_PATH . 'templates/partials/listing-terms-link.php'; ?>
</div>
