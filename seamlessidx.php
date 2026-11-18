<?php
/**
 * Plugin Name:       SeamlessIDX
 * Description:       Real, search-engine-indexable MLS property search and listing pages on your own WordPress site — powered by your SeamlessIDX account.
 * Version:           1.10.3
 * Requires at least: 6.0
 * Requires PHP:      7.4
 * Author:            SeamlessIDX
 * Author URI:        https://seamlessidx.com
 * License:           GPLv2 or later
 * License URI:       https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain:       seamlessidx
 * Domain Path:       /languages
 */

if ( ! defined( 'ABSPATH' ) ) exit;

define( 'SEAMLESSIDX_VERSION', '1.10.3' );
define( 'SEAMLESSIDX_FILE', __FILE__ );
define( 'SEAMLESSIDX_PATH', plugin_dir_path( __FILE__ ) );
define( 'SEAMLESSIDX_URL', plugin_dir_url( __FILE__ ) );

require_once SEAMLESSIDX_PATH . 'includes/class-autoloader.php';
\SeamlessIDX\Autoloader::register();

register_activation_hook( SEAMLESSIDX_FILE, [ '\SeamlessIDX\Activator', 'activate' ] );
register_deactivation_hook( SEAMLESSIDX_FILE, [ '\SeamlessIDX\Deactivator', 'deactivate' ] );

\SeamlessIDX\Plugin::instance()->init();
