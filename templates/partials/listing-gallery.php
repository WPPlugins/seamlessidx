<?php
/**
 * @var array $listing Current listing (listing-detail.php's scope).
 * Mosaic hero + 2x2 side grid, mirrors PhotoGallery.tsx. The full-screen
 * lightbox (prev/next, thumbnail strip) is markup-only here — behavior
 * lives in assets/js/seamlessidx.js's initGallery(), reading data-index
 * off each trigger and data-photos off the root element. Degrades to "no
 * lightbox, photos just aren't clickable" with JS disabled, same as the
 * rest of this plugin's JS-optional posture.
 */
namespace SeamlessIDX;

if ( ! defined( 'ABSPATH' ) ) exit;

$photos = $listing['photos'] ?? [];
$street = $listing['address']['street'] ?? '';
?>
<?php if ( empty( $photos ) ) : ?>
	<div class="seamlessidx-gallery-empty">
		<?php Icons::the( 'camera', 40 ); ?>
		<p><?php esc_html_e( 'No photos available', 'seamlessidx' ); ?></p>
	</div>
<?php else : ?>
	<div class="seamlessidx-gallery-mosaic" data-photos="<?php echo esc_attr( wp_json_encode( array_map( static fn( $p ) => $p['url'] ?? '', $photos ) ) ); ?>">
		<button type="button" class="seamlessidx-gallery-hero" data-gallery-open="0">
			<?php // The listing page's largest element (Largest Contentful Paint): fetch it first. ?>
			<img src="<?php echo esc_url( $photos[0]['url'] ); ?>" alt="<?php echo esc_attr( $street ); ?>" fetchpriority="high" />
		</button>
		<?php if ( count( $photos ) > 1 ) : ?>
			<div class="seamlessidx-gallery-side">
				<?php foreach ( array_slice( $photos, 1, 4 ) as $i => $photo ) : ?>
					<button type="button" class="seamlessidx-gallery-cell" data-gallery-open="<?php echo (int) ( $i + 1 ); ?>">
						<img src="<?php echo esc_url( $photo['url'] ); ?>" alt="<?php echo esc_attr( $street ); ?>" loading="lazy" />
						<?php if ( $i === 3 && count( $photos ) > 5 ) : ?>
							<span class="seamlessidx-gallery-more">+<?php echo (int) ( count( $photos ) - 5 ); ?></span>
						<?php endif; ?>
					</button>
				<?php endforeach; ?>
			</div>
		<?php endif; ?>
		<button type="button" class="seamlessidx-gallery-viewall" data-gallery-open="0">
			<?php Icons::the( 'camera', 15 ); ?>
			<?php
			echo esc_html(
				sprintf(
					/* translators: %d: total photo count */
					__( 'View All %d Photos', 'seamlessidx' ),
					count( $photos )
				)
			);
			?>
		</button>
	</div>

	<div class="seamlessidx-lightbox" id="seamlessidx-lightbox" hidden>
		<div class="seamlessidx-lightbox-header">
			<span class="seamlessidx-lightbox-count"></span>
			<button type="button" class="seamlessidx-lightbox-close" aria-label="<?php esc_attr_e( 'Close', 'seamlessidx' ); ?>">
				<?php Icons::the( 'x', 22 ); ?>
			</button>
		</div>
		<div class="seamlessidx-lightbox-stage">
			<img class="seamlessidx-lightbox-image" src="" alt="" />
			<button type="button" class="seamlessidx-lightbox-prev" aria-label="<?php esc_attr_e( 'Previous photo', 'seamlessidx' ); ?>"><?php Icons::the( 'chevron-left', 26 ); ?></button>
			<button type="button" class="seamlessidx-lightbox-next" aria-label="<?php esc_attr_e( 'Next photo', 'seamlessidx' ); ?>"><?php Icons::the( 'chevron-right', 26 ); ?></button>
		</div>
		<div class="seamlessidx-lightbox-thumbs"></div>
	</div>
<?php endif; ?>
