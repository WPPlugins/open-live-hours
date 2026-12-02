<?php
/**
 * Connect with OPEN: the start link, the return from openow.app, disconnect.
 *
 * Ruling R1: the plugin makes the connection key (32 random bytes, base64url)
 * and sends only its sha256 hex (`kh`) when Connect is pressed. openow.app
 * returns the owner with a plain GET link carrying the state, the slug and
 * the business name; the state is single use and bound to the user. The raw
 * key leaves WordPress only on a disconnect, to /api/wordpress/disconnect.
 * Nothing here runs until the owner presses a button.
 *
 * @package open-live-hours
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

add_action( 'admin_post_openlh_connect', 'openlh_handle_connect' );
add_action( 'admin_post_openlh_disconnect', 'openlh_handle_disconnect' );
add_action( 'admin_init', 'openlh_handle_return' );

/**
 * Where OPEN lives. A development override (constant OPENLH_BASE) is honoured
 * only when WP_DEBUG is on, so a local connect window can be tested.
 *
 * @return string Origin without a trailing slash.
 */
function openlh_base() {
	if ( defined( 'WP_DEBUG' ) && WP_DEBUG && defined( 'OPENLH_BASE' ) && is_string( OPENLH_BASE )
		&& preg_match( '#^https?://[a-z0-9.-]+(:[0-9]{1,5})?$#', OPENLH_BASE ) ) {
		return OPENLH_BASE;
	}
	return 'https://openow.app';
}

/**
 * The language OPEN's pages open in: Hebrew for a Hebrew site, else English.
 *
 * @return string 'he' or 'en'.
 */
function openlh_site_lang() {
	return 0 === strpos( get_locale(), 'he' ) ? 'he' : 'en';
}

/**
 * The settings screen's own address.
 *
 * @param array $args Extra query arguments.
 * @return string
 */
function openlh_settings_url( $args = array() ) {
	$url = admin_url( 'options-general.php?page=' . OPENLH_PAGE );
	return $args ? add_query_arg( $args, $url ) : $url;
}

/**
 * The site's host as the connect window compares it: taken from the admin
 * address (the return address lives there, and the window requires the two
 * to share a host; a www/bare split or a mapped domain can differ from
 * home_url()), lower case, ASCII, with the port only when it is not the
 * default one for the scheme.
 *
 * @return string
 */
function openlh_site_host() {
	$admin  = admin_url();
	$host   = openlh_ascii_host( (string) wp_parse_url( $admin, PHP_URL_HOST ) );
	$port   = wp_parse_url( $admin, PHP_URL_PORT );
	$scheme = strtolower( (string) wp_parse_url( $admin, PHP_URL_SCHEME ) );
	if ( $port && ! ( ( 'http' === $scheme && 80 === $port ) || ( 'https' === $scheme && 443 === $port ) ) ) {
		$host .= ':' . $port;
	}
	return $host;
}

/**
 * A host name in lower case, turned to its ASCII (punycode) form when it is
 * not ASCII and PHP can convert it; otherwise as it is.
 *
 * @param string $host Host name, without a port.
 * @return string
 */
function openlh_ascii_host( $host ) {
	$host = strtolower( $host );
	if ( preg_match( '/[^\x00-\x7F]/', $host ) && function_exists( 'idn_to_ascii' ) ) {
		$ascii = defined( 'INTL_IDNA_VARIANT_UTS46' )
			? idn_to_ascii( $host, IDNA_DEFAULT, INTL_IDNA_VARIANT_UTS46 )
			: idn_to_ascii( $host );
		if ( is_string( $ascii ) && '' !== $ascii ) {
			$host = strtolower( $ascii );
		}
	}
	return $host;
}

/**
 * The return address for the connect window: the settings screen, with its
 * host in the same ASCII form as openlh_site_host(), so the two always match.
 *
 * @return string
 */
function openlh_return_url() {
	$url  = openlh_settings_url();
	$host = (string) wp_parse_url( $url, PHP_URL_HOST );
	if ( '' === $host ) {
		return $url;
	}
	$ascii = openlh_ascii_host( $host );
	if ( $ascii === $host ) {
		return $url;
	}
	$pos = strpos( $url, '//' . $host );
	return false === $pos ? $url : substr_replace( $url, '//' . $ascii, $pos, strlen( '//' . $host ) );
}

