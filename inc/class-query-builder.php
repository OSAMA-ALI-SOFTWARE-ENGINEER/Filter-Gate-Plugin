<?php
/**
 * Query Builder class for FilterGate
 *
 * Handles construction of WP_Query with restricted category filtering
 *
 * @package FilterGate
 */

defined( 'ABSPATH' ) || exit;

/**
 * Query Builder class
 */
class FilterGate_Query_Builder {

	/**
	 * Build query with category restrictions
	 *
	 * @param array $args Query arguments
	 *        - allowed_categories: array of category IDs to restrict search to
	 *        - post_type: post type slug (post, news, library, etc)
	 *        - search_term: search string (optional)
	 *        - selected_category: single category to filter by (optional)
	 *        - posts_per_page: posts to display per page (default: 12)
	 *        - paged: page number (default: 1)
	 * @return WP_Query Query object
	 */
	public function build_query( $args = array() ) {
		// Validate input
		$allowed_categories = isset( $args['allowed_categories'] ) ? (array) $args['allowed_categories'] : array();
		$post_type          = isset( $args['post_type'] ) ? $args['post_type'] : 'post';
		$search_term        = isset( $args['search_term'] ) ? sanitize_text_field( $args['search_term'] ) : '';
		$selected_category  = isset( $args['selected_category'] ) ? absint( $args['selected_category'] ) : 0;
		$posts_per_page     = isset( $args['posts_per_page'] ) ? absint( $args['posts_per_page'] ) : 12;
		$paged              = isset( $args['paged'] ) ? absint( $args['paged'] ) : 1;

		// Set minimum values
		if ( $posts_per_page < 1 ) {
			$posts_per_page = 12;
		}
		if ( $paged < 1 ) {
			$paged = 1;
		}

		// Return empty query if no allowed categories
		if ( empty( $allowed_categories ) ) {
			return new WP_Query( array( 's' => 'xxxnopostsfoundxxx' ) );
		}

		// Sanitize category IDs
		$allowed_categories = array_map( 'absint', $allowed_categories );
		$allowed_categories = array_filter( $allowed_categories );

		// Build taxonomy query - only allowed categories
		$tax_query = array(
			array(
				'taxonomy' => 'category',
				'field'    => 'id',
				'terms'    => $allowed_categories,
				'operator' => 'IN',
			),
		);

		// If specific category selected, AND it with allowed categories
		if ( $selected_category && in_array( $selected_category, $allowed_categories, true ) ) {
			$tax_query[] = array(
				'taxonomy' => 'category',
				'field'    => 'id',
				'terms'    => array( $selected_category ),
				'operator' => 'IN',
			);
			// Set tax_query relation to AND
			$tax_query['relation'] = 'AND';
		}

		// Build query args
		$query_args = array(
			'post_type'      => $post_type,
			'posts_per_page' => $posts_per_page,
			'paged'          => $paged,
			'orderby'        => 'date',
			'order'          => 'DESC',
			'tax_query'      => $tax_query,
		);

		// Add search term if provided
		if ( ! empty( $search_term ) ) {
			$query_args['s'] = $search_term;
		}

		/**
		 * Filter query arguments before creating query
		 *
		 * @param array $query_args Query arguments
		 * @param array $args Original arguments
		 */
		$query_args = apply_filters( 'filtergate_query_args', $query_args, $args );

		return new WP_Query( $query_args );
	}

	/**
	 * Get category name from ID
	 *
	 * @param int $cat_id Category ID
	 * @return string Category name
	 */
	public function get_category_name( $cat_id ) {
		$cat_id = absint( $cat_id );
		return (string) get_cat_name( $cat_id );
	}

	/**
	 * Get filtered categories for display
	 *
	 * @param array $allowed_categories Array of allowed category IDs
	 * @return array Array of category data
	 */
	public function get_filtered_categories( $allowed_categories ) {
		if ( empty( $allowed_categories ) ) {
			return array();
		}

		$allowed_categories = array_map( 'absint', $allowed_categories );
		$categories         = array();

		foreach ( $allowed_categories as $cat_id ) {
			$cat = get_term( $cat_id, 'category' );

			if ( ! is_wp_error( $cat ) && $cat ) {
				$categories[ $cat->term_id ] = array(
					'id'   => $cat->term_id,
					'name' => $cat->name,
					'slug' => $cat->slug,
				);
			}
		}

		return $categories;
	}
}
