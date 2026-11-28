<?php
defined( 'ABSPATH' ) || exit;

use Elementor\Controls_Manager;
use Elementor\Plugin;

/**
 * Adds a "Membrayn Motion" section to every Elementor widget, container and
 * legacy section (Advanced tab), and loads GSAP only when it is used.
 */
class Membrayn_Motion_Controls {

	private static $instance = null;

	public static function instance() {
		if ( null === self::$instance ) {
			self::$instance = new self();
		}
		return self::$instance;
	}

	private function __construct() {
		// Controls.
		add_action( 'elementor/element/common/_section_style/after_section_end', array( $this, 'add_controls' ), 10, 2 );
		add_action( 'elementor/element/container/section_layout/after_section_end', array( $this, 'add_controls' ), 10, 2 );
		add_action( 'elementor/element/section/section_advanced/after_section_end', array( $this, 'add_controls' ), 10, 2 );

		// Assets.
		add_action( 'wp_enqueue_scripts', array( $this, 'register_assets' ), 5 );
		add_action( 'elementor/preview/enqueue_scripts', array( $this, 'enqueue_assets' ) );
		add_action( 'wp_head', array( $this, 'print_head_snippet' ), 1 );
		add_filter( 'script_loader_tag', array( $this, 'exclude_from_optimizers' ), 10, 2 );

		// Load the scripts only on pages that actually use a Membrayn Motion effect.
		add_action( 'elementor/frontend/widget/before_render', array( $this, 'maybe_enqueue' ) );
		add_action( 'elementor/frontend/container/before_render', array( $this, 'maybe_enqueue' ) );
		add_action( 'elementor/frontend/section/before_render', array( $this, 'maybe_enqueue' ) );
	}

	/* ------------------------------------------------------------------ */
	/* Controls                                                            */
	/* ------------------------------------------------------------------ */

	public function add_controls( $element, $args ) {
		$element->start_controls_section(
			'mbm_motion',
			array(
				'label' => __( 'Membrayn Motion', 'membrayn-motion' ),
				'tab'   => Controls_Manager::TAB_ADVANCED,
			)
		);

		$this->add_scroll_controls( $element );
		$this->add_mouse_controls( $element );
		$this->add_sticky_controls( $element );
		$this->add_entrance_controls( $element );

		$element->end_controls_section();
	}

