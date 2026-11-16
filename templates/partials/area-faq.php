<?php
/**
 * An area page's short FAQ — plain answers from live numbers
 * (lib/community-pages.ts areaFaq() on the platform). Area pages only.
 *
 * Included from search-results.php ($area_context in scope).
 */
namespace SeamlessIDX;

if ( ! defined( 'ABSPATH' ) ) exit;

if ( empty( $area_context['faq'] ) || ! is_array( $area_context['faq'] ) ) {
	return;
}
?>
<section class="seamlessidx-faq">
	<h2 class="seamlessidx-faq-title"><?php esc_html_e( 'Questions and answers', 'seamlessidx' ); ?></h2>
	<dl>
		<?php foreach ( $area_context['faq'] as $seamlessidx_qa ) : ?>
			<?php if ( empty( $seamlessidx_qa['q'] ) ) continue; ?>
			<dt><?php echo esc_html( $seamlessidx_qa['q'] ); ?></dt>
			<dd><?php echo esc_html( $seamlessidx_qa['a'] ?? '' ); ?></dd>
		<?php endforeach; ?>
	</dl>
</section>
