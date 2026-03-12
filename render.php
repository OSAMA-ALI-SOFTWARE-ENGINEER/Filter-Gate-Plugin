<?php
/**
 * Dynamic block render template for FilterGate
 *
 * This file is called by WordPress when rendering the filtergate/filter block
 * on the frontend. The $attributes variable contains the block settings.
 *
 * @package FilterGate
 */

defined( 'ABSPATH' ) || exit;

// Get block attributes
$included_categories  = isset( $attributes['includedCategories'] ) ? $attributes['includedCategories'] : array();
$post_type            = isset( $attributes['postType'] ) ? $attributes['postType'] : 'post';
$posts_per_page       = isset( $attributes['postsPerPage'] ) ? absint( $attributes['postsPerPage'] ) : 12;
$display_style        = isset( $attributes['displayStyle'] ) ? $attributes['displayStyle'] : 'grid';

// Handle boolean attributes - check for explicit false value
$show_search          = true;
$show_category_filter = true;

// Check showSearch - handle various false representations
if ( isset( $attributes['showSearch'] ) ) {
	$val = $attributes['showSearch'];
	// Check for explicit false values: false, 0, "0", "false", ""
	if ( $val === false || $val === 0 || $val === '0' || $val === 'false' || $val === '' ) {
		$show_search = false;
	} elseif ( $val === true || $val === 1 || $val === '1' || $val === 'true' ) {
		$show_search = true;
	}
}

// Check showCategoryFilter - handle various false representations
if ( isset( $attributes['showCategoryFilter'] ) ) {
	$val = $attributes['showCategoryFilter'];
	if ( $val === false || $val === 0 || $val === '0' || $val === 'false' || $val === '' ) {
		$show_category_filter = false;
	} elseif ( $val === true || $val === 1 || $val === '1' || $val === 'true' ) {
		$show_category_filter = true;
	}
}

// Validate categories
if ( ! is_array( $included_categories ) ) {
	$included_categories = array();
}

$included_categories = filtergate_validate_categories( $included_categories );

// Validate post type
$post_type = filtergate_validate_post_type( $post_type );
if ( ! $post_type ) {
	$post_type = 'post';
}

// Return early if no categories selected
if ( empty( $included_categories ) ) {
	?>
	<div class="filtergate-container">
		<div class="filtergate-config-notice">
			<?php esc_html_e( 'Please configure allowed categories for this filter.', 'filtergate' ); ?>
		</div>
	</div>
	<?php
	return;
}

// Validate display style
if ( ! in_array( $display_style, array( 'grid', 'list' ), true ) ) {
	$display_style = 'grid';
}

// Get query parameters from URL
$search_term       = isset( $_GET['s'] ) ? sanitize_text_field( wp_unslash( $_GET['s'] ) ) : '';
$selected_category = isset( $_GET['cat'] ) ? absint( wp_unslash( $_GET['cat'] ) ) : 0;
$paged             = isset( $_GET['paged'] ) ? absint( wp_unslash( $_GET['paged'] ) ) : 1;

// Validate selected category against allowed categories
if ( $selected_category && ! in_array( $selected_category, $included_categories, true ) ) {
	$selected_category = 0;
}

// Build query
$query_builder = new FilterGate_Query_Builder();
$query         = $query_builder->build_query( array(
	'allowed_categories' => $included_categories,
	'post_type'          => $post_type,
	'search_term'        => $search_term,
	'selected_category'  => $selected_category,
	'posts_per_page'     => $posts_per_page,
	'paged'              => $paged,
) );

// Enqueue styles and scripts
wp_enqueue_style( 'filtergate-style' );
wp_enqueue_script(
	'filtergate-frontend',
	FILTERGATE_URL . 'assets/js/frontend-filter.js',
	array(),
	FILTERGATE_VERSION,
	true
);

// Build query args for pagination links
$query_args = array();
if ( ! empty( $search_term ) ) {
	$query_args['s'] = $search_term;
}
if ( $selected_category ) {
	$query_args['cat'] = $selected_category;
}
?>

<!-- FilterGate - Filters Section -->
<div class="filtergate-container">
	<!-- Search and Filter Controls -->
	<div class="filtergate-controls">
		<form class="filtergate-form" method="get" id="filtergate-form">
			<!-- Search Row -->
			<?php if ( $show_search ) : ?>
				<div class="filtergate-search-row">
					<div class="filtergate-search-wrapper">
						<svg class="filtergate-search-icon" viewBox="0 0 24 24" width="20" height="20" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><circle cx="11" cy="11" r="8"></circle><path d="m21 21-4.35-4.35"></path></svg>
						<input
							type="text"
							name="s"
							placeholder="<?php esc_attr_e( 'SEARCH...', 'filtergate' ); ?>"
							value="<?php echo esc_attr( $search_term ); ?>"
							class="filtergate-search-input"
						>
						<?php if ( ! empty( $search_term ) ) : ?>
							<button type="button" class="filtergate-clear-search" aria-label="<?php esc_attr_e( 'Clear search', 'filtergate' ); ?>">
								<svg viewBox="0 0 24 24" width="18" height="18" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><line x1="18" y1="6" x2="6" y2="18"></line><line x1="6" y1="6" x2="18" y2="18"></line></svg>
							</button>
						<?php endif; ?>
					</div>
					<button type="submit" class="filtergate-search-button">
						<?php esc_html_e( 'SEARCH', 'filtergate' ); ?>
					</button>
				</div>
			<?php else : ?>
				<!-- Preserve search term when search field is hidden -->
				<?php if ( ! empty( $search_term ) ) : ?>
					<input type="hidden" name="s" value="<?php echo esc_attr( $search_term ); ?>">
				<?php endif; ?>
			<?php endif; ?>

			<!-- Category Filter Row - Below on Right -->
			<?php if ( $show_category_filter ) : ?>
				<div class="filtergate-category-row">
					<select name="cat" class="filtergate-category-select" data-current-search="<?php echo esc_attr( $search_term ); ?>">
						<option value="">CATEGORY</option>
						<?php
						$filtered_cats = $query_builder->get_filtered_categories( $included_categories );
						foreach ( $filtered_cats as $cat ) :
							// Get the category archive URL
							$cat_link = get_category_link( $cat['id'] );
							// Add allowed categories as query parameter to restrict archive display
							$separator = strpos( $cat_link, '?' ) !== false ? '&' : '?';
							$cat_link_with_restriction = $cat_link . $separator . 'allowed_cats=' . implode( ',', $included_categories );
							?>
							<option value="<?php echo esc_attr( $cat_link_with_restriction ); ?>" <?php selected( $selected_category, $cat['id'] ); ?>>
								<?php echo esc_html( $cat['name'] ); ?>
							</option>
							<?php
						endforeach;
						?>
					</select>
				</div>
			<?php endif; ?>
		</form>
	</div>

	<!-- Results Section - Hidden as we redirect to category archive -->
	<!-- Results are displayed on the actual category archive page template -->
</div>