	private function add_entrance_controls( $element ) {
		$element->add_control(
			'mbm_anim',
			array(
				'separator'            => 'before',
				'label'              => __( 'Entrance Animation', 'membrayn-motion' ),
				'type'               => Controls_Manager::SELECT,
				'default'            => '',
				'options'            => array(
					''           => __( 'None', 'membrayn-motion' ),
					'fade'       => __( 'Fade in', 'membrayn-motion' ),
					'fade-up'    => __( 'Fade in up', 'membrayn-motion' ),
					'fade-down'  => __( 'Fade in down', 'membrayn-motion' ),
					'fade-left'  => __( 'Fade in from left', 'membrayn-motion' ),
					'fade-right' => __( 'Fade in from right', 'membrayn-motion' ),
					'zoom-in'    => __( 'Zoom in', 'membrayn-motion' ),
					'zoom-out'   => __( 'Zoom out', 'membrayn-motion' ),
					'blur-in'    => __( 'Blur in', 'membrayn-motion' ),
					'parallax'   => __( 'Parallax (scroll speed)', 'membrayn-motion' ),
				),
				'prefix_class'       => 'mbm-anim-',
				'frontend_available' => true,
			)
		);

		$element->add_control(
			'mbm_conflict_note',
			array(
				'type'            => Controls_Manager::RAW_HTML,
				'raw'             => esc_html__( 'Tip: use only one entrance animation per element. If this element also has an animation from Elementor or another plugin, turn that one off to avoid conflict.', 'membrayn-motion' ),
				'content_classes' => 'elementor-descriptor',
				'condition'       => array( 'mbm_anim!' => '' ),
			)
		);

		$entrance = array( 'mbm_anim!' => array( '', 'parallax' ) );

		$element->add_control(
			'mbm_duration',
			array(
				'label'              => __( 'Duration (s)', 'membrayn-motion' ),
				'type'               => Controls_Manager::NUMBER,
				'default'            => 0.8,
				'min'                => 0.1,
				'max'                => 5,
				'step'               => 0.1,
				'condition'          => $entrance,
				'frontend_available' => true,
			)
		);

		$element->add_control(
			'mbm_delay',
			array(
				'label'              => __( 'Delay (s)', 'membrayn-motion' ),
				'type'               => Controls_Manager::NUMBER,
				'default'            => 0,
				'min'                => 0,
				'max'                => 5,
				'step'               => 0.1,
				'condition'          => $entrance,
				'frontend_available' => true,
			)
		);

		$element->add_control(
			'mbm_distance',
			array(
				'label'              => __( 'Distance (px)', 'membrayn-motion' ),
				'type'               => Controls_Manager::NUMBER,
				'default'            => 40,
				'min'                => 0,
				'max'                => 400,
				'condition'          => array( 'mbm_anim' => array( 'fade-up', 'fade-down', 'fade-left', 'fade-right' ) ),
				'frontend_available' => true,
			)
		);

		$element->add_control(
			'mbm_ease',
			array(
				'label'              => __( 'Easing', 'membrayn-motion' ),
				'type'               => Controls_Manager::SELECT,
				'default'            => 'power3.out',
				'options'            => array(
					'power2.out'      => __( 'Smooth', 'membrayn-motion' ),
					'power3.out'      => __( 'Smoother', 'membrayn-motion' ),
					'power4.out'      => __( 'Snappy', 'membrayn-motion' ),
					'expo.out'        => __( 'Dramatic', 'membrayn-motion' ),
					'back.out(1.7)'   => __( 'Slight overshoot', 'membrayn-motion' ),
					'elastic.out(1,0.5)' => __( 'Elastic', 'membrayn-motion' ),
					'none'            => __( 'Linear', 'membrayn-motion' ),
				),
				'condition'          => $entrance,
				'frontend_available' => true,
			)
		);

		$element->add_control(
			'mbm_start',
			array(
				'label'              => __( 'Trigger point', 'membrayn-motion' ),
				'type'               => Controls_Manager::SELECT,
				'default'            => 'top 85%',
				'options'            => array(
					'top 95%' => __( 'As soon as it enters', 'membrayn-motion' ),
					'top 85%' => __( 'Early (85% down the screen)', 'membrayn-motion' ),
					'top 70%' => __( 'Middle-ish (70%)', 'membrayn-motion' ),
					'top 50%' => __( 'Centre of the screen', 'membrayn-motion' ),
				),
				'condition'          => $entrance,
				'frontend_available' => true,
			)
		);

		$element->add_control(
			'mbm_once',
			array(
				'label'              => __( 'Play once', 'membrayn-motion' ),
				'type'               => Controls_Manager::SWITCHER,
				'default'            => 'yes',
				'return_value'       => 'yes',
				'description'        => __( 'Off: the animation reverses when you scroll back up.', 'membrayn-motion' ),
				'condition'          => $entrance,
				'frontend_available' => true,
			)
		);

		$element->add_control(
			'mbm_speed',
			array(
				'label'              => __( 'Parallax speed', 'membrayn-motion' ),
				'type'               => Controls_Manager::NUMBER,
				'default'            => 0.2,
				'min'                => -1,
				'max'                => 1,
				'step'               => 0.05,
				'description'        => __( 'Positive moves against the scroll, negative with it. Small values (0.1 to 0.4) look best.', 'membrayn-motion' ),
				'condition'          => array( 'mbm_anim' => 'parallax' ),
				'frontend_available' => true,
			)
		);

		$element->add_control(
			'mbm_disable_on',
			array(
				'label'              => __( 'Turn off on', 'membrayn-motion' ),
				'type'               => Controls_Manager::SELECT,
				'default'            => '',
				'options'            => array(
					''              => __( 'Nothing (animate everywhere)', 'membrayn-motion' ),
					'mobile'        => __( 'Mobile', 'membrayn-motion' ),
					'tablet_mobile' => __( 'Tablet and mobile', 'membrayn-motion' ),
				),
				'condition'          => array( 'mbm_anim!' => '' ),
				'frontend_available' => true,
			)
		);
	}


