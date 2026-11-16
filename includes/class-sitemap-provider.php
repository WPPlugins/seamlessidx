<?php
namespace SeamlessIDX;

if ( ! defined( 'ABSPATH' ) ) exit;

/**
 * Our URLs in WordPress core's own sitemap (wp-sitemap.xml), for sites with
 * no SEO plugin. The list is shared with our standalone sitemap — see
 * Sitemap::all_urls(). Chunked into WP's own sitemap page size
 * (wp_sitemaps_get_max_urls(), 2000 by default), same contract as core's
 * post/page providers.
 */
class SitemapProvider extends \WP_Sitemaps_Provider {

	public function __construct() {
		$this->name        = 'seamlessidx';
		$this->object_type = 'seamlessidx-listing';
	}

	public function get_url_list( $page_num, $object_subtype = '' ) {
		$chunk_size = wp_sitemaps_get_max_urls( $this->object_type );
		$offset     = ( $page_num - 1 ) * $chunk_size;
		$slice      = array_slice( Sitemap::all_urls(), $offset, $chunk_size );

		return array_map(
			static function ( $entry ) {
				// Omit lastmod when unknown — WP's renderer emits a bare empty
				// <lastmod/> for '', which isn't a meaningful signal to a crawler.
				return $entry['lastmod'] ? [ 'loc' => $entry['loc'], 'lastmod' => $entry['lastmod'] ] : [ 'loc' => $entry['loc'] ];
			},
			$slice
		);
	}

	public function get_max_num_pages( $object_subtype = '' ) {
		$chunk_size = wp_sitemaps_get_max_urls( $this->object_type );
		$count      = count( Sitemap::all_urls() );
		return $count > 0 ? (int) ceil( $count / $chunk_size ) : 0;
	}
}
