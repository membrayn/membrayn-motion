<?php
defined( 'ABSPATH' ) || exit;

/**
 * Registers the "Membrayn Motion" widget category and our custom Elementor widgets.
 */
class Membrayn_Motion_Widgets {

	private static $instance = null;

	public static function instance() {
		if ( null === self::$instance ) {
			self::$instance = new self();
		}
		return self::$instance;
	}

	private function __construct() {
		add_action( 'elementor/elements/categories_registered', array( $this, 'register_category' ) );
		add_action( 'elementor/widgets/register', array( $this, 'register_widgets' ) );
		add_filter( 'elementor/editor/localize_settings', array( $this, 'move_category_to_top' ) );
		add_action( 'elementor/frontend/after_register_styles', array( $this, 'register_styles' ) );
	}

	public function register_styles() {
		wp_register_style( 'membrayn-motion-widgets', MEMBRAYN_MOTION_URL . 'assets/css/widgets.css', array(), MEMBRAYN_MOTION_VERSION );
	}

	public function register_category( $elements_manager ) {
		$elements_manager->add_category(
			'membrayn-motion',
			array(
				'title' => __( 'Membrayn Widgets', 'membrayn-motion' ),
				'icon'  => 'eicon-animation',
			)
		);
	}

	/**
	 * Elementor adds new categories at the bottom of the panel and offers no position
	 * setting, so move ours to the top of the list the editor receives.
	 */
	public function move_category_to_top( $settings ) {
		if ( empty( $settings['initial_document']['panel']['elements_categories'] ) || ! is_array( $settings['initial_document']['panel']['elements_categories'] ) ) {
			return $settings;
		}

		$categories = $settings['initial_document']['panel']['elements_categories'];
		if ( ! isset( $categories['membrayn-motion'] ) ) {
			return $settings;
		}

		$ours = array( 'membrayn-motion' => $categories['membrayn-motion'] );
		unset( $categories['membrayn-motion'] );
		$settings['initial_document']['panel']['elements_categories'] = $ours + $categories;

		return $settings;
	}

	public function register_widgets( $widgets_manager ) {
		// Make sure the stylesheet handle exists even if Elementor's hook already ran.
		$this->register_styles();

		require_once MEMBRAYN_MOTION_PATH . 'includes/widgets/class-pinned-reveal.php';
		$widgets_manager->register( new Membrayn_Motion_Pinned_Reveal() );

		require_once MEMBRAYN_MOTION_PATH . 'includes/widgets/class-image-sequence.php';
		$widgets_manager->register( new Membrayn_Motion_Image_Sequence() );
	}
}