	private function add_scroll_controls( $element ) {
		$element->add_control(
			'mbm_scroll_on',
			array(
				'label'              => __( 'Scrolling Effects', 'membrayn-motion' ),
				'type'               => Controls_Manager::SWITCHER,
				'return_value'       => 'yes',
				'default'            => '',
				'prefix_class'       => 'mbm-scroll-',
				'frontend_available' => true,
			)
		);

		$on = array( 'mbm_scroll_on' => 'yes' );

		$element->add_control(
			'mbm_move_note',
			array(
				'type'            => Controls_Manager::RAW_HTML,
				'raw'             => esc_html__( 'Entrance, scroll and mouse effects all move the element, so use one of them per element. If you set more than one, scroll wins, then mouse, then entrance. To combine them, put one on a container and another on the widget inside it.', 'membrayn-motion' ),
				'content_classes' => 'elementor-descriptor',
				'condition'       => $on,
			)
		);

		$element->add_control(
			'mbm_scroll_y',
			array(
				'label'              => __( 'Vertical movement (px)', 'membrayn-motion' ),
				'type'               => Controls_Manager::NUMBER,
				'default'            => 0,
				'min'                => -1000,
				'max'                => 1000,
				'description'        => __( 'Total distance travelled while scrolling through the range. Positive moves it up, negative moves it down.', 'membrayn-motion' ),
				'condition'          => $on,
				'frontend_available' => true,
			)
		);

		$element->add_control(
			'mbm_scroll_x',
			array(
				'label'              => __( 'Horizontal movement (px)', 'membrayn-motion' ),
				'type'               => Controls_Manager::NUMBER,
				'default'            => 0,
				'min'                => -1000,
				'max'                => 1000,
				'description'        => __( 'Positive moves it left, negative moves it right.', 'membrayn-motion' ),
				'condition'          => $on,
				'frontend_available' => true,
			)
		);

		$fade_options = array(
			''       => __( 'None', 'membrayn-motion' ),
			'in'     => __( 'Fade in', 'membrayn-motion' ),
			'out'    => __( 'Fade out', 'membrayn-motion' ),
			'in-out' => __( 'Fade in, then out', 'membrayn-motion' ),
		);

		$element->add_control(
			'mbm_scroll_opacity',
			array(
				'label'              => __( 'Transparency', 'membrayn-motion' ),
				'type'               => Controls_Manager::SELECT,
				'default'            => '',
				'options'            => $fade_options,
				'condition'          => $on,
				'frontend_available' => true,
			)
		);

		$element->add_control(
			'mbm_scroll_blur_mode',
			array(
				'label'              => __( 'Blur', 'membrayn-motion' ),
				'type'               => Controls_Manager::SELECT,
				'default'            => '',
				'options'            => array(
					''       => __( 'None', 'membrayn-motion' ),
					'in'     => __( 'Blurry to sharp', 'membrayn-motion' ),
					'out'    => __( 'Sharp to blurry', 'membrayn-motion' ),
					'in-out' => __( 'Blurry, sharp, blurry', 'membrayn-motion' ),
				),
				'condition'          => $on,
				'frontend_available' => true,
			)
		);

		$element->add_control(
			'mbm_scroll_blur',
			array(
				'label'              => __( 'Blur amount (px)', 'membrayn-motion' ),
				'type'               => Controls_Manager::NUMBER,
				'default'            => 8,
				'min'                => 1,
				'max'                => 40,
				'condition'          => array(
					'mbm_scroll_on'         => 'yes',
					'mbm_scroll_blur_mode!' => '',
				),
				'frontend_available' => true,
			)
		);

		$element->add_control(
			'mbm_scroll_rotate',
			array(
				'label'              => __( 'Rotate (degrees)', 'membrayn-motion' ),
				'type'               => Controls_Manager::NUMBER,
				'default'            => 0,
				'min'                => -360,
				'max'                => 360,
				'description'        => __( 'Total rotation across the range.', 'membrayn-motion' ),
				'condition'          => $on,
				'frontend_available' => true,
			)
		);

		$element->add_control(
			'mbm_scroll_scale_from',
			array(
				'label'              => __( 'Scale at start', 'membrayn-motion' ),
				'type'               => Controls_Manager::NUMBER,
				'default'            => 1,
				'min'                => 0.1,
				'max'                => 3,
				'step'               => 0.05,
				'condition'          => $on,
				'frontend_available' => true,
			)
		);

		$element->add_control(
			'mbm_scroll_scale_to',
			array(
				'label'              => __( 'Scale at end', 'membrayn-motion' ),
				'type'               => Controls_Manager::NUMBER,
				'default'            => 1,
				'min'                => 0.1,
				'max'                => 3,
				'step'               => 0.05,
				'description'        => __( 'Set start and end to different values to scale while scrolling, e.g. 1 and 1.2.', 'membrayn-motion' ),
				'condition'          => $on,
				'frontend_available' => true,
			)
		);

		$element->add_control(
			'mbm_scroll_range',
			array(
				'label'              => __( 'Viewport range', 'membrayn-motion' ),
				'type'               => Controls_Manager::SELECT,
				'default'            => 'full',
				'options'            => array(
					'full'  => __( 'Whole time it is on screen', 'membrayn-motion' ),
					'enter' => __( 'Only while entering', 'membrayn-motion' ),
					'leave' => __( 'Only while leaving', 'membrayn-motion' ),
				),
				'condition'          => $on,
				'frontend_available' => true,
			)
		);

		$element->add_control(
			'mbm_scroll_smooth',
			array(
				'label'              => __( 'Smoothing (s)', 'membrayn-motion' ),
				'type'               => Controls_Manager::NUMBER,
				'default'            => 0.5,
				'min'                => 0,
				'max'                => 3,
				'step'               => 0.1,
				'description'        => __( 'How long the effect takes to catch up with your scrolling. 0 follows the scrollbar exactly.', 'membrayn-motion' ),
				'condition'          => $on,
				'frontend_available' => true,
			)
		);

		$element->add_control(
			'mbm_scroll_off',
			array(
				'label'              => __( 'Turn off on', 'membrayn-motion' ),
				'type'               => Controls_Manager::SELECT,
				'default'            => '',
				'options'            => array(
					''              => __( 'Nothing (animate everywhere)', 'membrayn-motion' ),
					'mobile'        => __( 'Mobile', 'membrayn-motion' ),
					'tablet_mobile' => __( 'Tablet and mobile', 'membrayn-motion' ),
				),
				'condition'          => $on,
				'frontend_available' => true,
			)
		);
	}

