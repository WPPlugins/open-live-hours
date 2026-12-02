<?php
/**
 * Settings > OPEN: the screen, the credit checkbox, and the one dismissible
 * notice that points there until a business is connected. All copy DRAFT.
 *
 * @package open-live-hours
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

add_action( 'admin_menu', 'openlh_admin_menu' );
add_action( 'admin_notices', 'openlh_setup_notice' );
add_action( 'admin_post_openlh_save_credit', 'openlh_handle_save_credit' );
add_action( 'admin_post_openlh_dismiss_notice', 'openlh_handle_dismiss_notice' );
add_filter( 'plugin_action_links_' . plugin_basename( OPENLH_FILE ), 'openlh_action_links' );

/**
 * The option, always in its full shape.
 *
 * @return array{site_id: string, credit: bool, businesses: array<int, array{slug: string, name: string, key: string}>}
 */
function openlh_get_settings() {
	$raw      = get_option( OPENLH_OPTION, array() );
	$raw      = is_array( $raw ) ? $raw : array();
	$settings = array(
		'site_id'    => isset( $raw['site_id'] ) && is_string( $raw['site_id'] ) ? $raw['site_id'] : '',
		'credit'     => ! empty( $raw['credit'] ),
		'businesses' => array(),
	);
	if ( isset( $raw['businesses'] ) && is_array( $raw['businesses'] ) ) {
		foreach ( $raw['businesses'] as $business ) {
			if ( is_array( $business ) && isset( $business['slug'], $business['name'], $business['key'] )
				&& is_string( $business['slug'] ) && preg_match( '/^[a-z0-9-]{1,120}$/', $business['slug'] )
				&& is_string( $business['name'] ) && is_string( $business['key'] ) ) {
				$settings['businesses'][] = array(
					'slug' => $business['slug'],
					'name' => $business['name'],
					'key'  => $business['key'],
				);
			}
		}
	}
	return $settings;
}

/**
 * Saves the option. Not autoloaded: it is read only on pages that print the
 * hours, on the Dashboard and Plugins screens (the notice) and on Settings >
 * OPEN, never on every request, and it holds the connection keys.
 *
 * @param array $settings Full settings.
 */
function openlh_save_settings( $settings ) {
	update_option( OPENLH_OPTION, $settings, false );
}

/**
 * Settings > OPEN.
 */
function openlh_admin_menu() {
	add_options_page(
		'OPEN',
		'OPEN',
		'manage_options',
		OPENLH_PAGE,
		'openlh_render_settings'
	);
}

/**
 * A "Settings" link on the Plugins screen.
 *
 * @param string[] $links Action links.
 * @return string[]
 */
function openlh_action_links( $links ) {
	$links[] = '<a href="' . esc_url( openlh_settings_url() ) . '">' . esc_html__( 'Settings', 'open-live-hours' ) . '</a>';
	return $links;
}

/**
 * The one notice: on the Dashboard and Plugins screens only, to people who
 * can connect, until a business is connected or they dismiss it.
 */
function openlh_setup_notice() {
	if ( ! current_user_can( 'manage_options' ) ) {
		return;
	}
	$screen = function_exists( 'get_current_screen' ) ? get_current_screen() : null;
	if ( ! $screen || ! in_array( $screen->id, array( 'dashboard', 'plugins' ), true ) ) {
		return;
	}
	$settings = openlh_get_settings();
	if ( $settings['businesses'] || get_user_meta( get_current_user_id(), 'openlh_notice_dismissed', true ) ) {
		return;
	}
	$dismiss = wp_nonce_url( admin_url( 'admin-post.php?action=openlh_dismiss_notice' ), 'openlh_dismiss_notice' );
	?>
	<div class="notice notice-info">
		<p>
			<?php esc_html_e( 'OPEN is installed. Connect your business to show its live opening hours on your site.', 'open-live-hours' ); ?>
			<a href="<?php echo esc_url( openlh_settings_url() ); ?>"><?php esc_html_e( 'Go to Settings > OPEN', 'open-live-hours' ); ?></a>
			|
			<a href="<?php echo esc_url( $dismiss ); ?>"><?php esc_html_e( 'Dismiss', 'open-live-hours' ); ?></a>
		</p>
	</div>
	<?php
}

