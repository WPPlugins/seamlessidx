<?php
/**
 * @var array $template_vars {brand, args, ...}
 * Visually and behaviorally mirrors the platform's own filter bar
 * (src/components/search/SearchFilters.tsx) as closely as a fully
 * server-rendered, JS-optional page reasonably can: single-value picks
 * (status, beds, baths, property type) are plain merged-query links, no
 * different from search-results.php's own pagination links — no JS
 * required, works with JS disabled. Price and the numeric "More filters"
 * fields use real form controls (a <select>/<input> can't be a link) with
 * an Apply button as the no-JS fallback; the `onchange="this.form.submit()"`
 * on the two price selects is a pure progressive enhancement on top of that,
 * not a requirement.
 *
 * Price dropdown options come from $brand['priceOptions'] — the client's
 * own curated subset from their SeamlessIDX dashboard, never hardcoded
 * here. See includes/class-plugin.php's docblock for why: this plugin
 * must never invent its own settings that duplicate the dashboard.
 * Namespaced — see search-results.php's docblock for why bare
 * Rewrite::/Render:: calls below need this.
 */
namespace SeamlessIDX;

if ( ! defined( 'ABSPATH' ) ) exit;

$brand = $template_vars['brand'];
$args  = $template_vars['args'];

$price_options = ! empty( $brand['priceOptions'] ) && is_array( $brand['priceOptions'] ) ? $brand['priceOptions'] : [];
sort( $price_options );

$selected_types = ! empty( $args['propertyType'] ) ? explode( ',', $args['propertyType'] ) : [];

// Not an API filter (Render::build_search_args() never reads it) — a purely
// WP-side display toggle, read straight from $_GET the same way
// search-results.php reads it to decide whether to render the map.
// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Read-only search parameter.
$view = ( isset( $_GET['view'] ) && $_GET['view'] === 'grid' ) ? 'grid' : 'map';

// WP-side ($_GET) key => current value, mirrored from the API-side $args
// (see Render::build_search_args()) — the source of truth for every link
// and form field below, so changing one filter never drops the others.
$current_query_args = [
	'q'                  => $args['q'] ?? '',
	'min_price'          => $args['minPrice'] ?? '',
	'max_price'          => $args['maxPrice'] ?? '',
	'beds'               => $args['minBeds'] ?? '',
	'baths'              => $args['minBaths'] ?? '',
	'status'             => $args['status'] ?? '',
	'type'               => $selected_types,
	'min_year_built'     => $args['minYearBuilt'] ?? '',
	'max_days_on_market' => $args['maxDaysOnMarket'] ?? '',
	'pool'               => $args['pool'] ?? '',
	'garage'             => $args['garage'] ?? '',
	'open_house'         => isset( $args['openHouse'] ) ? '1' : '',
	'virtual_tour'       => isset( $args['virtualTour'] ) ? '1' : '',
	'max_payment'        => $args['maxPayment'] ?? '',
	'down'               => $args['down'] ?? '',
	'rate'               => $args['rate'] ?? '',
	'view'               => $view === 'grid' ? 'grid' : '',
];

$build_url = static function ( array $overrides ) use ( $current_query_args ) {
	$merged = array_merge( $current_query_args, $overrides );
	$merged = array_filter(
		$merged,
		static function ( $v ) {
			return is_array( $v ) ? count( $v ) > 0 : $v !== '' && $v !== null && $v !== false;
		}
	);
	return Rewrite::search_url( $merged );
};

// 'view' is display-only, not a filter — excluded here so switching to grid
// view alone doesn't make an unrelated "Clear" button appear.
$has_filters = (bool) array_filter(
	array_diff_key( $current_query_args, [ 'view' => true ] ),
	static function ( $v ) {
		return is_array( $v ) ? count( $v ) > 0 : $v !== '';
	}
);

// Key "Closed" (not "Sold") matches the raw RESO StandardStatus the
// platform's own Listing.status column stores — "Sold" is only ever this
// label. Matches SearchFilters.tsx's own STATUS_OPTIONS exactly.
$status_options = [
	''        => __( 'Any status', 'seamlessidx' ),
	'Active'  => __( 'Active', 'seamlessidx' ),
	'Pending' => __( 'Pending', 'seamlessidx' ),
	'Closed'  => __( 'Sold', 'seamlessidx' ),
];
// Default label is "For Sale" (not the "Any status" option text) when no
// status filter is active, matching SearchFilters.tsx's own statusLabel.
$status_label = empty( $args['status'] )
	? __( 'For Sale', 'seamlessidx' )
	: ( $status_options[ $args['status'] ] ?? __( 'For Sale', 'seamlessidx' ) );