	private function add_mouse_controls( $element ) {
		$element->add_control(
			'mbm_mouse',
			array(
				'separator'          => 'before',
				'label'              => __( 'Mouse Effects', 'membrayn-motion' ),
				'type'               => Controls_Manager::SELECT,
				'default'            => '',
				'options'            => array(
					''          => __( 'None', 'membrayn-motion' ),
					'track'     => __( 'Mouse track (follows the cursor)', 'membrayn-motion' ),
					'tilt'      => __( '3D tilt (leans toward the cursor)', 'membrayn-motion' ),
					'magnetic'  => __( 'Magnetic (pulled toward the cursor)', 'membrayn-motion' ),
					'spotlight' => __( 'Spotlight (soft glow follows the cursor)', 'membrayn-motion' ),
				),
				'description'        => __( 'Only runs on devices with a mouse. Touch screens ignore it.', 'membrayn-motion' ),
				'prefix_class'       => 'mbm-mouse-',
				'frontend_available' => true,
			)
		);

		$track = array( 'mbm_mouse' => 'track' );
		$tilt  = array( 'mbm_mouse' => 'tilt' );

		$element->add_control(
			'mbm_mouse_strength',
			array(
				'label'              => __( 'Strength (px)', 'membrayn-motion' ),
				'type'               => Controls_Manager::NUMBER,
				'default'            => 30,
				'min'                => 1,
				'max'                => 300,
				'condition'          => $track,
				'frontend_available' => true,
			)
		);

		$element->add_control(
			'mbm_mouse_direction',
			array(
				'label'              => __( 'Direction', 'membrayn-motion' ),
				'type'               => Controls_Manager::SELECT,
				'default'            => 'with',
				'options'            => array(
					'with'    => __( 'Moves with the cursor', 'membrayn-motion' ),
					'against' => __( 'Moves against the cursor', 'membrayn-motion' ),
				),
				'condition'          => $track,
				'frontend_available' => true,
			)
		);

		$element->add_control(
			'mbm_tilt_max',
			array(
				'label'              => __( 'Maximum tilt (degrees)', 'membrayn-motion' ),
				'type'               => Controls_Manager::NUMBER,
				'default'            => 10,
				'min'                => 1,
				'max'                => 45,
				'condition'          => $tilt,
				'frontend_available' => true,
			)
		);

		$element->add_control(
			'mbm_tilt_glare',
			array(
				'label'              => __( 'Glare', 'membrayn-motion' ),
				'type'               => Controls_Manager::SWITCHER,
				'return_value'       => 'yes',
				'default'            => '',
				'description'        => __( 'A soft sheen of light moves across the surface as it tilts.', 'membrayn-motion' ),
				'condition'          => $tilt,
				'frontend_available' => true,
			)
		);

		$element->add_control(
			'mbm_mouse_depth',
			array(
				'label'              => __( 'Depth multiplier', 'membrayn-motion' ),
				'type'               => Controls_Manager::NUMBER,
				'default'            => 1,
				'min'                => 0.25,
				'max'                => 4,
				'step'               => 0.25,
				'description'        => __( 'Scales the movement. Give layered elements different values (for example 0.5 for the background and 2 for the foreground) to create depth.', 'membrayn-motion' ),
				'condition'          => array( 'mbm_mouse' => array( 'track', 'tilt' ) ),
				'frontend_available' => true,
			)
		);

		$magnetic = array( 'mbm_mouse' => 'magnetic' );

		$element->add_control(
			'mbm_magnet_strength',
			array(
				'label'              => __( 'Pull strength', 'membrayn-motion' ),
				'type'               => Controls_Manager::NUMBER,
				'default'            => 0.3,
				'min'                => 0.05,
				'max'                => 0.8,
				'step'               => 0.05,
				'description'        => __( 'How far it moves toward the cursor, as a fraction of the distance. Keep it small so buttons stay easy to click.', 'membrayn-motion' ),
				'condition'          => $magnetic,
				'frontend_available' => true,
			)
		);

		$element->add_control(
			'mbm_magnet_radius',
			array(
				'label'              => __( 'Pull radius (px)', 'membrayn-motion' ),
				'type'               => Controls_Manager::NUMBER,
				'default'            => 100,
				'min'                => 20,
				'max'                => 400,
				'description'        => __( 'How close the cursor must get, measured from the edge of the element.', 'membrayn-motion' ),
				'condition'          => $magnetic,
				'frontend_available' => true,
			)
		);

		$spot = array( 'mbm_mouse' => 'spotlight' );

		$element->add_control(
			'mbm_spot_color',
			array(
				'label'              => __( 'Glow colour', 'membrayn-motion' ),
				'type'               => Controls_Manager::COLOR,
				'default'            => '#ffffff',
				'condition'          => $spot,
				'frontend_available' => true,
			)
		);

		$element->add_control(
			'mbm_spot_size',
			array(
				'label'              => __( 'Glow size (px)', 'membrayn-motion' ),
				'type'               => Controls_Manager::NUMBER,
				'default'            => 260,
				'min'                => 40,
				'max'                => 1000,
				'condition'          => $spot,
				'frontend_available' => true,
			)
		);

		$element->add_control(
			'mbm_spot_opacity',
			array(
				'label'              => __( 'Glow intensity', 'membrayn-motion' ),
				'type'               => Controls_Manager::NUMBER,
				'default'            => 0.25,
				'min'                => 0.05,
				'max'                => 1,
				'step'               => 0.05,
				'condition'          => $spot,
				'frontend_available' => true,
			)
		);
	}

