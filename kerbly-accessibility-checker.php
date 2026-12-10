<?php
/**
 * Plugin Name:       Kerbly Accessibility Checker
 * Plugin URI:        https://kerbly.analytihq.com/for/wordpress-websites
 * Description:       Scan your WordPress pages for common accessibility problems from your dashboard. See your score and the most important issues, with a link to the full plain-English report.
 * Version:           1.1.0
 * Requires at least: 6.0
 * Requires PHP:      7.4
 * Author:            Kerbly
 * Author URI:        https://kerbly.analytihq.com
 * License:           GPL-2.0-or-later
 * License URI:       https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain:       kerbly-accessibility-checker
 *
 * @package KerblyAccessibilityChecker
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

define( 'KERBLY_AC_VERSION', '1.1.0' );
if ( ! defined( 'KERBLY_AC_SERVICE_URL' ) ) {
	// Can be overridden in wp-config.php, for example to point at a test server.
	define( 'KERBLY_AC_SERVICE_URL', 'https://kerbly.analytihq.com/' );
}
define( 'KERBLY_AC_FILE', __FILE__ );
define( 'KERBLY_AC_DIR', plugin_dir_path( __FILE__ ) );
define( 'KERBLY_AC_OPTION_LAST', 'kerbly_ac_last_scan' );

require_once KERBLY_AC_DIR . 'includes/class-kerbly-ac-api.php';
require_once KERBLY_AC_DIR . 'includes/class-kerbly-ac-admin.php';

Kerbly_AC_Admin::init();
