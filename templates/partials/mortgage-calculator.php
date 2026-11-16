<?php
/**
 * @var array $listing Current listing (listing-detail.php's scope).
 * Pure client-side arithmetic (standard amortization formula) — mirrors
 * MortgageCalculator.tsx's calculation exactly (see assets/js/seamlessidx.js's
 * initMortgageCalculator()), needs no API call at all, so it works even if
 * SeamlessIDX itself is unreachable.
 */
namespace SeamlessIDX;

if ( ! defined( 'ABSPATH' ) ) exit;

$price = (int) ( $listing['listPrice'] ?? 0 );
?>
<div class="seamlessidx-block seamlessidx-mortgage" data-list-price="<?php echo (int) $price; ?>">
	<h2 class="seamlessidx-block-heading">
		<?php Icons::the( 'calculator', 18 ); ?>
		<?php esc_html_e( 'Mortgage Calculator', 'seamlessidx' ); ?>
	</h2>
	<p class="seamlessidx-block-subheading"><?php esc_html_e( 'Estimate only — contact a lender for accurate quotes.', 'seamlessidx' ); ?></p>

	<div class="seamlessidx-mortgage-field">
		<div class="seamlessidx-mortgage-field-row">
			<label for="sidx-m-price"><?php esc_html_e( 'Home Price', 'seamlessidx' ); ?></label>
			<span data-out="price"></span>
		</div>
		<input type="range" id="sidx-m-price" min="50000" max="2000000" step="5000" value="<?php echo (int) $price; ?>" />
	</div>

	<div class="seamlessidx-mortgage-field">
		<div class="seamlessidx-mortgage-field-row">
			<label for="sidx-m-down"><?php esc_html_e( 'Down Payment', 'seamlessidx' ); ?></label>
			<span data-out="down"></span>
		</div>
		<input type="range" id="sidx-m-down" min="3" max="50" step="1" value="20" />
	</div>

	<div class="seamlessidx-mortgage-field">
		<div class="seamlessidx-mortgage-field-row">
			<label for="sidx-m-rate"><?php esc_html_e( 'Interest Rate', 'seamlessidx' ); ?></label>
			<span data-out="rate"></span>
		</div>
		<input type="range" id="sidx-m-rate" min="3" max="12" step="0.1" value="7.0" />
	</div>

	<div class="seamlessidx-mortgage-field">
		<div class="seamlessidx-mortgage-field-row">
			<label><?php esc_html_e( 'Loan Term', 'seamlessidx' ); ?></label>
			<span data-out="years"></span>
		</div>
		<div class="seamlessidx-mortgage-years">
			<?php foreach ( [ 10, 15, 20, 30 ] as $y ) : ?>
				<button type="button" class="seamlessidx-mortgage-year-btn<?php echo $y === 30 ? ' is-active' : ''; ?>" data-years="<?php echo (int) $y; ?>"><?php echo (int) $y; ?>yr</button>
			<?php endforeach; ?>
		</div>
	</div>

	<div class="seamlessidx-mortgage-result">
		<p class="seamlessidx-mortgage-result-label"><?php esc_html_e( 'Estimated Monthly Payment', 'seamlessidx' ); ?></p>
		<p class="seamlessidx-mortgage-result-value" data-out="monthly"></p>
		<p class="seamlessidx-mortgage-result-hint"><?php esc_html_e( 'Principal & interest only. Does not include taxes, HOA, or insurance.', 'seamlessidx' ); ?></p>
	</div>
</div>