	private function add_sticky_controls( $element ) {
		$element->add_responsive_control(
			'mbm_sticky',
			array(
				'separator'            => 'before',
				'label'                => __( 'Sticky', 'membrayn-motion' ),
				'type'                 => Controls_Manager::SELECT,
				'default'              => '',
				'options'              => array(
					''       => __( 'None', 'membrayn-motion' ),
					'top'    => __( 'Stick to top', 'membrayn-motion' ),
					'bottom' => __( 'Stick to bottom', 'membrayn-motion' ),
					'off'    => __( 'Not sticky on this device', 'membrayn-motion' ),
				),
				'selectors_dictionary' => array(
					'top'    => 'position: sticky; top: var(--mbm-sticky-offset, 0px); bottom: auto; z-index: 90; align-self: flex-start;',
					'bottom' => 'position: sticky; bottom: var(--mbm-sticky-offset, 0px); top: auto; z-index: 90; align-self: flex-end;',
					'off'    => 'position: static; top: auto; bottom: auto;',
				),
				'selectors'            => array(
					'{{WRAPPER}}' => '{{VALUE}}',
				),
			)
		);

		$element->add_responsive_control(
			'mbm_sticky_offset',
			array(
				'label'      => __( 'Offset', 'membrayn-motion' ),
				'type'       => Controls_Manager::SLIDER,
				'size_units' => array( 'px', 'vh' ),
				'range'      => array(
					'px' => array( 'min' => 0, 'max' => 400 ),
					'vh' => array( 'min' => 0, 'max' => 50 ),
				),
				'default'    => array( 'size' => 0, 'unit' => 'px' ),
				'selectors'  => array(
					'{{WRAPPER}}' => '--mbm-sticky-offset: {{SIZE}}{{UNIT}};',
				),
				'condition'  => array( 'mbm_sticky!' => array( '', 'off' ) ),
			)
		);

		$element->add_control(
			'mbm_sticky_note',
			array(
				'type'            => Controls_Manager::RAW_HTML,
				'raw'             => esc_html__( 'Sticky only works inside a parent that is taller than the element, for example a column next to long content. It stops working if a parent container has Overflow set to Hidden or Auto.', 'membrayn-motion' ),
				'content_classes' => 'elementor-descriptor',
				'condition'       => array( 'mbm_sticky!' => array( '', 'off' ) ),
			)
		);
	}

