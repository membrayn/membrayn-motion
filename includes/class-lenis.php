<?php
defined( 'ABSPATH' ) || exit;

/**
 * Optional Lenis smooth scrolling (Settings > Membrayn Motion). Off by default.
 * Never runs in the Elementor editor or its preview.
 */
class Membrayn_Motion_Lenis {

	private static $instance = null;

	public static function instance() {
		if ( null === self::$instance ) {
			self::$instance = new self();
		}
		return self::$instance;
	}

	private function __construct() {
		add_action( 'wp_enqueue_scripts', array( $this, 'enqueue' ), 20 );
		add_filter( 'script_loader_tag', array( $this, 'exclude_from_optimizers' ), 10, 2 );
	}

	/**
	 * True when smooth scrolling should run on this request.
	 */
	public static function active() {
		if ( is_admin() || is_customize_preview() || ! Membrayn_Motion_Settings::get( 'lenis' ) ) {
			return false;
		}
		if ( isset( $_GET['elementor-preview'] ) ) { // phpcs:ignore WordPress.Security.NonceVerification
			return false;
		}
		if ( class_exists( '\Elementor\Plugin' ) && \Elementor\Plugin::$instance ) {
			$p = \Elementor\Plugin::$instance;
			if ( ( $p->editor && $p->editor->is_edit_mode() ) || ( $p->preview && $p->preview->is_preview_mode() ) ) {
				return false;
			}
		}
		return true;
	}

	public function enqueue() {
		if ( ! self::active() ) {
			return;
		}

		// Lenis needs the browser's own smooth scrolling switched off, or the two fight.
		$css = 'html.lenis,html.lenis body{height:auto}'
			. '.lenis.lenis-smooth{scroll-behavior:auto!important}'
			. '.lenis:not(.lenis-autoToggle).lenis-stopped{overflow:clip}'
			. '.lenis [data-lenis-prevent],.lenis [data-lenis-prevent-wheel],.lenis [data-lenis-prevent-touch]{overscroll-behavior:contain}';
		wp_register_style( 'membrayn-motion-lenis', false, array(), MEMBRAYN_MOTION_VERSION );
		wp_enqueue_style( 'membrayn-motion-lenis' );
		wp_add_inline_style( 'membrayn-motion-lenis', $css );

		wp_register_script( 'membrayn-motion-lenis-lib', MEMBRAYN_MOTION_URL . 'assets/vendor/lenis.min.js', array(), '1.3.28', true );
		wp_register_script( 'membrayn-motion-lenis', MEMBRAYN_MOTION_URL . 'assets/js/membrayn-lenis.js', array( 'membrayn-motion-lenis-lib' ), MEMBRAYN_MOTION_VERSION, true );
		wp_localize_script(
			'membrayn-motion-lenis',
			'MembraynLenisConfig',
			array(
				'duration' => (float) Membrayn_Motion_Settings::get( 'lenis_duration' ),
				'touch'    => (bool) Membrayn_Motion_Settings::get( 'lenis_touch' ),
				'exclude'  => (string) Membrayn_Motion_Settings::get( 'lenis_exclude' ),
			)
		);
		wp_enqueue_script( 'membrayn-motion-lenis' );
	}

	public function exclude_from_optimizers( $tag, $handle ) {
		if ( in_array( $handle, array( 'membrayn-motion-lenis-lib', 'membrayn-motion-lenis' ), true ) && false === strpos( $tag, 'data-no-optimize' ) ) {
			$tag = str_replace( '<script ', '<script data-no-optimize="1" data-no-defer="1" data-cfasync="false" data-wpmeteor-nooptimize="true" nowprocket ', $tag );
		}
		return $tag;
	}
}
