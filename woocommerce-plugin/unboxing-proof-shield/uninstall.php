<?php
/**
 * Clean uninstall for Unboxing Proof Shield.
 */
if ( ! defined( 'WP_UNINSTALL_PLUGIN' ) ) {
	exit;
}

delete_option( 'ups_shield_settings' );
