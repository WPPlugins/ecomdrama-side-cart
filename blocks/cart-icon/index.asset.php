<?php
/**
 * Editor script dependencies (no build step: index.js uses the wp globals).
 *
 * @package SideCart
 */

defined( 'ABSPATH' ) || exit;

return array(
	'dependencies' => array( 'wp-blocks', 'wp-element', 'wp-block-editor', 'wp-components', 'wp-i18n', 'wp-server-side-render' ),
	'version'      => defined( 'SIDECART_VERSION' ) ? SIDECART_VERSION : '2.0.0',
);
