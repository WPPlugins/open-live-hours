<?php
/**
 * Dependencies of editor.js (no build step; written by hand).
 *
 * @package open-live-hours
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

return array(
	'dependencies' => array( 'wp-blocks', 'wp-element', 'wp-components', 'wp-block-editor', 'wp-i18n' ),
	'version'      => '1.0.0',
);