/**
 * Dismisses the notice for this user (GET link, nonce).
 */
function openlh_handle_dismiss_notice() {
	if ( ! current_user_can( 'manage_options' ) ) {
		wp_die( esc_html__( 'You are not allowed to do this.', 'open-live-hours' ), 403 );
	}
	check_admin_referer( 'openlh_dismiss_notice' );
	update_user_meta( get_current_user_id(), 'openlh_notice_dismissed', 1 );
	$back = wp_get_referer();
	wp_safe_redirect( $back ? $back : admin_url() );
	exit;
}

/**
 * The credit checkbox (admin-post, POST, nonce, manage_options).
 */
function openlh_handle_save_credit() {
	if ( ! current_user_can( 'manage_options' ) ) {
		wp_die( esc_html__( 'You are not allowed to do this.', 'open-live-hours' ), 403 );
	}
	check_admin_referer( 'openlh_save_credit' );
	$settings           = openlh_get_settings();
	$settings['credit'] = isset( $_POST['openlh_credit'] ) && '1' === sanitize_text_field( wp_unslash( $_POST['openlh_credit'] ) );
	openlh_save_settings( $settings );
	wp_safe_redirect( openlh_settings_url( array( 'openlh_notice' => 'saved' ) ) );
	exit;
}

/**
 * The name of a connected business, by slug.
 *
 * @param string $slug Slug.
 * @return string Empty when not connected.
 */
function openlh_business_name( $slug ) {
	foreach ( openlh_get_settings()['businesses'] as $business ) {
		if ( $business['slug'] === $slug ) {
			return $business['name'];
		}
	}
	return '';
}

/**
 * The result line after an action, from a fixed list.
 */
function openlh_render_result_notice() {
	// phpcs:disable WordPress.Security.NonceVerification.Recommended -- display only; the value picks a fixed message.
	$notice = isset( $_GET['openlh_notice'] ) ? sanitize_key( wp_unslash( $_GET['openlh_notice'] ) ) : '';
	$slug   = isset( $_GET['openlh_slug'] ) ? sanitize_text_field( wp_unslash( $_GET['openlh_slug'] ) ) : '';
	// phpcs:enable WordPress.Security.NonceVerification.Recommended
	if ( 'connected' === $notice ) {
		$name = openlh_business_name( $slug );
		if ( '' !== $name ) {
			echo '<div class="notice notice-success"><p>';
			/* translators: %s: the business name */
			echo esc_html( sprintf( __( 'Connected: %s', 'open-live-hours' ), $name ) );
			echo '</p></div>';
		}
	} elseif ( 'again' === $notice ) {
		echo '<div class="notice notice-warning"><p>' . esc_html__( 'The connection was not completed. Please press the connect button again.', 'open-live-hours' ) . '</p></div>';
	} elseif ( 'disconnected' === $notice ) {
		echo '<div class="notice notice-success"><p>' . esc_html__( 'Disconnected. The hours of that business no longer show on your site (if your site uses a page cache, clear it).', 'open-live-hours' ) . '</p></div>';
	} elseif ( 'saved' === $notice ) {
		echo '<div class="notice notice-success"><p>' . esc_html__( 'Saved.', 'open-live-hours' ) . '</p></div>';
	}
}

/**
 * The settings screen.
 */
