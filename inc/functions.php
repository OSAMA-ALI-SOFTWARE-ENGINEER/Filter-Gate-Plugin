<?php
/**
 * Helper functions for FilterGate plugin
 *
 * @package FilterGate
 */

defined( 'ABSPATH' ) || exit;

/**
 * Sanitize and validate category IDs
 *
 * @param string|array $categories Comma-separated or array of category IDs
 * @return array Sanitized array of valid category IDs
 */
function filtergate_validate_categories( $categories ) {
	if ( is_string( $categories ) ) {
		$categories = array_map( 'trim', explode( ',', $categories ) );
	}

	if ( ! is_array( $categories ) ) {
		return array();
	}

	$valid_categories = array();

	foreach ( $categories as $cat_id ) {
		$cat_id = absint( $cat_id );

		// Verify category exists
		if ( $cat_id && term_exists( $cat_id, 'category' ) ) {
			$valid_categories[] = $cat_id;
		}
	}

	return $valid_categories;
}

/**
 * Validate post type
 *
 * @param string $post_type Post type to validate
 * @return string|false Valid post type or false
 */
function filtergate_validate_post_type( $post_type ) {
	if ( post_type_exists( $post_type ) ) {
		return $post_type;
	}

	return false;
}

/**
 * Get allowed post types for archive filter
 *
 * @return array Array of allowed post type slugs
 */
function filtergate_allowed_post_types() {
	$post_types = array( 'post', 'news', 'library', 'research', 'casestudies' );

	/**
	 * Filter allowed post types
	 *
	 * @param array $post_types Array of post type slugs
	 */
	return apply_filters( 'filtergate_allowed_post_types', $post_types );
}

/**
 * Get display styles available
 *
 * @return array Array of display style options
 */
function filtergate_display_styles() {
	return array(
		'grid' => __( 'Grid', 'filtergate' ),
		'list' => __( 'List', 'filtergate' ),
	);
}

/**
 * Build pagination link with query parameters preserved
 *
 * @param array $query_args Query arguments to preserve
 * @param int   $page Page number
 * @return string Pagination link
 */
function filtergate_build_pagination_link( $query_args, $page ) {
	$query_args['paged'] = $page;
	return add_query_arg( $query_args, '' );
}

/**
 * Get current page number from query
 *
 * @return int Current page number
 */
function filtergate_current_page() {
	return max( 1, get_query_var( 'paged' ) ? intval( get_query_var( 'paged' ) ) : 1 );
}

/**
 * Sanitize category ID for use in query
 *
 * @param int $cat_id Category ID
 * @return int Sanitized category ID
 */
function filtergate_sanitize_cat_id( $cat_id ) {
	return absint( $cat_id );
}

/**
 * Get category name
 *
 * @param int $cat_id Category ID
 * @return string Category name
 */
function filtergate_get_category_name( $cat_id ) {
	$cat = get_term( $cat_id, 'category' );

	if ( is_wp_error( $cat ) || ! $cat ) {
		return '';
	}

	return $cat->name;
}

/**
 * Get all categories formatted for options
 *
 * @return array Array of category data
 */
function filtergate_get_categories_for_select() {
	$categories = get_categories( array(
		'hide_empty' => false,
		'orderby'    => 'name',
	) );

	$options = array();

	foreach ( $categories as $cat ) {
		$options[ $cat->term_id ] = $cat->name;
	}

	return $options;
}

/**
 * Get posts for archive filter
 *
 * @param array $args Filter arguments
 * @return WP_Query Query object
 */
function filtergate_get_posts( $args = array() ) {
	$query_builder = new FilterGate_Query_Builder();
	return $query_builder->build_query( $args );
}