$price_label = __( 'Price', 'seamlessidx' );
if ( ! empty( $args['minPrice'] ) && ! empty( $args['maxPrice'] ) ) {
	$price_label = Render::format_price_option( $args['minPrice'] ) . ' - ' . Render::format_price_option( $args['maxPrice'] );
} elseif ( ! empty( $args['minPrice'] ) ) {
	$price_label = Render::format_price_option( $args['minPrice'] ) . '+';
} elseif ( ! empty( $args['maxPrice'] ) ) {
	/* translators: %s: max price, e.g. "$500K" */
	$price_label = sprintf( __( 'Up to %s', 'seamlessidx' ), Render::format_price_option( $args['maxPrice'] ) );
}

$beds_baths_label = __( 'Beds & baths', 'seamlessidx' );
if ( ! empty( $args['minBeds'] ) || ! empty( $args['minBaths'] ) ) {
	$parts = [];
	if ( ! empty( $args['minBeds'] ) ) {
		/* translators: %s: minimum bedroom count */
		$parts[] = sprintf( __( '%s+ bd', 'seamlessidx' ), $args['minBeds'] );
	}
	if ( ! empty( $args['minBaths'] ) ) {
		/* translators: %s: minimum bathroom count */
		$parts[] = sprintf( __( '%s+ ba', 'seamlessidx' ), $args['minBaths'] );
	}
	$beds_baths_label = implode( ', ', $parts );
}

$type_options = [ 'Single Family', 'Condo', 'Townhouse', 'Multi-Family', 'Land' ];
$type_label   = __( 'Property type', 'seamlessidx' );
if ( count( $selected_types ) === 1 ) {
	$type_label = $selected_types[0];
} elseif ( count( $selected_types ) > 1 ) {
	/* translators: %d: number of property types selected */
	$type_label = sprintf( __( '%d types', 'seamlessidx' ), count( $selected_types ) );
}

$more_count = count( array_filter( [
	$args['minYearBuilt'] ?? '',
	$args['maxDaysOnMarket'] ?? '',
	$args['pool'] ?? '',
	$args['garage'] ?? '',
	$args['openHouse'] ?? '',
	$args['virtualTour'] ?? '',
] ) );

