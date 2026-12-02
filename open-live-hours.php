<?php
/**
 * Plugin Name:       OPEN - Live Opening Hours
 * Description:       Shows your business's live opening hours from OPEN on your site: open right now, and until when. Add the OPEN hours block or the [openlh_hours] shortcode.
 * Version:           1.0.0
 * Requires at least: 6.8
 * Requires PHP:      7.4
 * Author:            OPEN
 * Author URI:        https://openow.app
 * License:           GPLv2 or later
 * License URI:       https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain:       open-live-hours
 * Domain Path:       /languages
 *
 * @package open-live-hours
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

define( 'OPENLH_VERSION', '1.0.0' );
define( 'OPENLH_FILE', __FILE__ );
define( 'OPENLH_DIR', plugin_dir_path( __FILE__ ) );
define( 'OPENLH_URL', plugin_dir_url( __FILE__ ) );
define( 'OPENLH_OPTION', 'openlh_settings' );
define( 'OPENLH_PAGE', 'open-live-hours' );

require_once OPENLH_DIR . 'includes/settings.php';
require_once OPENLH_DIR . 'includes/connect.php';
require_once OPENLH_DIR . 'includes/render.php';
