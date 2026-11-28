<?php
defined( 'ABSPATH' ) || exit;

use Elementor\Controls_Manager;
use Elementor\Group_Control_Typography;
use Elementor\Repeater;
use Elementor\Utils;
use Elementor\Widget_Base;

/**
 * Pinned Reveal: the section pins to the screen while the visitor scrolls, and
 * each step (image + title + text) fades in as the previous one fades out.
 */
class Membrayn_Motion_Pinned_Reveal extends Widget_Base {

	public function get_name() {
		return 'mbm_pinned_reveal';
	}

	public function get_title() {
		return esc_html__( 'Pinned Reveal', 'membrayn-motion' );
	}

	public function get_icon() {
		return 'eicon-slides';
	}

	public function get_categories() {
		return array( 'membrayn-motion' );
	}

	public function get_keywords() {
		return array( 'pin', 'pinned', 'sticky', 'scroll', 'reveal', 'product', 'steps', 'membrayn' );
	}

	public function get_style_depends() {
		return array( 'membrayn-motion-widgets' );
	}

	public function get_script_depends() {
		return array( 'membrayn-motion' );
	}

	protected function register_controls() {

		/* ---------------- Content: steps ---------------- */
		$this->start_controls_section(
			'section_steps',
			array(
				'label' => esc_html__( 'Steps', 'membrayn-motion' ),
				'tab'   => Controls_Manager::TAB_CONTENT,
			)
		);

		$repeater = new Repeater();

		$repeater->add_control(
			'image',
			array(
				'label'   => esc_html__( 'Image', 'membrayn-motion' ),
				'type'    => Controls_Manager::MEDIA,
				'default' => array( 'url' => Utils::get_placeholder_image_src() ),
			)
		);

		$repeater->add_control(
			'title',
			array(
				'label'       => esc_html__( 'Title', 'membrayn-motion' ),
				'type'        => Controls_Manager::TEXT,
				'default'     => esc_html__( 'Step title', 'membrayn-motion' ),
				'label_block' => true,
			)
		);

		$repeater->add_control(
			'description',
			array(
				'label'   => esc_html__( 'Description', 'membrayn-motion' ),
				'type'    => Controls_Manager::TEXTAREA,
				'default' => esc_html__( 'Describe this step in a sentence or two.', 'membrayn-motion' ),
			)
		);

		$this->add_control(
			'steps',
			array(
				'label'       => esc_html__( 'Steps', 'membrayn-motion' ),
				'type'        => Controls_Manager::REPEATER,
				'fields'      => $repeater->get_controls(),
				'default'     => array(
					array( 'title' => esc_html__( 'First step', 'membrayn-motion' ) ),
					array( 'title' => esc_html__( 'Second step', 'membrayn-motion' ) ),
					array( 'title' => esc_html__( 'Third step', 'membrayn-motion' ) ),
				),
				'title_field' => '{{{ title }}}',
			)
		);

		$this->add_control(
			'title_tag',
			array(
				'label'   => esc_html__( 'Title HTML tag', 'membrayn-motion' ),
				'type'    => Controls_Manager::SELECT,
				'default' => 'h2',
				'options' => array(
					'h1'  => 'H1',
					'h2'  => 'H2',
					'h3'  => 'H3',
					'h4'  => 'H4',
					'div' => 'div',
					'p'   => 'p',
				),
			)
		);

		$this->add_control(
			'image_size',
			array(
				'label'   => esc_html__( 'Image size', 'membrayn-motion' ),
				'type'    => Controls_Manager::SELECT,
				'default' => 'large',
				'options' => array(
					'medium_large' => esc_html__( 'Medium large', 'membrayn-motion' ),
					'large'        => esc_html__( 'Large', 'membrayn-motion' ),
					'full'         => esc_html__( 'Full', 'membrayn-motion' ),
				),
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
			'scroll_per_step',
			array(
				'label'       => esc_html__( 'Scroll length per step (vh)', 'membrayn-motion' ),
				'type'        => Controls_Manager::NUMBER,
				'default'     => 100,
				'min'         => 30,
				'max'         => 400,
				'description' => esc_html__( 'How much scrolling each step takes. 100 means one screen height per step.', 'membrayn-motion' ),
			)
		);

		$this->add_control(
			'transition',
			array(
				'label'   => esc_html__( 'Transition', 'membrayn-motion' ),
				'type'    => Controls_Manager::SELECT,
				'default' => 'slide',
				'options' => array(
					'fade'  => esc_html__( 'Fade', 'membrayn-motion' ),
					'slide' => esc_html__( 'Fade and slide', 'membrayn-motion' ),
					'zoom'  => esc_html__( 'Fade and zoom', 'membrayn-motion' ),
				),
			)
		);

		$this->add_control(
			'smooth',
			array(
				'label'       => esc_html__( 'Smoothing (s)', 'membrayn-motion' ),
				'type'        => Controls_Manager::NUMBER,
				'default'     => 0.5,
				'min'         => 0,
				'max'         => 3,
				'step'        => 0.1,
				'description' => esc_html__( 'How long the animation takes to catch up with your scrolling. 0 follows the scrollbar exactly.', 'membrayn-motion' ),
			)
		);

		$this->add_control(
			'pin_on',
			array(
				'label'       => esc_html__( 'Pin on', 'membrayn-motion' ),
				'type'        => Controls_Manager::SELECT,
				'default'     => 'desktop',
				'options'     => array(
					'desktop' => esc_html__( 'Desktop only', 'membrayn-motion' ),
					'tablet'  => esc_html__( 'Desktop and tablet', 'membrayn-motion' ),
					'all'     => esc_html__( 'All devices', 'membrayn-motion' ),
				),
				'description' => esc_html__( 'On other devices the steps stack one under another, with no pinning.', 'membrayn-motion' ),
			)
		);

		$this->add_control(
			'show_dots',
			array(
				'label'        => esc_html__( 'Progress dots', 'membrayn-motion' ),
				'type'         => Controls_Manager::SWITCHER,
				'return_value' => 'yes',
				'default'      => 'yes',
			)
		);

		$this->add_control(
			'editor_preview',
			array(
				'label'        => esc_html__( 'Preview scrolling in the editor', 'membrayn-motion' ),
				'type'         => Controls_Manager::SWITCHER,
				'return_value' => 'yes',
				'default'      => '',
				'description'  => esc_html__( 'Off by default: the editor shows all steps stacked so they are easy to edit. Turn on to scroll through the real effect. It can feel clunky while editing.', 'membrayn-motion' ),
			)
		);

		$this->end_controls_section();

		/* ---------------- Style: layout ---------------- */
		$this->start_controls_section(
			'section_style_layout',
			array(
				'label' => esc_html__( 'Layout', 'membrayn-motion' ),
				'tab'   => Controls_Manager::TAB_STYLE,
			)
		);

		$this->add_control(
			'media_position',
			array(
				'label'        => esc_html__( 'Image position', 'membrayn-motion' ),
				'type'         => Controls_Manager::CHOOSE,
				'options'      => array(
					'left'  => array(
						'title' => esc_html__( 'Left', 'membrayn-motion' ),
						'icon'  => 'eicon-h-align-left',
					),
					'right' => array(
						'title' => esc_html__( 'Right', 'membrayn-motion' ),
						'icon'  => 'eicon-h-align-right',
					),
				),
				'default'      => 'left',
				'toggle'       => false,
				'prefix_class' => 'mbm-pr--media-',
			)
		);

		$this->add_responsive_control(
			'media_width',
			array(
				'label'      => esc_html__( 'Image width', 'membrayn-motion' ),
				'type'       => Controls_Manager::SLIDER,
				'size_units' => array( '%' ),
				'range'      => array( '%' => array( 'min' => 20, 'max' => 80 ) ),
				'default'    => array( 'size' => 50, 'unit' => '%' ),
				'selectors'  => array(
					'{{WRAPPER}} .mbm-pr__item' => '--mbm-pr-media: {{SIZE}}{{UNIT}};',
				),
			)
		);

		$this->add_responsive_control(
			'media_height',
			array(
				'label'      => esc_html__( 'Image height', 'membrayn-motion' ),
				'type'       => Controls_Manager::SLIDER,
				'size_units' => array( 'vh', 'px' ),
				'range'      => array(
					'vh' => array( 'min' => 20, 'max' => 100 ),
					'px' => array( 'min' => 100, 'max' => 1200 ),
				),
				'default'    => array( 'size' => 70, 'unit' => 'vh' ),
				'selectors'  => array(
					'{{WRAPPER}} .mbm-pr__media img' => 'height: {{SIZE}}{{UNIT}};',
				),
			)
		);

		$this->add_control(
			'image_fit',
			array(
				'label'     => esc_html__( 'Image fit', 'membrayn-motion' ),
				'type'      => Controls_Manager::SELECT,
				'default'   => 'cover',
				'options'   => array(
					'cover'   => esc_html__( 'Fill (crop to fit)', 'membrayn-motion' ),
					'contain' => esc_html__( 'Contain (show whole image)', 'membrayn-motion' ),
				),
				'selectors' => array(
					'{{WRAPPER}} .mbm-pr__media img' => 'object-fit: {{VALUE}};',
				),
			)
		);

		$this->add_control(
			'image_radius',
			array(
				'label'      => esc_html__( 'Image corner radius', 'membrayn-motion' ),
				'type'       => Controls_Manager::DIMENSIONS,
				'size_units' => array( 'px', '%' ),
				'selectors'  => array(
					'{{WRAPPER}} .mbm-pr__media img' => 'border-radius: {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}};',
				),
			)
		);

		$this->add_responsive_control(
			'gap',
			array(
				'label'      => esc_html__( 'Gap between image and text', 'membrayn-motion' ),
				'type'       => Controls_Manager::SLIDER,
				'size_units' => array( 'px' ),
				'range'      => array( 'px' => array( 'min' => 0, 'max' => 200 ) ),
				'default'    => array( 'size' => 48, 'unit' => 'px' ),
				'selectors'  => array(
					'{{WRAPPER}} .mbm-pr__item' => '--mbm-pr-gap: {{SIZE}}{{UNIT}};',
				),
			)
		);

		$this->add_control(
			'stage_height',
			array(
				'label'      => esc_html__( 'Pinned section height', 'membrayn-motion' ),
				'type'       => Controls_Manager::SLIDER,
				'size_units' => array( 'vh' ),
				'range'      => array( 'vh' => array( 'min' => 50, 'max' => 100 ) ),
				'default'    => array( 'size' => 100, 'unit' => 'vh' ),
				'selectors'  => array(
					'{{WRAPPER}} .mbm-pr__stage' => 'min-height: {{SIZE}}{{UNIT}};',
				),
			)
		);

		$this->add_responsive_control(
			'stage_padding',
			array(
				'label'      => esc_html__( 'Section padding', 'membrayn-motion' ),
				'type'       => Controls_Manager::DIMENSIONS,
				'size_units' => array( 'px', 'vh', '%' ),
				'selectors'  => array(
					'{{WRAPPER}} .mbm-pr__stage' => 'padding: {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}};',
				),
			)
		);

		$this->add_responsive_control(
			'text_align',
			array(
				'label'     => esc_html__( 'Text alignment', 'membrayn-motion' ),
				'type'      => Controls_Manager::CHOOSE,
				'options'   => array(
					'left'   => array(
						'title' => esc_html__( 'Left', 'membrayn-motion' ),
						'icon'  => 'eicon-text-align-left',
					),
					'center' => array(
						'title' => esc_html__( 'Center', 'membrayn-motion' ),
						'icon'  => 'eicon-text-align-center',
					),
					'right'  => array(
						'title' => esc_html__( 'Right', 'membrayn-motion' ),
						'icon'  => 'eicon-text-align-right',
					),
				),
				'selectors' => array(
					'{{WRAPPER}} .mbm-pr__content' => 'text-align: {{VALUE}};',
				),
			)
		);

		$this->add_control(
			'stage_bg',
			array(
				'label'     => esc_html__( 'Background colour', 'membrayn-motion' ),
				'type'      => Controls_Manager::COLOR,
				'selectors' => array(
					'{{WRAPPER}} .mbm-pr__stage' => 'background-color: {{VALUE}};',
				),
			)
		);

		$this->end_controls_section();

		/* ---------------- Style: text ---------------- */
		$this->start_controls_section(
			'section_style_text',
			array(
				'label' => esc_html__( 'Text', 'membrayn-motion' ),
				'tab'   => Controls_Manager::TAB_STYLE,
			)
		);

		$this->add_control(
			'title_color',
			array(
				'label'     => esc_html__( 'Title colour', 'membrayn-motion' ),
				'type'      => Controls_Manager::COLOR,
				'selectors' => array(
					'{{WRAPPER}} .mbm-pr__title' => 'color: {{VALUE}};',
				),
			)
		);

		$this->add_group_control(
			Group_Control_Typography::get_type(),
			array(
				'name'     => 'title_typography',
				'selector' => '{{WRAPPER}} .mbm-pr__title',
			)
		);

		$this->add_control(
			'desc_color',
			array(
				'label'     => esc_html__( 'Description colour', 'membrayn-motion' ),
				'type'      => Controls_Manager::COLOR,
				'separator' => 'before',
				'selectors' => array(
					'{{WRAPPER}} .mbm-pr__desc' => 'color: {{VALUE}};',
				),
			)
		);

		$this->add_group_control(
			Group_Control_Typography::get_type(),
			array(
				'name'     => 'desc_typography',
				'selector' => '{{WRAPPER}} .mbm-pr__desc',
			)
		);

		$this->add_control(
			'dots_color',
			array(
				'label'     => esc_html__( 'Progress dots colour', 'membrayn-motion' ),
				'type'      => Controls_Manager::COLOR,
				'separator' => 'before',
				'selectors' => array(
					'{{WRAPPER}} .mbm-pr__dot' => 'background-color: {{VALUE}};',
				),
			)
		);

		$this->end_controls_section();
	}

	protected function render() {
		$s     = $this->get_settings_for_display();
		$steps = ! empty( $s['steps'] ) && is_array( $s['steps'] ) ? $s['steps'] : array();
		if ( ! $steps ) {
			return;
		}

		wp_enqueue_script( 'membrayn-motion' );
		wp_enqueue_style( 'membrayn-motion-widgets' );

		$tag  = Utils::validate_html_tag( $s['title_tag'] );
		$size = in_array( $s['image_size'], array( 'medium_large', 'large', 'full' ), true ) ? $s['image_size'] : 'large';

		$classes = 'mbm-pr' . ( 'yes' === $s['show_dots'] ? ' mbm-pr--dots' : '' );
		$this->add_render_attribute(
			'root',
			array(
				'class'               => $classes,
				'data-per-step'       => (float) $s['scroll_per_step'],
				'data-transition'     => sanitize_key( $s['transition'] ),
				'data-smooth'         => (float) $s['smooth'],
				'data-pin'            => sanitize_key( $s['pin_on'] ),
				'data-editor-preview' => 'yes' === $s['editor_preview'] ? 'yes' : 'no',
			)
		);
		?>
		<div <?php $this->print_render_attribute_string( 'root' ); ?>>
			<div class="mbm-pr__stage">
				<?php foreach ( $steps as $i => $step ) : ?>
					<div class="mbm-pr__item">
						<div class="mbm-pr__media">
							<?php
							$id  = ! empty( $step['image']['id'] ) ? (int) $step['image']['id'] : 0;
							$url = ! empty( $step['image']['url'] ) ? $step['image']['url'] : '';
							if ( $id ) {
								echo wp_get_attachment_image( $id, $size, false, array( 'loading' => 0 === $i ? 'eager' : 'lazy' ) ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
							} elseif ( $url ) {
								echo '<img src="' . esc_url( $url ) . '" alt="">';
							}
							?>
						</div>
						<div class="mbm-pr__content">
							<?php if ( ! empty( $step['title'] ) ) : ?>
								<<?php echo esc_html( $tag ); ?> class="mbm-pr__title"><?php echo esc_html( $step['title'] ); ?></<?php echo esc_html( $tag ); ?>>
							<?php endif; ?>
							<?php if ( ! empty( $step['description'] ) ) : ?>
								<div class="mbm-pr__desc"><?php echo wp_kses_post( wpautop( $step['description'] ) ); ?></div>
							<?php endif; ?>
						</div>
					</div>
				<?php endforeach; ?>
				<div class="mbm-pr__progress" aria-hidden="true">
					<?php foreach ( $steps as $i => $step ) : ?>
						<span class="mbm-pr__dot<?php echo 0 === $i ? ' is-active' : ''; ?>"></span>
					<?php endforeach; ?>
				</div>
			</div>
		</div>
		<?php
	}
}
