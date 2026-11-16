<?php
/**
 * Link to the Listing Data Terms page, which MLS Grid's AI Use Addendum (4a)
 * requires. Hosted sites link it from their footer, but the plugin doesn't own
 * the theme's footer, so it goes on each page that shows listing data.
 */
namespace SeamlessIDX;

if ( ! defined( 'ABSPATH' ) ) exit;
?>
<p class="seamlessidx-terms-link"><a href="<?php echo esc_url( Rewrite::terms_url() ); ?>"><?php esc_html_e( 'Listing Data Terms', 'seamlessidx' ); ?></a></p>
