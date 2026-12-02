<?php
/**
 * Uninstall (Delete in WordPress, not Deactivate): ends every connection at
 * OPEN, best effort, then removes everything the plugin stored. The plugin's
 * own files are not loaded here, so this file stands alone.
 *
 * @package open-live-hours
 */

if ( ! defined( 'WP_UNINSTALL_PLUGIN' ) ) {
	exit;
}

$openlh_settings = get_option( 'openlh_settings', array() );
$openlh_base     = 'https://openow.app';
if ( defined( 'WP_DEBUG' ) && WP_DEBUG && defined( 'OPENLH_BASE' ) && is_string( OPENLH_BASE )
	&& preg_match( '#^https?://[a-z0-9.-]+(:[0-9]{1,5})?$#', OPENLH_BASE ) ) {
	$openlh_base = OPENLH_BASE;
}

if ( is_array( $openlh_settings ) && isset( $openlh_settings['businesses'] ) && is_array( $openlh_settings['businesses'] ) ) {
	foreach ( $openlh_settings['businesses'] as $openlh_business ) {
		if ( is_array( $openlh_business ) && isset( $openlh_business['key'] ) && is_string( $openlh_business['key'] )
			&& preg_match( '/^[A-Za-z0-9_-]{43}$/', $openlh_business['key'] ) ) {
			wp_remote_post(
				$openlh_base . '/api/wordpress/disconnect',
				array(
					'timeout' => 5,
					'headers' => array( 'Content-Type' => 'application/json' ),
					'body'    => wp_json_encode( array( 'key' => $openlh_business['key'] ) ),
				)
			);
		}
	}
}

delete_option( 'openlh_settings' );
delete_transient( 'openlh_pending_' . get_current_user_id() );
delete_metadata( 'user', 0, 'openlh_notice_dismissed', '', true );
