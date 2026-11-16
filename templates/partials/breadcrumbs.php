<?php
/**
 * @var array $listing Current listing (listing-detail.php's scope).
 * Despite the filename (kept to avoid an include-path churn across the
 * plugin), this renders the sticky nav bar at the top of the listing detail
 * page — "Back to Results" + the current street address — mirroring
 * ListingDetailClient.tsx's own breadcrumb nav. No prev/next listing links:
 * those depend on which search a visitor arrived from, which this fully
 * stateless, server-rendered page has no way to know.
 * Namespaced — see search-results.php's docblock for why bare
 * Rewrite:: calls below need this.
 */
namespace SeamlessIDX;

if ( ! defined( 'ABSPATH' ) ) exit;
?>
<nav class="seamlessidx-listing-nav">
	<div class="seamlessidx-listing-nav-inner">
		<a href="<?php echo esc_url( Rewrite::search_url() ); ?>" class="seamlessidx-back-link">
			<?php Icons::the( 'arrow-left', 15 ); ?>
			<?php esc_html_e( 'Back to Results', 'seamlessidx' ); ?>
		</a>
		<span class="seamlessidx-listing-nav-address"><?php echo esc_html( $listing['address']['street'] ); ?></span>
	</div>
</nav>
