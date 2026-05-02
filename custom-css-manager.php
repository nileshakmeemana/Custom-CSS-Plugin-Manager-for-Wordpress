<?php
/**
 * Plugin Name:       Custom CSS Manager
 * Plugin URI:        https://www.linkedin.com/in/nilesh-akmeemana/
 * Description:       Add custom CSS to all pages, specific pages, or specific sections within a page — with live preview, CodeMirror editor, enable/disable toggles, and visual section picker.
 * Version:           1.0.0.0
 * Author:            Nilesh Akmeemana
 * License:           GPL-2.0+
 * Text Domain:       custom-css-manager
 */

if ( ! defined( 'ABSPATH' ) ) exit;

define( 'CCM_VERSION',    '1.0.0.0' );
define( 'CCM_PLUGIN_DIR', plugin_dir_path( __FILE__ ) );
define( 'CCM_PLUGIN_URL', plugin_dir_url( __FILE__ ) );
define( 'CCM_DB_TABLE',   'ccm_snippets' );

require_once CCM_PLUGIN_DIR . 'includes/class-ccm-db.php';
require_once CCM_PLUGIN_DIR . 'includes/class-ccm-admin.php';
require_once CCM_PLUGIN_DIR . 'includes/class-ccm-frontend.php';

register_activation_hook( __FILE__, array( 'CCM_DB', 'create_table' ) );
register_uninstall_hook( __FILE__,  array( 'CCM_DB', 'drop_table' ) );

function ccm_init() {
	new CCM_Admin();
	new CCM_Frontend();
}
add_action( 'plugins_loaded', 'ccm_init' );
