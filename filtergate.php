<?php
/**
 * Plugin Name: FilterGate
 * Plugin URI: https://osama-ali.com
 * Description: Your gateway to filtered content - Navigate and search posts with category filtering
 * Version: 1.0.0
 * Author: Osama Ali
 * Author URI: https://osama-ali.com
 * License: GPL v2 or later
 * License URI: https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain: filtergate
 * Domain Path: /languages
 * Requires at least: 6.0
 * Requires PHP: 7.4
 *
 * @package FilterGate
 */

// Prevent direct file access
defined( 'ABSPATH' ) || exit;

// Prevent direct access to this file
if ( ! defined( 'WPINC' ) ) {
	die;
}

// Plugin constants
define( 'FILTERGATE_DIR', __DIR__ );
define( 'FILTERGATE_URL', plugin_dir_url( __FILE__ ) );
define( 'FILTERGATE_VERSION', '1.0.0' );

// Load helper functions immediately
require_once FILTERGATE_DIR . '/inc/functions.php';
require_once FILTERGATE_DIR . '/inc/class-query-builder.php';

/**
 * Register block assets and block type
 * Scripts must be registered BEFORE register_block_type() for block.json to find them
 *
 * @return void
 */
function filtergate_register_block() {
	// Register editor script
	wp_register_script(
		'filtergate-block-editor',
		FILTERGATE_URL . 'assets/js/block-settings.js',
		array( 'wp-blocks', 'wp-element', 'wp-editor', 'wp-components', 'wp-block-editor', 'wp-data' ),
		FILTERGATE_VERSION,
		true
	);

	// Localize script data
	wp_localize_script(
		'filtergate-block-editor',
		'filterGateData',
		array(
			'categories' => filtergate_get_categories_for_editor(),
			'postTypes'  => filtergate_allowed_post_types(),
		)
	);

	// Register editor style
	wp_register_style(
		'filtergate-editor-style',
		FILTERGATE_URL . 'assets/css/editor.css',
		array(),
		FILTERGATE_VERSION
	);

	// Register frontend style
	wp_register_style(
		'filtergate-style',
		FILTERGATE_URL . 'assets/css/frontend.css',
		array(),
		FILTERGATE_VERSION
	);

	// Register the block type using block.json directory
	register_block_type( __DIR__ );
}

/**
 * Get categories for editor
 *
 * @return array Array of categories
 */
function filtergate_get_categories_for_editor() {
	$categories = get_categories( array(
		'hide_empty' => false,
		'orderby'    => 'name',
	) );

	$formatted = array();

	foreach ( $categories as $cat ) {
		$formatted[] = array(
			'id'    => (int) $cat->term_id,
			'name'  => esc_html( $cat->name ),
			'count' => (int) $cat->count,
		);
	}

	return $formatted;
}

// Hook at priority 5 to register block BEFORE other init actions
add_action( 'init', 'filtergate_register_block', 5 );

/**
 * Restrict archive queries to allowed categories
 *
 * When allowed_cats parameter is present in URL, verify the current category
 * is in the allowed list. If not, show no posts. If the current category IS
 * allowed, let WordPress's default category filtering work (don't override).
 *
 * @param WP_Query $query The query object
 * @return void
 */
function filtergate_restrict_archive_query( $query ) {
	// Only modify main archive queries, not admin or secondary queries
	if ( is_admin() || ! $query->is_main_query() ) {
		return;
	}

	// Check if we have allowed categories parameter
	if ( ! isset( $_GET['allowed_cats'] ) ) {
		return;
	}

	// Parse the allowed categories
	$allowed_cats = sanitize_text_field( wp_unslash( $_GET['allowed_cats'] ) );
	$allowed_cats = array_map( 'absint', explode( ',', $allowed_cats ) );
	$allowed_cats = array_filter( $allowed_cats );

	if ( empty( $allowed_cats ) ) {
		return;
	}

	// Only apply restriction on category archives
	if ( $query->is_category() ) {
		// Get the current category being viewed
		$current_cat = get_queried_object();

		if ( $current_cat && isset( $current_cat->term_id ) ) {
			$current_cat_id = (int) $current_cat->term_id;

			// If current category is NOT in the allowed list, show no posts
			if ( ! in_array( $current_cat_id, $allowed_cats, true ) ) {
				$query->set( 'post__in', array( 0 ) ); // Force no results
			}
			// If current category IS allowed, don't modify anything
			// WordPress's default category archive query will show only that category's posts
		}
	}
}

// Apply the restriction on pre_get_posts
add_action( 'pre_get_posts', 'filtergate_restrict_archive_query', 999 );

/**
 * Initialize plugin - load remaining classes and setup
 *
 * @return void
 */
function filtergate_init() {
	// Load remaining classes
	require_once FILTERGATE_DIR . '/inc/class-filtergate.php';
	require_once FILTERGATE_DIR . '/inc/class-block-registration.php';
	require_once FILTERGATE_DIR . '/inc/class-shortcode.php';

	// Start main plugin class for asset enqueuing and other setup
	FilterGate::instance();
}

// Hook for theme integration
add_action( 'plugins_loaded', 'filtergate_init' );
do_action( 'filtergate_loaded' );
