<?php
namespace SeamlessIDX;

if ( ! defined( 'ABSPATH' ) ) exit;

/**
 * Singleton bootstrap — wires every subsystem's own init() into WordPress.
 * Each class owns its own hooks; this just makes sure they all get called.
 */
class Plugin {

	private static $instance = null;

	public static function instance() {
		if ( self::$instance === null ) {
			self::$instance = new self();
		}
		return self::$instance;
	}

	private function __construct() {}

	public function init() {
		self::maybe_upgrade();
		( new Settings() )->init();
		( new Rewrite() )->init();
		( new Render() )->init();
		( new HeroSearch() )->init();
		( new HotsheetShortcode() )->init();
		( new Seo() )->init();
		( new Assets() )->init();
		( new Sitemap() )->init();
		( new Leads() )->init();
		( new SavedSearches() )->init();
		( new AiInsights() )->init();
	}

	/** WordPress doesn't run activation hooks on update, so check here. */
	private static function maybe_upgrade() {
		if ( get_option( 'seamlessidx_db_version' ) === SEAMLESSIDX_VERSION ) {
			return;
		}
		Cache::flush_ai_insights();
		// Pick up new brand fields, such as the plan's features, straight away.
		Cache::forget( 'brand' );
		// New routes need a flush, after Rewrite::register() has run on init.
		add_action( 'init', 'flush_rewrite_rules', 99 );
		update_option( 'seamlessidx_db_version', SEAMLESSIDX_VERSION );
	}
}
