<?php
/**
 * Block Registration class for FilterGate
 *
 * Handles Gutenberg block registration and rendering
 *
 * @package FilterGate
 */

defined( 'ABSPATH' ) || exit;

/**
 * Block Registration class
 */
class FilterGate_Block_Registration {

	/**
	 * Register block
	 *
	 * @return void
	 */
	public function register() {
		// Simple block registration - render.php handles the rendering
		register_block_type( FILTERGATE_DIR . '/block.json' );
	}

	/**
	 * Render block on frontend
	 *
	 * @param array $attributes Block attributes
	 * @return string Block HTML
	 */
	public function render( $attributes ) {
		// Get attributes with defaults
		$included_categories = isset( $attributes['includedCategories'] ) ? $attributes['includedCategories'] : array();
		$post_type           = isset( $attributes['postType'] ) ? $attributes['postType'] : 'post';
		$posts_per_page      = isset( $attributes['postsPerPage'] ) ? absint( $attributes['postsPerPage'] ) : 12;
		$display_style       = isset( $attributes['displayStyle'] ) ? $attributes['displayStyle'] : 'grid';
		$show_search         = isset( $attributes['showSearch'] ) ? (bool) $attributes['showSearch'] : true;
		$show_category_filter = isset( $attributes['showCategoryFilter'] ) ? (bool) $attributes['showCategoryFilter'] : true;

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
			return '<div class="filtergate filtergate--empty">' .
				   esc_html__( 'Please configure allowed categories for this filter.', 'filtergate' ) .
				   '</div>';
		}

		// Validate display style
		if ( ! in_array( $display_style, array( 'grid', 'list' ), true ) ) {
			$display_style = 'grid';
		}

		// Get query parameters
		$search_term       = isset( $_GET['s'] ) ? sanitize_text_field( wp_unslash( $_GET['s'] ) ) : '';
		$selected_category = isset( $_GET['cat'] ) ? absint( wp_unslash( $_GET['cat'] ) ) : 0;
		$paged             = isset( $_GET['paged'] ) ? absint( wp_unslash( $_GET['paged'] ) ) : 1;

		// Validate selected category against allowed categories
		if ( $selected_category && ! in_array( $selected_category, $included_categories, true ) ) {
			$selected_category = 0;
		}

		// Build query
		$query_builder = new FilterGate_Query_Builder();
		$query          = $query_builder->build_query( array(
			'allowed_categories' => $included_categories,
			'post_type'          => $post_type,
			'search_term'        => $search_term,
			'selected_category'  => $selected_category,
			'posts_per_page'     => $posts_per_page,
			'paged'              => $paged,
		) );

		// Enqueue styles
		wp_enqueue_style( 'filtergate-style' );

		// Build query args for pagination links
		$query_args = array();
		if ( ! empty( $search_term ) ) {
			$query_args['s'] = $search_term;
		}
		if ( $selected_category ) {
			$query_args['cat'] = $selected_category;
		}

		// Start output buffering
		ob_start();
		?>
		<div class="filtergate filtergate--<?php echo esc_attr( $display_style ); ?>">
			<!-- Search and filter form -->
			<form class="filtergate__form" method="get">
				<?php if ( $show_search ) : ?>
					<div class="filtergate__search">
						<input
							type="text"
							name="s"
							placeholder="<?php esc_attr_e( 'Search...', 'filtergate' ); ?>"
							value="<?php echo esc_attr( $search_term ); ?>"
							class="filtergate__input"
						>
						<button type="submit" class="filtergate__button">
							<?php esc_html_e( 'Search', 'filtergate' ); ?>
						</button>
					</div>
				<?php endif; ?>

				<?php if ( $show_category_filter ) : ?>
					<div class="filtergate__filters">
						<label for="<?php echo esc_attr( 'filtergate-cat-' . uniqid() ); ?>" class="filtergate__label">
							<?php esc_html_e( 'Filter by Category:', 'filtergate' ); ?>
						</label>
						<select name="cat" class="filtergate__select">
							<option value=""><?php esc_html_e( 'All Categories', 'filtergate' ); ?></option>
							<?php
							$filtered_cats = $query_builder->get_filtered_categories( $included_categories );
							foreach ( $filtered_cats as $cat ) :
								?>
								<option value="<?php echo esc_attr( $cat['id'] ); ?>" <?php selected( $selected_category, $cat['id'] ); ?>>
									<?php echo esc_html( $cat['name'] ); ?>
								</option>
								<?php
							endforeach;
							?>
						</select>
					</div>
				<?php endif; ?>
			</form>

			<!-- Results -->
			<div class="filtergate__results">
				<?php if ( $query->have_posts() ) : ?>
					<div class="filtergate__posts filtergate__posts--<?php echo esc_attr( $display_style ); ?>">
						<?php
						while ( $query->have_posts() ) :
							$query->the_post();
							?>
							<article class="filtergate__item">
								<?php if ( has_post_thumbnail() ) : ?>
									<div class="filtergate__image">
										<?php the_post_thumbnail( 'medium' ); ?>
									</div>
								<?php endif; ?>
								<div class="filtergate__content">
									<time class="filtergate__date">
										<?php echo esc_html( get_the_date() ); ?>
									</time>
									<h3 class="filtergate__title">
										<a href="<?php echo esc_url( get_permalink() ); ?>">
											<?php echo esc_html( get_the_title() ); ?>
										</a>
									</h3>
									<?php if ( get_the_excerpt() ) : ?>
										<p class="filtergate__excerpt">
											<?php echo wp_kses_post( get_the_excerpt() ); ?>
										</p>
									<?php endif; ?>
								</div>
							</article>
							<?php
						endwhile;
						?>
					</div>

					<!-- Pagination -->
					<?php if ( $query->max_num_pages > 1 ) : ?>
						<nav class="filtergate__pagination" aria-label="<?php esc_attr_e( 'Posts Pagination', 'filtergate' ); ?>">
							<?php
							$big = 999999999;
							$args = array(
								'base'      => str_replace( $big, '%#%', esc_url( get_pagenum_link( $big ) ) ),
								'format'    => '?paged=%#%' . ( ! empty( $query_args ) ? '&' . http_build_query( $query_args ) : '' ),
								'current'   => max( 1, $paged ),
								'total'     => $query->max_num_pages,
								'prev_text' => __( '← Previous', 'filtergate' ),
								'next_text' => __( 'Next →', 'filtergate' ),
								'type'      => 'list',
							);
							echo paginate_links( $args );
							?>
						</nav>
					<?php endif; ?>
				<?php else : ?>
					<p class="filtergate__no-results">
						<?php esc_html_e( 'No posts found.', 'filtergate' ); ?>
					</p>
				<?php endif; ?>

				<?php wp_reset_postdata(); ?>
			</div>
		</div>
		<?php

		/**
		 * Filter block output
		 *
		 * @param string $output Block HTML output
		 * @param array $attributes Block attributes
		 * @param WP_Query $query Query object
		 */
		$output = apply_filters( 'filtergate_block_output', ob_get_clean(), $attributes, $query );

		return $output;
	}
}
