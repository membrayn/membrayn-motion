<?php
defined( 'ABSPATH' ) || exit;

use Elementor\Controls_Manager;
use Elementor\Group_Control_Typography;
use Elementor\Widget_Base;

/**
 * Image Sequence: scrubs through numbered frames as the visitor scrolls (the
 * product-rotation effect). Frames come from a ZIP uploaded on
 * Settings > Membrayn Motion.
 */
class Membrayn_Motion_Image_Sequence extends Widget_Base {

	public function get_name() {
		return 'mbm_image_sequence';
	}

	public function get_title() {
		return esc_html__( 'Image Sequence', 'membrayn-motion' );
	}

	public function get_icon() {
		return 'eicon-play';
	}

	public function get_categories() {
		return array( 'membrayn-motion' );
	}

	public function get_keywords() {
		return array( 'sequence', 'frames', 'scroll', 'scrub', 'product', 'rotate', '360', 'canvas', 'membrayn' );
	}

	public function get_style_depends() {
		return array( 'membrayn-motion-widgets' );
	}

	public function get_script_depends() {
		return array( 'membrayn-motion' );
	}

	protected function register_controls() {

		/* ---------------- Content: sequence ---------------- */
		$this->start_controls_section(
			'section_sequence',
			array(
				'label' => esc_html__( 'Sequence', 'membrayn-motion' ),
				'tab'   => Controls_Manager::TAB_CONTENT,
			)
		);

		$this->add_control(
			'sequence',
			array(
				'label'       => esc_html__( 'Image sequence', 'membrayn-motion' ),
				'type'        => Controls_Manager::SELECT,
				'default'     => '',
				'options'     => Membrayn_Motion_Sequences::choices(),
				'description' => sprintf(
					'<a href="%s" target="_blank" rel="noopener">%s</a>',
					esc_url( admin_url( 'options-general.php?page=membrayn-motion' ) ),
					esc_html__( 'Upload or manage sequences', 'membrayn-motion' )
				),
			)
		);

		$this->add_control(
			'overlay_title',
			array(
				'label'       => esc_html__( 'Overlay title (optional)', 'membrayn-motion' ),
				'type'        => Controls_Manager::TEXT,
				'label_block' => true,
				'separator'   => 'before',
			)
		);

		$this->add_control(
			'overlay_text',
			array(
				'label' => esc_html__( 'Overlay text (optional)', 'membrayn-motion' ),
				'type'  => Controls_Manager::TEXTAREA,
			)
		);

		$this->add_control(
			'overlay_fade',
			array(
				'label'        => esc_html__( 'Fade overlay out while scrolling', 'membrayn-motion' ),
				'type'         => Controls_Manager::SWITCHER,
				'return_value' => 'yes',
				'default'      => 'yes',
			)
		);

		$this->end_controls_section();

		/* ---------------- Content: behaviour ---------------- */
		$this->start_controls_section(
			'section_behavior',
			array(
				'label' => esc_html__( 'Scroll behaviour', 'membrayn-motion' ),
				'tab'   => Controls_Manager::TAB_CONTENT,
			)
		);

		$this->add_control(
			'scroll_length',
			array(
				'label'       => esc_html__( 'Scroll length (vh)', 'membrayn-motion' ),
				'type'        => Controls_Manager::NUMBER,
				'default'     => 300,
				'min'         => 100,
				'max'         => 1500,
				'description' => esc_html__( 'How much scrolling it takes to play the whole sequence. 300 means three screen heights.', 'membrayn-motion' ),
			)
		);

		$this->add_control(
			'smooth',
			array(
				'label'       => esc_html__( 'Smoothing (s)', 'membrayn-motion' ),
				'type'        => Controls_Manager::NUMBER,
				'default'     => 0.3,
				'min'         => 0,
				'max'         => 2,
				'step'        => 0.1,
				'description' => esc_html__( '0 follows the scrollbar exactly. Higher values feel softer but lag a little.', 'membrayn-motion' ),
			)
		);

		$this->add_control(
			'fit',
			array(
				'label'   => esc_html__( 'Image fit', 'membrayn-motion' ),
				'type'    => Controls_Manager::SELECT,
				'default' => 'cover',
				'options' => array(
					'cover'   => esc_html__( 'Fill the screen (crop to fit)', 'membrayn-motion' ),
					'contain' => esc_html__( 'Contain (show the whole frame)', 'membrayn-motion' ),
				),
				'selectors' => array(
					'{{WRAPPER}} .mbm-seq__poster' => 'object-fit: {{VALUE}};',
				),
			)
		);

		$this->add_control(
			'step_small',
			array(
				'label'       => esc_html__( 'Frames on tablet and mobile', 'membrayn-motion' ),
				'type'        => Controls_Manager::SELECT,
				'default'     => '2',
				'options'     => array(
					'1' => esc_html__( 'Use every frame', 'membrayn-motion' ),
					'2' => esc_html__( 'Every 2nd frame (half the data)', 'membrayn-motion' ),
					'3' => esc_html__( 'Every 3rd frame (a third of the data)', 'membrayn-motion' ),
				),
				'description' => esc_html__( 'Loads fewer frames on smaller screens so it starts faster on mobile data.', 'membrayn-motion' ),
			)
		);

		$this->add_control(
			'editor_preview',
			array(
				'label'        => esc_html__( 'Preview scrolling in the editor', 'membrayn-motion' ),
				'type'         => Controls_Manager::SWITCHER,
				'return_value' => 'yes',
				'default'      => '',
				'description'  => esc_html__( 'Off by default: the editor shows the first frame so it is easy to edit. Turn on to scroll through the real effect.', 'membrayn-motion' ),
			)
		);

		$this->end_controls_section();

		/* ---------------- Style ---------------- */
		$this->start_controls_section(
			'section_style',
			array(
				'label' => esc_html__( 'Stage', 'membrayn-motion' ),
				'tab'   => Controls_Manager::TAB_STYLE,
			)
		);

		$this->add_control(
			'stage_height',
			array(
				'label'      => esc_html__( 'Height', 'membrayn-motion' ),
				'type'       => Controls_Manager::SLIDER,
				'size_units' => array( 'vh' ),
				'range'      => array( 'vh' => array( 'min' => 40, 'max' => 100 ) ),
				'default'    => array( 'size' => 100, 'unit' => 'vh' ),
				'selectors'  => array(
					'{{WRAPPER}} .mbm-seq__stage' => 'height: {{SIZE}}{{UNIT}};',
				),
			)
		);

		$this->add_control(
			'stage_bg',
			array(
				'label'     => esc_html__( 'Background colour', 'membrayn-motion' ),
				'type'      => Controls_Manager::COLOR,
				'selectors' => array(
					'{{WRAPPER}} .mbm-seq__stage' => 'background-color: {{VALUE}};',
				),
			)
		);

		$this->add_control(
			'overlay_color',
			array(
				'label'     => esc_html__( 'Overlay text colour', 'membrayn-motion' ),
				'type'      => Controls_Manager::COLOR,
				'separator' => 'before',
				'selectors' => array(
					'{{WRAPPER}} .mbm-seq__overlay' => 'color: {{VALUE}};',
				),
			)
		);

		$this->add_group_control(
			Group_Control_Typography::get_type(),
			array(
				'name'     => 'overlay_title_typography',
				'label'    => esc_html__( 'Overlay title typography', 'membrayn-motion' ),
				'selector' => '{{WRAPPER}} .mbm-seq__title',
			)
		);

		$this->add_group_control(
			Group_Control_Typography::get_type(),
			array(
				'name'     => 'overlay_text_typography',
				'label'    => esc_html__( 'Overlay text typography', 'membrayn-motion' ),
				'selector' => '{{WRAPPER}} .mbm-seq__text',
			)
		);

		$this->end_controls_section();
	}

