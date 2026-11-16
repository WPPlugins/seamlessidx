<?php
/**
 * @var array $listing Current listing (listing-detail.php's scope).
 * Mirrors FeaturesGrid.tsx's tabbed layout, but via a CSS-only "radio tabs"
 * technique (hidden radio inputs + `:checked ~ .panel` sibling selectors —
 * see the .seamlessidx-features-* rules in assets/css/seamlessidx.css)
 * instead of React state, so tab switching needs no JS at all.
 */
namespace SeamlessIDX;

if ( ! defined( 'ABSPATH' ) ) exit;

$features = $listing['features'] ?? [ 'interior' => [], 'exterior' => [], 'community' => [] ];
$details  = $listing['details'] ?? [];

$system_details = array_filter( [
	/* translators: %s: cooling type. */
	! empty( $details['coolingType'] ) ? sprintf( __( 'Cooling: %s', 'seamlessidx' ), $details['coolingType'] ) : null,
	/* translators: %s: heating type. */
	! empty( $details['heatingType'] ) ? sprintf( __( 'Heating: %s', 'seamlessidx' ), $details['heatingType'] ) : null,
	/* translators: %s: roof type. */
	! empty( $details['roofType'] ) ? sprintf( __( 'Roof: %s', 'seamlessidx' ), $details['roofType'] ) : null,
	/* translators: %s: construction materials. */
	! empty( $details['constructionMaterials'] ) ? sprintf( __( 'Construction: %s', 'seamlessidx' ), implode( ', ', $details['constructionMaterials'] ) ) : null,
	/* translators: %s: parking description. */
	! empty( $details['parkingDescription'] ) ? sprintf( __( 'Parking: %s', 'seamlessidx' ), $details['parkingDescription'] ) : null,
	/* translators: %s: lot description. */
	! empty( $details['lotDescription'] ) ? sprintf( __( 'Lot: %s', 'seamlessidx' ), $details['lotDescription'] ) : null,
	/* translators: %s: zoning. */
	! empty( $details['zoning'] ) ? sprintf( __( 'Zoning: %s', 'seamlessidx' ), $details['zoning'] ) : null,
] );

$tabs = [
	'interior'  => [ __( 'Interior', 'seamlessidx' ), $features['interior'] ?? [] ],
	'exterior'  => [ __( 'Exterior', 'seamlessidx' ), $features['exterior'] ?? [] ],
	'community' => [ __( 'Community', 'seamlessidx' ), $features['community'] ?? [] ],
	'systems'   => [ __( 'Systems', 'seamlessidx' ), array_values( $system_details ) ],
];
$tabs = array_filter( $tabs, static fn( $t ) => ! empty( $t[1] ) );

if ( empty( $tabs ) ) {
	return;
}

$first_key = array_key_first( $tabs );
?>
<div class="seamlessidx-block seamlessidx-features">
	<h2 class="seamlessidx-block-heading"><?php esc_html_e( 'Features & Amenities', 'seamlessidx' ); ?></h2>

	<div class="seamlessidx-features-tabs">
		<?php foreach ( $tabs as $key => [ $label, $items ] ) : ?>
			<input
				type="radio"
				name="seamlessidx-feature-tab"
				id="seamlessidx-tab-<?php echo esc_attr( $key ); ?>"
				class="seamlessidx-features-radio"
				<?php checked( $key, $first_key ); ?>
			/>
		<?php endforeach; ?>

		<div class="seamlessidx-features-tablist">
			<?php foreach ( $tabs as $key => [ $label, $items ] ) : ?>
				<label for="seamlessidx-tab-<?php echo esc_attr( $key ); ?>" class="seamlessidx-features-tablabel" data-tab="<?php echo esc_attr( $key ); ?>">
					<?php echo esc_html( $label ); ?>
					<span class="seamlessidx-features-count"><?php echo (int) count( $items ); ?></span>
				</label>
			<?php endforeach; ?>
		</div>

		<?php foreach ( $tabs as $key => [ $label, $items ] ) : ?>
			<div class="seamlessidx-features-panel" data-panel="<?php echo esc_attr( $key ); ?>">
				<ul>
					<?php foreach ( $items as $item ) : ?>
						<li><?php Icons::the( 'check', 15 ); ?><?php echo esc_html( $item ); ?></li>
					<?php endforeach; ?>
				</ul>
			</div>
		<?php endforeach; ?>
	</div>
</div>
