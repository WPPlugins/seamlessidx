<?php
/**
 * @var array $listing Current listing (listing-detail.php's scope).
 *
 * Mirrors the hosted listing page. The API sends the dates as ready-made text,
 * and leaves them out for sold homes or when the plan doesn't include them.
 */
namespace SeamlessIDX;

if ( ! defined( 'ABSPATH' ) ) exit;

if ( empty( $listing['openHouses'] ) ) {
	return;
}
?>
<div class="seamlessidx-block seamlessidx-open-houses">
	<h2 class="seamlessidx-block-heading"><?php Icons::the( 'calendar', 18 ); ?><?php esc_html_e( 'Open House', 'seamlessidx' ); ?></h2>
	<ul>
		<?php foreach ( $listing['openHouses'] as $open_house ) : ?>
			<li>
				<?php echo esc_html( $open_house['label'] ?? '' ); ?>
				<?php if ( ! empty( $open_house['isVirtual'] ) ) : ?>
					<span class="seamlessidx-open-house-virtual"><?php esc_html_e( 'Virtual', 'seamlessidx' ); ?></span>
				<?php endif; ?>
			</li>
		<?php endforeach; ?>
	</ul>
	<button type="button" class="seamlessidx-open-house-cta" data-lead-open="tour"><?php esc_html_e( 'Can\'t make it? Schedule a private showing →', 'seamlessidx' ); ?></button>
</div>
