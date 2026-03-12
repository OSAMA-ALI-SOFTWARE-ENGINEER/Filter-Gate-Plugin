<?php
/**
 * Main FilterGate class
 *
 * Coordinates plugin functionality and initialization
 *
 * @package FilterGate
 */

defined( 'ABSPATH' ) || exit;

/**
 * FilterGate main class
 */
class FilterGate {

	/**
	 * Plugin instance
	 *
	 * @var FilterGate
	 */
	private static $instance = null;

	/**
	 * Get plugin instance (singleton)
	 *
	 * @return FilterGate Plugin instance
	 */
	public static function instance() {
		if ( null === static::$instance ) {
			static::$instance = new static();
		}

		return static::$instance;
	}

	/**
	 * Constructor
	 */
	public function __construct() {
		$this->init();
	}

	/**
	 * Initialize plugin
	 *
	 * @return void
	 */
	private function init() {
		// Enqueue assets
		add_action( 'wp_enqueue_scripts', array( $this, 'enqueue_frontend_assets' ) );
		add_action( 'enqueue_block_editor_assets', array( $this, 'enqueue_editor_assets' ) );

		// Register shortcode on init at priority 6 (after block at 5)
		add_action( 'init', array( $this, 'register_shortcode' ), 6 );
	}

	/**
	 * Enqueue frontend assets
	 *
	 * @return void
	 */
	public function enqueue_frontend_assets() {
		// Enqueue frontend styles
		wp_enqueue_style(
			'filtergate-style',
			FILTERGATE_URL . 'assets/css/frontend.css',
			array(),
			FILTERGATE_VERSION
		);

		// Enqueue frontend scripts
		wp_enqueue_script(
			'filtergate-script',
			FILTERGATE_URL . 'assets/js/frontend-filter.js',
			array(),
			FILTERGATE_VERSION,
			true
		);
	}

	/**
	 * Enqueue editor assets
	 *
	 * @return void
	 */
	public function enqueue_editor_assets() {
		// Editor styles - just enqueue, already registered in main plugin file
		wp_enqueue_style( 'filtergate-editor-style' );

		// Block editor script - just enqueue, already registered in main plugin file
		wp_enqueue_script( 'filtergate-block-editor' );
	}

	/**
	 * Register shortcode
	 *
	 * @return void
	 */
	public function register_shortcode() {
		$shortcode = new FilterGate_Shortcode();
		$shortcode->register();
	}

	/**
	 * Get categories for editor
	 *
	 * @return array Array of categories
	 */
	private function get_categories_for_editor() {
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
}
