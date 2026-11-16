<?php
/**
 * @var array $template_vars {brand: array|null}
 *
 * Same wording as the hosted site's src/app/listing-terms/page.tsx. MLS Grid's
 * AI Use Addendum (4a) requires end-user terms that prohibit scraping and use
 * of MLS data by AI tools that don't follow its rules. Keep the two in step.
 */
namespace SeamlessIDX;

if ( ! defined( 'ABSPATH' ) ) exit;

$brand = $template_vars['brand'];
$name  = is_array( $brand ) && ! empty( $brand['name'] ) ? $brand['name'] : get_bloginfo( 'name' );
?>
<div class="seamlessidx seamlessidx-terms">
	<h1><?php esc_html_e( 'Listing Data Terms', 'seamlessidx' ); ?></h1>
	<p class="seamlessidx-terms-subtitle">
		<?php
		/* translators: %s: business name */
		echo esc_html( sprintf( __( 'For the property listings shown on %s\'s website.', 'seamlessidx' ), $name ) );
		?>
	</p>

	<h2><?php esc_html_e( 'Personal, non-commercial use', 'seamlessidx' ); ?></h2>
	<p><?php esc_html_e( 'Listing information on this site is provided by the multiple listing service (MLS) for consumers\' personal, non-commercial use, and may not be used for any purpose other than to identify prospective properties you may be interested in purchasing or renting. Information is deemed reliable but not guaranteed and should be independently verified.', 'seamlessidx' ); ?></p>

	<h2><?php esc_html_e( 'No scraping or automated collection', 'seamlessidx' ); ?></h2>
	<p><?php esc_html_e( 'You may not copy, scrape, crawl, harvest, bulk-download or otherwise collect listing data from this site by automated means, or republish, resell or redistribute it.', 'seamlessidx' ); ?></p>

	<h2><?php esc_html_e( 'Artificial intelligence', 'seamlessidx' ); ?></h2>
	<p><?php esc_html_e( 'You may not use listing data from this site with any artificial intelligence tool — including large language models, generative AI and machine learning systems — or use it to train, fine-tune, embed into or otherwise improve any such tool, except as permitted by the MLS\'s data license. Any AI features on this site are provided under that license; their responses are generated automatically and should be verified independently.', 'seamlessidx' ); ?></p>

	<h2><?php esc_html_e( 'Ownership', 'seamlessidx' ); ?></h2>
	<p><?php esc_html_e( 'Listing data remains the property of the MLS and the listing brokerages. Each listing identifies the brokerage that holds it.', 'seamlessidx' ); ?></p>
</div>