	/* ------------------------------------------------------------------ */
	/* Assets                                                              */
	/* ------------------------------------------------------------------ */

	public function register_assets() {
		// On pages that use an effect, load the scripts from the <head> with `defer`
		// (WordPress 6.3+) so they download in parallel with the page instead of
		// after it. This shortens the time animated elements stay hidden on first load.
		$early = ! $this->is_editor() && $this->page_uses_motion() && version_compare( get_bloginfo( 'version' ), '6.3', '>=' );
		$args  = $early ? array( 'strategy' => 'defer', 'in_footer' => false ) : true;

		wp_register_script( 'membrayn-motion-gsap', MEMBRAYN_MOTION_URL . 'assets/vendor/gsap.min.js', array(), '3.15.1', $args );
		wp_register_script( 'membrayn-motion-scrolltrigger', MEMBRAYN_MOTION_URL . 'assets/vendor/ScrollTrigger.min.js', array( 'membrayn-motion-gsap' ), '3.15.1', $args );

		$deps = array( 'membrayn-motion-gsap', 'membrayn-motion-scrolltrigger' );
		// Not needed when loading early: our script waits for Elementor's init event itself,
		// and depending on a footer script would drag it back into the footer.
		if ( ! $early && wp_script_is( 'elementor-frontend', 'registered' ) ) {
			$deps[] = 'elementor-frontend';
		}

		wp_register_script( 'membrayn-motion', MEMBRAYN_MOTION_URL . 'assets/js/membrayn-motion.js', $deps, MEMBRAYN_MOTION_VERSION, $args );
		wp_localize_script(
			'membrayn-motion',
			'MembraynMotionConfig',
			array(
				'mobileBp' => (int) Membrayn_Motion_Settings::get( 'mobile_bp' ),
				'tabletBp' => (int) Membrayn_Motion_Settings::get( 'tablet_bp' ),
				'debug'    => (bool) Membrayn_Motion_Settings::get( 'debug' ) && ! $this->is_editor(),
				'lenis'    => Membrayn_Motion_Lenis::active(),
			)
		);

		wp_register_style( 'membrayn-motion-effects', MEMBRAYN_MOTION_URL . 'assets/css/effects.css', array(), MEMBRAYN_MOTION_VERSION );

		if ( $early ) {
			$this->enqueue_all();
		}
	}

