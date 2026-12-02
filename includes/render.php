<?php
/**
 * The hours on the site: the [openlh_hours] shortcode and the OPEN hours block.
 * Both print one empty container that assets/hours.js (shipped in the plugin)
 * draws; hours.js is enqueued only on a page that printed one.
 *
 * @package open-live-hours
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

add_action( 'init', 'openlh_register' );
add_action( 'enqueue_block_editor_assets', 'openlh_editor_data' );

/**
 * Registers the script, the shortcode and the block.
 */
function openlh_register() {
	wp_register_script(
		'openlh-hours',
		OPENLH_URL . 'assets/hours.js',
		array(),
		OPENLH_VERSION,
		array( 'in_footer' => true )
	);
	add_shortcode( 'openlh_hours', 'openlh_shortcode' );
	register_block_type(
		OPENLH_DIR . 'blocks/hours',
		array( 'render_callback' => 'openlh_render_block' )
	);
	// The editor's strings: the JSON files in languages/ (core sets the domain, not the path).
	wp_set_script_translations( 'open-live-hours-hours-editor-script', 'open-live-hours', OPENLH_DIR . 'languages' );
}

/**
 * One container, or '' when the business is not connected here.
 *
 * @param string $slug Business slug; '' means the first connected business.
 * @param string $lang 'he', 'en', or anything else for the site's language.
 * @param string $week 'fold' folds the week under "All hours"; anything else shows it open.
 * @return string
 */
function openlh_container( $slug, $lang, $week = 'open' ) {
	$settings   = openlh_get_settings();
	$businesses = $settings['businesses'];
	if ( ! $businesses ) {
		return '';
	}
	$slug = is_string( $slug ) ? $slug : '';
	if ( '' === $slug ) {
		$slug = $businesses[0]['slug'];
	} elseif ( ! in_array( $slug, array_column( $businesses, 'slug' ), true ) ) {
		return '';
	}
	if ( 'he' !== $lang && 'en' !== $lang ) {
		$lang = openlh_site_lang();
	}
	$credit = $settings['credit'] ? '1' : '0';
	// The week shows open unless the owner folded it (founder, 30.11.2026).
	$fold = 'fold' === $week ? ' data-week="fold"' : '';
	wp_enqueue_script( 'openlh-hours' );
	return sprintf(
		'<div data-open-wp="%s" data-lang="%s" data-credit="%s"%s></div>',
		esc_attr( $slug ),
		esc_attr( $lang ),
		esc_attr( $credit ),
		$fold
	);
}

/**
 * [openlh_hours business="slug" lang="he|en" week="fold"]
 *
 * @param array|string $atts Shortcode attributes.
 * @return string
 */
function openlh_shortcode( $atts ) {
	$atts = shortcode_atts(
		array(
			'business' => '',
			'lang'     => '',
			'week'     => '',
		),
		$atts,
		'openlh_hours'
	);
	return openlh_container(
		sanitize_text_field( (string) $atts['business'] ),
		sanitize_key( (string) $atts['lang'] ),
		sanitize_key( (string) $atts['week'] )
	);
}

/**
 * The block's server render.
 *
 * @param array $attributes Block attributes (business, lang, week).
 * @return string
 */
function openlh_render_block( $attributes ) {
	$business = isset( $attributes['business'] ) && is_string( $attributes['business'] ) ? sanitize_text_field( $attributes['business'] ) : '';
	$lang     = isset( $attributes['lang'] ) && is_string( $attributes['lang'] ) ? sanitize_key( $attributes['lang'] ) : 'site';
	$week     = isset( $attributes['week'] ) && is_string( $attributes['week'] ) ? sanitize_key( $attributes['week'] ) : 'open';
	$html     = openlh_container( $business, $lang, $week );
	if ( '' === $html ) {
		return '';
	}
	return '<div ' . get_block_wrapper_attributes() . '>' . $html . '</div>';
}

/**
 * Gives the block editor the connected businesses (slug and name only; the
 * keys never leave PHP) and where to connect one.
 */
function openlh_editor_data() {
	$list = array();
	foreach ( openlh_get_settings()['businesses'] as $business ) {
		$list[] = array(
			'slug' => $business['slug'],
			'name' => $business['name'],
		);
	}
	wp_add_inline_script(
		'open-live-hours-hours-editor-script',
		'window.openlhBlock = ' . wp_json_encode(
			array(
				'businesses'  => $list,
				'settingsUrl' => current_user_can( 'manage_options' ) ? openlh_settings_url() : '',
			),
			JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT
		) . ';',
		'before'
	);
}