/**
 * This site's random id, made once and kept.
 *
 * @return string 32 hex characters.
 */
function openlh_site_id() {
	$settings = openlh_get_settings();
	if ( ! preg_match( '/^[a-f0-9]{32}$/', $settings['site_id'] ) ) {
		$settings['site_id'] = bin2hex( random_bytes( 16 ) );
		openlh_save_settings( $settings );
	}
	return $settings['site_id'];
}

/**
 * A fresh connection key: 32 random bytes as base64url without padding.
 *
 * @return string 43 characters, [A-Za-z0-9_-].
 */
function openlh_new_key() {
	// base64 here encodes random bytes into the key format the server checks; it obfuscates nothing.
	return rtrim( strtr( base64_encode( random_bytes( 32 ) ), '+/', '-_' ), '=' ); // phpcs:ignore WordPress.PHP.DiscouragedPHPFunctions.obfuscation_base64_encode
}

/**
 * Starts one connection: keeps a single-use state and a fresh key for the
 * current user for 60 minutes (a new owner may sign up to OPEN in another tab
 * first), and returns the connect window's address.
 *
 * @return string
 */
function openlh_connect_url() {
	$state = wp_generate_password( 32, false, false );
	$key   = openlh_new_key();
	set_transient(
		'openlh_pending_' . get_current_user_id(),
		array(
			'state' => $state,
			'key'   => $key,
		),
		60 * MINUTE_IN_SECONDS
	);
	$query = http_build_query(
		array(
			'site'  => openlh_site_id(),
			'host'  => openlh_site_host(),
			'back'  => openlh_return_url(),
			'state' => $state,
			'kh'    => hash( 'sha256', $key ),
		),
		'',
		'&',
		PHP_QUERY_RFC3986
	);
	return openlh_base() . '/' . openlh_site_lang() . '/wordpress/connect?' . $query;
}

/**
 * Lets wp_safe_redirect() go to OPEN's host, for the Connect press only.
 *
 * @param string[] $hosts Allowed hosts.
 * @return string[]
 */
function openlh_allow_open_host( $hosts ) {
	$hosts[] = (string) wp_parse_url( openlh_base(), PHP_URL_HOST );
	return $hosts;
}

/**
 * The Connect button (admin-post, POST, nonce, manage_options).
 */
function openlh_handle_connect() {
	if ( ! current_user_can( 'manage_options' ) ) {
		wp_die( esc_html__( 'You are not allowed to do this.', 'open-live-hours' ), 403 );
	}
	check_admin_referer( 'openlh_connect' );
	$url = openlh_connect_url();
	add_filter( 'allowed_redirect_hosts', 'openlh_allow_open_host' );
	wp_safe_redirect( $url );
	exit;
}

/**
 * The owner's return from openow.app: a GET to the settings screen with
 * openlh_state, openlh_slug and openlh_name. The single-use state, kept per
 * user, is the request's proof (it plays the nonce's part: openow.app cannot
 * hold a WordPress nonce).
 */