	protected function render() {
		$s    = $this->get_settings_for_display();
		$id   = ! empty( $s['sequence'] ) ? sanitize_key( $s['sequence'] ) : '';
		$meta = $id ? Membrayn_Motion_Sequences::get( $id ) : null;

		if ( ! $meta ) {
			if ( \Elementor\Plugin::$instance->editor->is_edit_mode() ) {
				echo '<div style="padding:24px;border:1px dashed #999;text-align:center;">' . esc_html__( 'Image Sequence: choose a sequence in the widget settings. Upload sequences on Settings > Membrayn Motion.', 'membrayn-motion' ) . '</div>';
			}
			return;
		}

		wp_enqueue_script( 'membrayn-motion' );
		wp_enqueue_style( 'membrayn-motion-widgets' );

		$base   = Membrayn_Motion_Sequences::base_url( $id );
		$ext    = preg_replace( '/[^a-z0-9]/', '', strtolower( $meta['ext'] ) );
		$poster = $base . 'f0001.' . $ext;
		$fit    = 'contain' === $s['fit'] ? 'contain' : 'cover';

		$this->add_render_attribute(
			'root',
			array(
				'class'               => 'mbm-seq',
				'data-frames'         => (int) $meta['count'],
				'data-base'           => esc_url( $base ),
				'data-ext'            => $ext,
				'data-scroll'         => (float) $s['scroll_length'],
				'data-smooth'         => (float) $s['smooth'],
				'data-fit'            => $fit,
				'data-step-small'     => (int) $s['step_small'],
				'data-overlay-fade'   => 'yes' === $s['overlay_fade'] ? 'yes' : 'no',
				'data-editor-preview' => 'yes' === $s['editor_preview'] ? 'yes' : 'no',
			)
		);

		$has_overlay = ! empty( $s['overlay_title'] ) || ! empty( $s['overlay_text'] );
		?>
		<div <?php $this->print_render_attribute_string( 'root' ); ?>>
			<div class="mbm-seq__stage">
				<img class="mbm-seq__poster" src="<?php echo esc_url( $poster ); ?>" alt="<?php echo esc_attr( $s['overlay_title'] ); ?>"<?php echo ! empty( $meta['width'] ) ? ' width="' . (int) $meta['width'] . '" height="' . (int) $meta['height'] . '"' : ''; ?> decoding="async" fetchpriority="high">
				<canvas class="mbm-seq__canvas" aria-hidden="true"></canvas>
				<?php if ( $has_overlay ) : ?>
					<div class="mbm-seq__overlay">
						<?php if ( ! empty( $s['overlay_title'] ) ) : ?>
							<h2 class="mbm-seq__title"><?php echo esc_html( $s['overlay_title'] ); ?></h2>
						<?php endif; ?>
						<?php if ( ! empty( $s['overlay_text'] ) ) : ?>
							<div class="mbm-seq__text"><?php echo wp_kses_post( wpautop( $s['overlay_text'] ) ); ?></div>
						<?php endif; ?>
					</div>
				<?php endif; ?>
				<div class="mbm-seq__loader" aria-hidden="true"><span></span></div>
			</div>
		</div>
		<?php
	}
}