// Same defaults and down payment choices as the hosted site's lib/payment.ts.
$has_payment_search = Render::has_feature( $brand, 'paymentSearch' );
$payment_down       = $args['down'] ?? 20;
$payment_rate       = $args['rate'] ?? 7;
?>
<div class="seamlessidx-filterbar">
	<form class="seamlessidx-filterbar-form" method="get" action="<?php echo esc_url( Rewrite::search_url() ); ?>">
		<?php
		// The status/beds/baths/type pills below are plain links (full merged
		// URLs, not form fields — see $build_url()), so a real <form> submit
		// (the price selects' auto-submit, or an Apply button) wouldn't know
		// about them and would silently drop them from the query string.
		// Mirror the current values as hidden fields so every submission path
		// carries the complete filter state either way.
		?>
		<input type="hidden" name="status" value="<?php echo esc_attr( $args['status'] ?? '' ); ?>" />
		<input type="hidden" name="beds" value="<?php echo esc_attr( $args['minBeds'] ?? '' ); ?>" />
		<input type="hidden" name="baths" value="<?php echo esc_attr( $args['minBaths'] ?? '' ); ?>" />
		<?php foreach ( $selected_types as $t ) : ?>
			<input type="hidden" name="type[]" value="<?php echo esc_attr( $t ); ?>" />
		<?php endforeach; ?>

		<div class="seamlessidx-filterbar-row">

			<div class="seamlessidx-search-field">
				<?php Icons::the( 'search', 15 ); ?>
				<input
					type="text"
					name="q"
					value="<?php echo esc_attr( $args['q'] ?? '' ); ?>"
					placeholder="<?php esc_attr_e( 'Address, neighborhood, city, zip', 'seamlessidx' ); ?>"
				/>
			</div>

			<details class="seamlessidx-dd">
				<summary class="seamlessidx-pill<?php echo ! empty( $args['status'] ) ? ' is-active' : ''; ?>">
					<?php echo esc_html( $status_label ); ?> <?php Icons::the( 'chevron-down', 14, 'seamlessidx-chevron' ); ?>
				</summary>
				<div class="seamlessidx-panel seamlessidx-panel-list">
					<?php foreach ( $status_options as $value => $label ) : ?>
						<a
							class="seamlessidx-panel-link<?php echo ( $args['status'] ?? '' ) === $value ? ' is-selected' : ''; ?>"
							href="<?php echo esc_url( $build_url( [ 'status' => $value ] ) ); ?>"
						><?php echo esc_html( $label ); ?></a>
					<?php endforeach; ?>
				</div>
			</details>

			<details class="seamlessidx-dd">
				<summary class="seamlessidx-pill<?php echo ( ! empty( $args['minPrice'] ) || ! empty( $args['maxPrice'] ) ) ? ' is-active' : ''; ?>">
					<?php echo esc_html( $price_label ); ?> <?php Icons::the( 'chevron-down', 14, 'seamlessidx-chevron' ); ?>
				</summary>
				<div class="seamlessidx-panel seamlessidx-panel-price">
					<div class="seamlessidx-panel-grid-2">
						<div class="seamlessidx-panel-field">
							<label for="seamlessidx-min-price"><?php esc_html_e( 'Min Price', 'seamlessidx' ); ?></label>
							<select id="seamlessidx-min-price" name="min_price" onchange="this.form.submit()">
								<option value=""><?php esc_html_e( 'No Min', 'seamlessidx' ); ?></option>
								<?php foreach ( $price_options as $price ) : ?>
									<option value="<?php echo esc_attr( $price ); ?>" <?php selected( isset( $args['minPrice'] ) ? (int) $args['minPrice'] : null, $price ); ?>>
										<?php echo esc_html( Render::format_price_option( $price ) ); ?>
									</option>
								<?php endforeach; ?>
							</select>
						</div>
						<div class="seamlessidx-panel-field">
							<label for="seamlessidx-max-price"><?php esc_html_e( 'Max Price', 'seamlessidx' ); ?></label>
							<select id="seamlessidx-max-price" name="max_price" onchange="this.form.submit()">
								<option value=""><?php esc_html_e( 'No Max', 'seamlessidx' ); ?></option>
								<?php foreach ( $price_options as $price ) : ?>
									<option value="<?php echo esc_attr( $price ); ?>" <?php selected( isset( $args['maxPrice'] ) ? (int) $args['maxPrice'] : null, $price ); ?>>
										<?php echo esc_html( Render::format_price_option( $price ) ); ?>
									</option>
								<?php endforeach; ?>
							</select>
						</div>
					</div>
					<button type="submit" class="seamlessidx-panel-apply"><?php esc_html_e( 'Apply', 'seamlessidx' ); ?></button>
				</div>
			</details>

			<?php if ( $has_payment_search ) : ?>
				<details class="seamlessidx-dd">
					<summary class="seamlessidx-pill<?php echo ! empty( $args['maxPayment'] ) ? ' is-active' : ''; ?>">
						<?php Icons::the( 'wallet', 14 ); ?>
						<?php
						echo esc_html(
							! empty( $args['maxPayment'] )
								/* translators: %s: monthly budget, e.g. "$2,500" */
								? sprintf( __( 'Up to %s/mo', 'seamlessidx' ), Render::format_price( $args['maxPayment'] ) )
								: __( 'Monthly payment', 'seamlessidx' )
						);
						?>
						<?php Icons::the( 'chevron-down', 14, 'seamlessidx-chevron' ); ?>
					</summary>
					<div class="seamlessidx-panel seamlessidx-panel-more seamlessidx-panel-payment">
						<p class="seamlessidx-panel-hint"><?php esc_html_e( 'Homes whose estimated payment fits your budget.', 'seamlessidx' ); ?></p>
						<div class="seamlessidx-panel-field">
							<label for="seamlessidx-max-payment"><?php esc_html_e( 'Max per month', 'seamlessidx' ); ?></label>
							<input
								type="text"
								inputmode="numeric"
								id="seamlessidx-max-payment"
								name="max_payment"
								value="<?php echo esc_attr( $args['maxPayment'] ?? '' ); ?>"
								placeholder="<?php esc_attr_e( 'e.g. 2500', 'seamlessidx' ); ?>"
							/>
						</div>
						<div class="seamlessidx-panel-grid-2">
							<div class="seamlessidx-panel-field">
								<label for="seamlessidx-payment-down"><?php esc_html_e( 'Down payment', 'seamlessidx' ); ?></label>
								<select id="seamlessidx-payment-down" name="down">
									<?php foreach ( [ 3.5, 5, 10, 15, 20, 25 ] as $down_option ) : ?>
										<option value="<?php echo esc_attr( $down_option ); ?>" <?php selected( (float) $payment_down, (float) $down_option ); ?>><?php echo esc_html( $down_option ); ?>%</option>
									<?php endforeach; ?>
								</select>
							</div>
							<div class="seamlessidx-panel-field">
								<label for="seamlessidx-payment-rate"><?php esc_html_e( 'Rate (%)', 'seamlessidx' ); ?></label>
								<input type="number" step="0.1" min="0.1" max="20" id="seamlessidx-payment-rate" name="rate" value="<?php echo esc_attr( $payment_rate ); ?>" />
							</div>
						</div>
						<button type="submit" class="seamlessidx-panel-apply"><?php esc_html_e( 'Apply', 'seamlessidx' ); ?></button>
					</div>
				</details>
			<?php endif; ?>

			<details class="seamlessidx-dd">
				<summary class="seamlessidx-pill<?php echo ( ! empty( $args['minBeds'] ) || ! empty( $args['minBaths'] ) ) ? ' is-active' : ''; ?>">
					<?php echo esc_html( $beds_baths_label ); ?> <?php Icons::the( 'chevron-down', 14, 'seamlessidx-chevron' ); ?>
				</summary>
				<div class="seamlessidx-panel seamlessidx-panel-quickpicks">
					<div class="seamlessidx-quickpick-group">
						<span class="seamlessidx-panel-label"><?php esc_html_e( 'Min Beds', 'seamlessidx' ); ?></span>
						<div class="seamlessidx-quickpick-row">
							<?php foreach ( [ '' => __( 'Any', 'seamlessidx' ), '1' => '1+', '2' => '2+', '3' => '3+', '4' => '4+', '5' => '5+' ] as $val => $label ) : ?>
								<a
									class="seamlessidx-quickpick<?php echo (string) ( $args['minBeds'] ?? '' ) === $val ? ' is-selected' : ''; ?>"
									href="<?php echo esc_url( $build_url( [ 'beds' => $val ] ) ); ?>"
								><?php echo esc_html( $label ); ?></a>
							<?php endforeach; ?>
						</div>
					</div>
					<div class="seamlessidx-quickpick-group">
						<span class="seamlessidx-panel-label"><?php esc_html_e( 'Min Baths', 'seamlessidx' ); ?></span>
						<div class="seamlessidx-quickpick-row">
							<?php foreach ( [ '' => __( 'Any', 'seamlessidx' ), '1' => '1+', '2' => '2+', '3' => '3+', '4' => '4+' ] as $val => $label ) : ?>
								<a
									class="seamlessidx-quickpick<?php echo (string) ( $args['minBaths'] ?? '' ) === $val ? ' is-selected' : ''; ?>"
									href="<?php echo esc_url( $build_url( [ 'baths' => $val ] ) ); ?>"
								><?php echo esc_html( $label ); ?></a>
							<?php endforeach; ?>
						</div>
					</div>
				</div>
			</details>

			<details class="seamlessidx-dd">
				<summary class="seamlessidx-pill<?php echo count( $selected_types ) > 0 ? ' is-active' : ''; ?>">
					<?php echo esc_html( $type_label ); ?> <?php Icons::the( 'chevron-down', 14, 'seamlessidx-chevron' ); ?>
				</summary>
				<div class="seamlessidx-panel seamlessidx-panel-list">
					<?php foreach ( $type_options as $t ) :
						$active      = in_array( $t, $selected_types, true );
						$next_types  = $active
							? array_values( array_diff( $selected_types, [ $t ] ) )
							: array_merge( $selected_types, [ $t ] );
						?>
						<a
							class="seamlessidx-panel-link seamlessidx-panel-link-check<?php echo $active ? ' is-selected' : ''; ?>"
							href="<?php echo esc_url( $build_url( [ 'type' => $next_types ] ) ); ?>"
						>
							<span class="seamlessidx-check-box"><?php if ( $active ) { Icons::the( 'check', 12 ); } ?></span>
							<?php echo esc_html( $t ); ?>
						</a>
					<?php endforeach; ?>
				</div>
			</details>

			<details class="seamlessidx-dd">
				<summary class="seamlessidx-pill<?php echo $more_count > 0 ? ' is-active' : ''; ?>">
					<?php Icons::the( 'sliders-horizontal', 14 ); ?>
					<?php esc_html_e( 'Filters', 'seamlessidx' ); ?>
					<?php if ( $more_count > 0 ) : ?>
						<span class="seamlessidx-pill-count"><?php echo (int) $more_count; ?></span>
					<?php endif; ?>
					<?php Icons::the( 'chevron-down', 14, 'seamlessidx-chevron' ); ?>
				</summary>
				<div class="seamlessidx-panel seamlessidx-panel-more">
					<div class="seamlessidx-panel-field">
						<label for="seamlessidx-min-year"><?php esc_html_e( 'Min Year Built', 'seamlessidx' ); ?></label>
						<input
							type="number"
							id="seamlessidx-min-year"
							name="min_year_built"
							value="<?php echo esc_attr( $args['minYearBuilt'] ?? '' ); ?>"
							placeholder="<?php esc_attr_e( 'e.g. 2000', 'seamlessidx' ); ?>"
						/>
					</div>
					<div class="seamlessidx-panel-field">
						<label for="seamlessidx-max-dom"><?php esc_html_e( 'Max Days on Market', 'seamlessidx' ); ?></label>
						<input
							type="number"
							id="seamlessidx-max-dom"
							name="max_days_on_market"
							value="<?php echo esc_attr( $args['maxDaysOnMarket'] ?? '' ); ?>"
							placeholder="<?php esc_attr_e( 'e.g. 30', 'seamlessidx' ); ?>"
						/>
					</div>
					<div class="seamlessidx-panel-checks">
						<label>
							<input type="checkbox" name="pool" value="1" <?php checked( ! empty( $args['pool'] ) ); ?> />
							<?php esc_html_e( 'Pool', 'seamlessidx' ); ?>
						</label>
						<label>
							<input type="checkbox" name="garage" value="1" <?php checked( ! empty( $args['garage'] ) ); ?> />
							<?php esc_html_e( 'Garage', 'seamlessidx' ); ?>
						</label>
						<?php if ( Render::has_feature( $brand, 'openHouses' ) ) : ?>
							<label>
								<input type="checkbox" name="open_house" value="1" <?php checked( ! empty( $args['openHouse'] ) ); ?> />
								<?php esc_html_e( 'Open house', 'seamlessidx' ); ?>
							</label>
						<?php endif; ?>
						<?php if ( Render::has_feature( $brand, 'virtualTours' ) ) : ?>
							<label>
								<input type="checkbox" name="virtual_tour" value="1" <?php checked( ! empty( $args['virtualTour'] ) ); ?> />
								<?php esc_html_e( 'Virtual tour', 'seamlessidx' ); ?>
							</label>
						<?php endif; ?>
					</div>
					<button type="submit" class="seamlessidx-panel-apply"><?php esc_html_e( 'Apply', 'seamlessidx' ); ?></button>
				</div>
			</details>

			<?php if ( $has_filters ) : ?>
				<a class="seamlessidx-clear" href="<?php echo esc_url( Rewrite::search_url( $view === 'grid' ? [ 'view' => 'grid' ] : [] ) ); ?>">
					<?php Icons::the( 'x', 14 ); ?> <?php esc_html_e( 'Clear', 'seamlessidx' ); ?>
				</a>
			<?php endif; ?>

			<div class="seamlessidx-view-toggle">
				<a
					class="seamlessidx-view-toggle-btn<?php echo $view === 'grid' ? ' is-active' : ''; ?>"
					href="<?php echo esc_url( $build_url( [ 'view' => 'grid' ] ) ); ?>"
					title="<?php esc_attr_e( 'Grid view', 'seamlessidx' ); ?>"
				>
					<?php Icons::the( 'layout-grid', 15 ); ?>
					<span class="seamlessidx-view-toggle-label"><?php esc_html_e( 'Grid', 'seamlessidx' ); ?></span>
				</a>
				<a
					class="seamlessidx-view-toggle-btn<?php echo $view === 'map' ? ' is-active' : ''; ?>"
					href="<?php echo esc_url( $build_url( [ 'view' => '' ] ) ); ?>"
					title="<?php esc_attr_e( 'Map view', 'seamlessidx' ); ?>"
				>
					<?php Icons::the( 'map', 15 ); ?>
					<span class="seamlessidx-view-toggle-label"><?php esc_html_e( 'Map', 'seamlessidx' ); ?></span>
				</a>
			</div>

		</div>
	</form>
</div>
