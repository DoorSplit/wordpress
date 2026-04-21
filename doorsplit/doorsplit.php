<?php
/**
 * Plugin Name: DoorSplit
 * Plugin URI:  https://doorsplit.app
 * Description: Manage your DoorSplit organizations and events, and embed upcoming event listings with ticket links on your WordPress site.
 * Version:     1.1.0
 * Author:      DoorSplit
 * Author URI:  https://doorsplit.app
 * License:     GPL-2.0-or-later
 * License URI: https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain: doorsplit
 * Requires at least: 5.8
 * Requires PHP: 7.4
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

define( 'DOORSPLIT_VERSION', '1.1.0' );
define( 'DOORSPLIT_PLUGIN_DIR', plugin_dir_path( __FILE__ ) );
define( 'DOORSPLIT_PLUGIN_URL', plugin_dir_url( __FILE__ ) );
define( 'DOORSPLIT_API_BASE', 'https://api.doorsplit.app' );

require_once DOORSPLIT_PLUGIN_DIR . 'includes/class-doorsplit-api.php';
require_once DOORSPLIT_PLUGIN_DIR . 'includes/class-doorsplit-admin.php';
require_once DOORSPLIT_PLUGIN_DIR . 'includes/class-doorsplit-embed.php';

/**
 * Boot the plugin after all files are loaded.
 */
function doorsplit_init() {
	DoorSplit_Admin::get_instance();
	DoorSplit_Embed::get_instance();
}
add_action( 'plugins_loaded', 'doorsplit_init' );

register_activation_hook( __FILE__, 'doorsplit_activate' );
register_deactivation_hook( __FILE__, 'doorsplit_deactivate' );

function doorsplit_activate() {
	add_option( 'doorsplit_version', DOORSPLIT_VERSION );
}

function doorsplit_deactivate() {
	// Intentionally left empty — settings are preserved on deactivation.
}