	/**
	 * True when the current page's Elementor data contains a Membrayn Motion effect.
	 */
	private function page_uses_motion() {
		if ( is_admin() || ! is_singular() ) {
			return false;
		}
		$data = get_post_meta( get_queried_object_id(), '_elementor_data', true );
		return is_string( $data ) && (bool) preg_match( '/"mbm_(?:anim|mouse)":"[a-z-]+"|"mbm_scroll_on":"yes"|"widgetType":"mbm_(?:pinned_reveal|image_sequence)"/', $data );
	}

	/**
	 * Ask caching/optimisation plugins (WP Rocket, LiteSpeed, Autoptimize, SG Optimizer, etc.)
	 * not to delay or defer our scripts, otherwise animated elements stay hidden until they load.
	 */
	public function exclude_from_optimizers( $tag, $handle ) {
		$ours = array( 'membrayn-motion-gsap', 'membrayn-motion-scrolltrigger', 'membrayn-motion' );
		if ( in_array( $handle, $ours, true ) && false === strpos( $tag, 'data-no-optimize' ) ) {
			$tag = str_replace( '<script ', '<script data-no-optimize="1" data-no-defer="1" data-cfasync="false" data-wpmeteor-nooptimize="true" nowprocket ', $tag );
		}
		return $tag;
	}

	private function enqueue_all() {
		wp_enqueue_script( 'membrayn-motion' );
		wp_enqueue_style( 'membrayn-motion-effects' );
	}

	public function enqueue_assets() {
		$this->enqueue_all();
	}

	public function maybe_enqueue( $element ) {
		if ( $element->get_settings( 'mbm_anim' ) || $element->get_settings( 'mbm_mouse' ) || 'yes' === $element->get_settings( 'mbm_scroll_on' ) ) {
			$this->enqueue_all();
		}
	}

	/**
	 * Tiny inline snippet: hides animated elements until JS is ready (no flash of
	 * un-animated content), with a failsafe so nothing stays hidden if JS fails.
	 */
	public function print_head_snippet() {
		if ( is_admin() || $this->is_editor() ) {
			return;
		}
		?>
<style id="membrayn-motion-base">html.mbm-js [class*="mbm-anim-"]:not(.mbm-anim-parallax):not(.mbm-ready){visibility:hidden}@media (prefers-reduced-motion:reduce){html.mbm-js [class*="mbm-anim-"]{visibility:visible!important}}</style>
<script>document.documentElement.classList.add('mbm-js');setTimeout(function(){document.documentElement.classList.remove('mbm-js')},2500);</script>
		<?php
	}

	private function is_editor() {
		if ( ! class_exists( '\Elementor\Plugin' ) || ! Plugin::$instance ) {
			return false;
		}
		$p = Plugin::$instance;
		return ( $p->editor && $p->editor->is_edit_mode() ) || ( $p->preview && $p->preview->is_preview_mode() );
	}
}
