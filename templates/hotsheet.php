<?php
/**
 * @var array $template_vars {hotsheet, listings, show_title}
 * [seamlessidx_hotsheet] output (includes/class-hotsheet-shortcode.php):
 * the hotsheet's homes as ordinary page HTML, using the search page's
 * listing cards — linking to this site's listing pages (or the client's own
 * link template), with the MLS attribution line and without the save button.
 */
namespace SeamlessIDX;

if ( ! defined( 'ABSPATH' ) ) exit;

$seamlessidx_hs       = $template_vars['hotsheet'];
$seamlessidx_listings = array_values( $template_vars['listings'] );
$seamlessidx_template = ! empty( $seamlessidx_hs['clickThroughUrl'] ) ? (string) $seamlessidx_hs['clickThroughUrl'] : '';
$seamlessidx_has_sold = false;
?>
<div class="seamlessidx seamlessidx-hotsheet">
	<?php if ( ! empty( $template_vars['show_title'] ) && ! empty( $seamlessidx_hs['name'] ) ) : ?>
		<h2 class="seamlessidx-hotsheet-title"><?php echo esc_html( $seamlessidx_hs['name'] ); ?></h2>
	<?php endif; ?>

	<?php if ( ! empty( $seamlessidx_hs['sampleData'] ) ) : ?>
		<p class="seamlessidx-hotsheet-sample"><?php esc_html_e( 'Sample homes — your own listings appear here once your MLS is connected.', 'seamlessidx' ); ?></p>
	<?php endif; ?>

	<?php if ( empty( $seamlessidx_listings ) ) : ?>
		<p class="seamlessidx-hotsheet-empty">
			<?php echo esc_html( ( $seamlessidx_hs['displayStyle'] ?? '' ) === 'sold' ? __( 'No recent sales match yet.', 'seamlessidx' ) : __( 'No homes match right now — check back soon.', 'seamlessidx' ) ); ?>
		</p>
	<?php else : ?>
		<div class="seamlessidx-grid">
			<?php
			$seamlessidx_card_no_save     = true;
			$seamlessidx_card_attribution = true;
			foreach ( $seamlessidx_listings as $seamlessidx_i => $listing ) :
				// Cards 1-3 load right away (they may be the page's main image),
				// the rest lazily — never a high-priority fetch: the hotsheet is
				// one part of someone else's page.
				$seamlessidx_card_index = $seamlessidx_i < 3 ? 1 : 99;
				$seamlessidx_card_href  = $seamlessidx_template !== '' && ! empty( $listing['mlsId'] )
					? str_replace( '{mlsId}', rawurlencode( (string) $listing['mlsId'] ), $seamlessidx_template )
					: '';
				if ( ( $listing['status'] ?? '' ) === 'Closed' ) {
					$seamlessidx_has_sold = true;
				}
				include SEAMLESSIDX_PATH . 'templates/partials/listing-card.php';
			endforeach;
			?>
		</div>
		<?php if ( $seamlessidx_has_sold ) : ?>
			<p class="seamlessidx-hotsheet-disclaimer"><?php echo esc_html( HotsheetShortcode::SOLD_DISCLAIMER ); ?></p>
		<?php endif; ?>
	<?php endif; ?>

	<?php if ( ! empty( $seamlessidx_hs['linkToFull'] ) && ! empty( $seamlessidx_listings ) ) : ?>
		<p class="seamlessidx-hotsheet-more">
			<a class="seamlessidx-hotsheet-button" href="<?php echo esc_url( Rewrite::search_url( is_array( $seamlessidx_hs['seeAllQuery'] ?? null ) ? $seamlessidx_hs['seeAllQuery'] : [] ) ); ?>">
				<?php echo esc_html( ! empty( $seamlessidx_hs['customButtonText'] ) ? $seamlessidx_hs['customButtonText'] : __( 'See all homes', 'seamlessidx' ) ); ?>
			</a>
		</p>
	<?php endif; ?>

	<?php include SEAMLESSIDX_PATH . 'templates/partials/listing-terms-link.php'; ?>
</div>