function openlh_handle_return() {
	// phpcs:disable WordPress.Security.NonceVerification.Recommended -- checked against the single-use state below.
	if ( ! isset( $_GET['openlh_state'], $_GET['page'] ) || OPENLH_PAGE !== sanitize_key( wp_unslash( $_GET['page'] ) ) ) {
		return;
	}
	if ( ! current_user_can( 'manage_options' ) ) {
		return;
	}
	$state = sanitize_text_field( wp_unslash( $_GET['openlh_state'] ) );
	$slug  = isset( $_GET['openlh_slug'] ) ? sanitize_text_field( wp_unslash( $_GET['openlh_slug'] ) ) : '';
	$name  = isset( $_GET['openlh_name'] ) ? sanitize_text_field( wp_unslash( $_GET['openlh_name'] ) ) : '';
	// phpcs:enable WordPress.Security.NonceVerification.Recommended

	$transient = 'openlh_pending_' . get_current_user_id();
	$pending   = get_transient( $transient );
	delete_transient( $transient );

	$ok = is_array( $pending )
		&& isset( $pending['state'], $pending['key'] )
		&& is_string( $pending['state'] ) && is_string( $pending['key'] )
		&& preg_match( '/^[A-Za-z0-9]{32}$/', $state )
		&& hash_equals( $pending['state'], $state )
		&& preg_match( '/^[A-Za-z0-9_-]{43}$/', $pending['key'] )
		&& preg_match( '/^[a-z0-9-]{1,120}$/', $slug );

	if ( ! $ok ) {
		wp_safe_redirect( openlh_settings_url( array( 'openlh_notice' => 'again' ) ) );
		exit;
	}

	$name = trim( $name );
	if ( '' === $name ) {
		$name = $slug;
	}
	if ( function_exists( 'mb_substr' ) ) {
		$name = mb_substr( $name, 0, 200 );
	}

	// A business connected again keeps its place in the list: a block with no
	// saved business shows the first one, so moving it would switch those blocks.
	$settings   = openlh_get_settings();
	$businesses = array();
	$old_key    = '';
	$replaced   = false;
	$connected  = array(
		'slug' => $slug,
		'name' => $name,
		'key'  => $pending['key'],
	);
	foreach ( $settings['businesses'] as $business ) {
		if ( $business['slug'] !== $slug ) {
			$businesses[] = $business;
			continue;
		}
		if ( $replaced ) {
			continue;
		}
		if ( $business['key'] !== $pending['key'] ) {
			$old_key = $business['key'];
		}
		$businesses[] = $connected;
		$replaced     = true;
	}
	if ( ! $replaced ) {
		$businesses[] = $connected;
	}
	$settings['businesses'] = $businesses;
	openlh_save_settings( $settings );

	// The same business connected again with a new key: end the old connection at OPEN.
	if ( '' !== $old_key ) {
		openlh_send_disconnect( $old_key );
	}

	wp_safe_redirect(
		openlh_settings_url(
			array(
				'openlh_notice' => 'connected',
				'openlh_slug'   => $slug,
			)
		)
	);
	exit;
}

/**
 * Removes one business at once, then tells OPEN to end that connection, best
 * effort: the answer is ignored, and the business is gone from the site either way.
 *
 * @param string $slug Business slug.
 */
function openlh_disconnect( $slug ) {
	$settings = openlh_get_settings();
	$keep     = array();
	$key      = '';
	foreach ( $settings['businesses'] as $business ) {
		if ( $business['slug'] === $slug ) {
			$key = $business['key'];
		} else {
			$keep[] = $business;
		}
	}
	$settings['businesses'] = $keep;
	openlh_save_settings( $settings );

	if ( '' !== $key ) {
		openlh_send_disconnect( $key );
	}
}

/**
 * POST the raw key to the disconnect route. The result is ignored.
 *
 * @param string $key Connection key.
 */
function openlh_send_disconnect( $key ) {
	wp_remote_post(
		openlh_base() . '/api/wordpress/disconnect',
		array(
			'timeout' => 5,
			'headers' => array( 'Content-Type' => 'application/json' ),
			'body'    => wp_json_encode( array( 'key' => $key ) ),
		)
	);
}

/**
 * The Disconnect button (admin-post, POST, nonce, manage_options).
 */
function openlh_handle_disconnect() {
	if ( ! current_user_can( 'manage_options' ) ) {
		wp_die( esc_html__( 'You are not allowed to do this.', 'open-live-hours' ), 403 );
	}
	check_admin_referer( 'openlh_disconnect' );
	$slug = isset( $_POST['openlh_slug'] ) ? sanitize_text_field( wp_unslash( $_POST['openlh_slug'] ) ) : '';
	if ( preg_match( '/^[a-z0-9-]{1,120}$/', $slug ) ) {
		openlh_disconnect( $slug );
	}
	wp_safe_redirect( openlh_settings_url( array( 'openlh_notice' => 'disconnected' ) ) );
	exit;
}
