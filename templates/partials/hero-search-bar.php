<?php
/**
 * Hero search bar markup for [seamlessidx_search_bar] — see HeroSearch.
 *
 * @var array $template_vars {
 *   @type string   $style         minimal | filters | wide | half.
 *   @type string   $action        The search page URL the form submits to.
 *   @type string   $heading       Title of the "half" style.
 *   @type string   $primary       Validated #rrggbb brand colour.
 *   @type int[]    $price_options Price points for the "filters" style's Max Price.
 *   @type string[] $types         Property types for the "filters" style.
 *   @type array[]  $cities        [ 'label', 'url' ] shortcuts (wide / half only).
 * }
 * Field names (q, max_price, beds, type[]) are the ones Render::build_search_args()
 * reads. Namespaced so the bare Icons:: / Render:: calls resolve.
 */
namespace SeamlessIDX;

if ( ! defined( 'ABSPATH' ) ) exit;

$style         = $template_vars['style'];
$action        = $template_vars['action'];
$heading       = $template_vars['heading'];
$primary       = $template_vars['primary'];
$price_options = $template_vars['price_options'];
$types         = $template_vars['types'];
$cities        = $template_vars['cities'];

$button = '<button class="seamlessidx-hero-button" type="submit">' . Icons::svg( 'search', 16 ) . ' ' . esc_html__( 'Search', 'seamlessidx' ) . '</button>';
?>
<div class="seamlessidx-hero seamlessidx-hero-<?php echo esc_attr( $style ); ?>" style="--seamlessidx-hero-primary:<?php echo esc_attr( $primary ); ?>">
	<form class="seamlessidx-hero-card" method="get" action="<?php echo esc_url( $action ); ?>" role="search">
		<?php if ( 'half' === $style ) : ?>
			<p class="seamlessidx-hero-title"><?php echo esc_html( $heading ); ?></p>
		<?php endif; ?>

		<div class="seamlessidx-hero-row">
			<label class="seamlessidx-hero-field">
				<span class="seamlessidx-hero-sr"><?php esc_html_e( 'Search by city, ZIP, neighborhood or address', 'seamlessidx' ); ?></span>
				<?php Icons::the( 'map-pin', 18, 'seamlessidx-hero-icon' ); ?>
				<input type="search" name="q" placeholder="<?php esc_attr_e( 'City, ZIP, neighborhood, or address', 'seamlessidx' ); ?>" autocomplete="off" />
			</label>
			<?php if ( 'filters' !== $style ) echo $button; // phpcs:ignore WordPress.Security.EscapeOutput -- built from escaped parts above ?>
		</div>

		<?php if ( 'filters' === $style ) : ?>
			<div class="seamlessidx-hero-row seamlessidx-hero-selects">
				<label>
					<span class="seamlessidx-hero-sr"><?php esc_html_e( 'Maximum price', 'seamlessidx' ); ?></span>
					<select name="max_price">
						<option value=""><?php esc_html_e( 'Max price', 'seamlessidx' ); ?></option>
						<?php foreach ( $price_options as $price ) : ?>
							<option value="<?php echo esc_attr( $price ); ?>">
								<?php /* translators: %s: abbreviated price such as $500K */ echo esc_html( sprintf( __( 'Up to %s', 'seamlessidx' ), Render::format_price_option( $price ) ) ); ?>
							</option>
						<?php endforeach; ?>
					</select>
				</label>
				<label>
					<span class="seamlessidx-hero-sr"><?php esc_html_e( 'Bedrooms', 'seamlessidx' ); ?></span>
					<select name="beds">
						<option value=""><?php esc_html_e( 'Beds', 'seamlessidx' ); ?></option>
						<?php for ( $i = 1; $i <= 5; $i++ ) : ?>
							<option value="<?php echo esc_attr( $i ); ?>">
								<?php /* translators: %d: minimum number of bedrooms */ echo esc_html( sprintf( __( '%d+ beds', 'seamlessidx' ), $i ) ); ?>
							</option>
						<?php endfor; ?>
					</select>
				</label>
				<label>
					<span class="seamlessidx-hero-sr"><?php esc_html_e( 'Property type', 'seamlessidx' ); ?></span>
					<select name="type[]">
						<option value=""><?php esc_html_e( 'Property type', 'seamlessidx' ); ?></option>
						<?php foreach ( $types as $type ) : ?>
							<option value="<?php echo esc_attr( $type ); ?>"><?php echo esc_html( $type ); ?></option>
						<?php endforeach; ?>
					</select>
				</label>
				<?php echo $button; // phpcs:ignore WordPress.Security.EscapeOutput -- built from escaped parts above ?>
			</div>
		<?php endif; ?>
	</form>

	<?php if ( ! empty( $cities ) ) : ?>
		<ul class="seamlessidx-hero-cities">
			<?php foreach ( $cities as $city ) : ?>
				<li><a href="<?php echo esc_url( $city['url'] ); ?>"><?php echo esc_html( $city['label'] ); ?></a></li>
			<?php endforeach; ?>
		</ul>
	<?php endif; ?>
</div>
