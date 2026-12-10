<?php
/**
 * Runs when the plugin is deleted: removes the one option it stores.
 *
 * @package KerblyAccessibilityChecker
 */

if ( ! defined( 'WP_UNINSTALL_PLUGIN' ) ) {
	exit;
}

delete_option( 'kerbly_ac_last_scan' );
