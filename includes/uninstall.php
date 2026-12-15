<?php
/**
 * /uninstall.php
 *
 * @package Relevanssi Live Ajax Search
 * @author  eurodata comesio solutions GmbH
 * @license https://wordpress.org/about/gpl/ GNU General Public License
 */

if ( ! defined( 'WP_UNINSTALL_PLUGIN' ) ) {
	die;
}

delete_option( 'relevanssi_live_ajax_default_allowlist' );
