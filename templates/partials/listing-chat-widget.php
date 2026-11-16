<?php
/**
 * @var array $brand Current brand (listing-detail.php's scope).
 * @var array $listing Current listing (listing-detail.php's scope).
 * Reuses the platform's own existing cross-site chat embed
 * (src/app/embed/chat/[clientId]) via an iframe — the exact same pattern
 * already proven in production by Waypointe Group's own site
 * (SeamlessIdxChatWidget.tsx), not a new integration built for this
 * plugin. That embed page fetches its own identity/schedule and posts
 * leads through /api/embed/chat/{clientId}/leads — none of that needs
 * anything from this plugin beyond the client's id (already on $brand)
 * and this listing's address/MLS id in the query string, so there's no
 * new SeamlessIDX API surface for chat at all.
 *
 * Gated the same way the hosted site gates ChatWidget: starter-plan
 * clients don't get it. The embed page enforces this too
 * (/api/embed/chat/{clientId} returns allowed:false and renders nothing),
 * this is just to skip loading an iframe at all when we already know it'll
 * be empty.
 */
namespace SeamlessIDX;

if ( ! defined( 'ABSPATH' ) ) exit;

if ( empty( $brand['id'] ) || ( $brand['plan'] ?? 'starter' ) === 'starter' ) {
	return;
}

$full_address = ( $listing['address']['street'] ?? '' ) . ', ' . ( $listing['address']['city'] ?? '' ) . ', ' . ( $listing['address']['state'] ?? '' );

$src = add_query_arg(
	[
		'address' => $full_address,
		'mlsId'   => $listing['mlsId'] ?? '',
	],
	'https://seamlessidx.com/embed/chat/' . rawurlencode( $brand['id'] )
);
?>
<div class="seamlessidx-chat-embed" id="seamlessidx-chat-embed">
	<iframe
		id="seamlessidx-chat-iframe"
		src="<?php echo esc_url( $src ); ?>"
		title="<?php esc_attr_e( 'Chat with us', 'seamlessidx' ); ?>"
		allow="clipboard-write"
	></iframe>
</div>