function openlh_render_settings() {
	if ( ! current_user_can( 'manage_options' ) ) {
		return;
	}
	$settings   = openlh_get_settings();
	$businesses = $settings['businesses'];
	$lang       = openlh_site_lang();
	$signup     = 'https://openow.app/' . $lang . '/owner?signup=1';
	$action     = admin_url( 'admin-post.php' );
	?>
	<div class="wrap">
		<h1>OPEN</h1>
		<?php openlh_render_result_notice(); ?>
		<p><?php esc_html_e( 'OPEN shows your business\'s live opening hours on your site: open right now, and until when.', 'open-live-hours' ); ?></p>

		<?php if ( ! $businesses ) : ?>
			<p>
				<?php esc_html_e( 'It is best to sign up to OPEN first, then come back here and connect.', 'open-live-hours' ); ?>
				<a href="<?php echo esc_url( $signup ); ?>" target="_blank" rel="noopener"><?php esc_html_e( 'Sign up to OPEN', 'open-live-hours' ); ?></a>
			</p>
		<?php else : ?>
			<h2><?php esc_html_e( 'Connected businesses', 'open-live-hours' ); ?></h2>
			<table class="widefat striped" style="max-width:48rem">
				<thead>
					<tr>
						<th scope="col"><?php esc_html_e( 'Business', 'open-live-hours' ); ?></th>
						<th scope="col"><?php esc_html_e( 'Shortcode', 'open-live-hours' ); ?></th>
						<th scope="col"><span class="screen-reader-text"><?php esc_html_e( 'Actions', 'open-live-hours' ); ?></span></th>
					</tr>
				</thead>
				<tbody>
				<?php foreach ( $businesses as $business ) : ?>
					<tr>
						<td><?php echo esc_html( $business['name'] ); ?></td>
						<td><code dir="ltr">[openlh_hours business="<?php echo esc_html( $business['slug'] ); ?>"]</code></td>
						<td>
							<form method="post" action="<?php echo esc_url( $action ); ?>">
								<input type="hidden" name="action" value="openlh_disconnect" />
								<input type="hidden" name="openlh_slug" value="<?php echo esc_attr( $business['slug'] ); ?>" />
								<?php wp_nonce_field( 'openlh_disconnect' ); ?>
								<button type="submit" class="button-link button-link-delete"><?php esc_html_e( 'Disconnect', 'open-live-hours' ); ?></button>
							</form>
						</td>
					</tr>
				<?php endforeach; ?>
				</tbody>
			</table>
			<p><?php esc_html_e( 'To show the hours, add the "OPEN hours" block to a page, or paste the shortcode.', 'open-live-hours' ); ?></p>
		<?php endif; ?>

		<form method="post" action="<?php echo esc_url( $action ); ?>">
			<input type="hidden" name="action" value="openlh_connect" />
			<?php wp_nonce_field( 'openlh_connect' ); ?>
			<p>
				<button type="submit" class="<?php echo esc_attr( $businesses ? 'button' : 'button button-primary' ); ?>">
					<?php
					if ( $businesses ) {
						esc_html_e( 'Add another business', 'open-live-hours' );
					} else {
						esc_html_e( 'Connect with OPEN', 'open-live-hours' );
					}
					?>
				</button>
			</p>
			<p class="description"><?php esc_html_e( 'Pressing it takes you to openow.app and sends this site\'s address, the address of this settings page and random connection codes. No personal data.', 'open-live-hours' ); ?></p>
		</form>

		<?php if ( $businesses ) : ?>
			<h2><?php esc_html_e( 'Credit link', 'open-live-hours' ); ?></h2>
			<form method="post" action="<?php echo esc_url( $action ); ?>">
				<input type="hidden" name="action" value="openlh_save_credit" />
				<?php wp_nonce_field( 'openlh_save_credit' ); ?>
				<p>
					<label>
						<input type="checkbox" name="openlh_credit" value="1" <?php checked( $settings['credit'] ); ?> />
						<?php esc_html_e( 'Show a small "live via OPEN" link under the hours, to your business page on OPEN', 'open-live-hours' ); ?>
					</label>
				</p>
				<?php submit_button( __( 'Save', 'open-live-hours' ), 'secondary', 'submit', false ); ?>
			</form>
		<?php endif; ?>
	</div>
	<?php
}
