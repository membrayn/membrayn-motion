<?php
defined( 'ABSPATH' ) || exit;

/**
 * Settings > Membrayn Motion
 */
class Membrayn_Motion_Settings {

	const OPTION = 'membrayn_motion_options';

	private static $instance = null;

	public static function instance() {
		if ( null === self::$instance ) {
			self::$instance = new self();
		}
		return self::$instance;
	}

	private function __construct() {
		add_action( 'admin_menu', array( $this, 'add_page' ) );
		add_action( 'admin_init', array( $this, 'register' ) );
	}

	public static function defaults() {
		return array(
			'mobile_bp'  => 767,
			'tablet_bp'  => 1024,
			'debug'      => 0,
			'lenis'          => 0,
			'lenis_duration' => 1.2,
			'lenis_touch'    => 0,
			'lenis_exclude'  => '',
		);
	}

	public static function get( $key = null ) {
		$opts = wp_parse_args( get_option( self::OPTION, array() ), self::defaults() );
		return null === $key ? $opts : ( $opts[ $key ] ?? null );
	}

	public function add_page() {
		add_options_page(
			__( 'Membrayn Motion', 'membrayn-motion' ),
			__( 'Membrayn Motion', 'membrayn-motion' ),
			'manage_options',
			'membrayn-motion',
			array( $this, 'render_page' )
		);
	}

	public function register() {
		register_setting( 'membrayn-motion', self::OPTION, array( 'sanitize_callback' => array( $this, 'sanitize' ) ) );
	}

	public function sanitize( $input ) {
		$d = self::defaults();
		return array(
			'mobile_bp' => max( 320, absint( $input['mobile_bp'] ?? $d['mobile_bp'] ) ),
			'tablet_bp' => max( 480, absint( $input['tablet_bp'] ?? $d['tablet_bp'] ) ),
			'debug'     => empty( $input['debug'] ) ? 0 : 1,
			'lenis'          => empty( $input['lenis'] ) ? 0 : 1,
			'lenis_duration' => min( 3, max( 0.2, (float) ( $input['lenis_duration'] ?? $d['lenis_duration'] ) ) ),
			'lenis_touch'    => empty( $input['lenis_touch'] ) ? 0 : 1,
			'lenis_exclude'  => substr( sanitize_textarea_field( $input['lenis_exclude'] ?? '' ), 0, 500 ),
		);
	}

	public function render_page() {
		if ( ! current_user_can( 'manage_options' ) ) {
			return;
		}
		$o = self::get();
		?>
		<div class="wrap">
			<h1><?php esc_html_e( 'Membrayn Motion', 'membrayn-motion' ); ?></h1>
			<form method="post" action="options.php">
				<?php settings_fields( 'membrayn-motion' ); ?>
				<table class="form-table" role="presentation">
					<tr>
						<th scope="row"><label for="mbm-mobile"><?php esc_html_e( 'Mobile breakpoint (px)', 'membrayn-motion' ); ?></label></th>
						<td><input id="mbm-mobile" type="number" name="<?php echo esc_attr( self::OPTION ); ?>[mobile_bp]" value="<?php echo esc_attr( $o['mobile_bp'] ); ?>" class="small-text">
						<p class="description"><?php esc_html_e( 'Screens this wide or narrower count as mobile. Match your Elementor mobile breakpoint.', 'membrayn-motion' ); ?></p></td>
					</tr>
					<tr>
						<th scope="row"><label for="mbm-tablet"><?php esc_html_e( 'Tablet breakpoint (px)', 'membrayn-motion' ); ?></label></th>
						<td><input id="mbm-tablet" type="number" name="<?php echo esc_attr( self::OPTION ); ?>[tablet_bp]" value="<?php echo esc_attr( $o['tablet_bp'] ); ?>" class="small-text"></td>
					</tr>
					<tr>
						<th scope="row"><?php esc_html_e( 'Debug markers', 'membrayn-motion' ); ?></th>
						<td><label><input type="checkbox" name="<?php echo esc_attr( self::OPTION ); ?>[debug]" value="1" <?php checked( $o['debug'], 1 ); ?>> <?php esc_html_e( 'Show ScrollTrigger start/end markers on the front end (turn off before launch)', 'membrayn-motion' ); ?></label></td>
					</tr>
					<tr>
						<th scope="row"><?php esc_html_e( 'Smooth scrolling (Lenis)', 'membrayn-motion' ); ?></th>
						<td>
							<label><input type="checkbox" name="<?php echo esc_attr( self::OPTION ); ?>[lenis]" value="1" <?php checked( $o['lenis'], 1 ); ?>> <?php esc_html_e( 'Make scrolling smooth and eased across the whole site', 'membrayn-motion' ); ?></label>
							<p class="description"><?php esc_html_e( 'Off by default. If your theme has its own smooth-scroll option, turn that off first, because two at once make scrolling jittery. It never runs in the Elementor editor, and it is skipped for visitors who prefer reduced motion.', 'membrayn-motion' ); ?></p>
						</td>
					</tr>
					<tr>
						<th scope="row"><label for="mbm-lenis-duration"><?php esc_html_e( 'Scroll duration (seconds)', 'membrayn-motion' ); ?></label></th>
						<td><input id="mbm-lenis-duration" type="number" step="0.1" min="0.2" max="3" name="<?php echo esc_attr( self::OPTION ); ?>[lenis_duration]" value="<?php echo esc_attr( $o['lenis_duration'] ); ?>" class="small-text">
						<p class="description"><?php esc_html_e( 'How long the glide lasts. Lower feels snappier, higher feels floatier. 1.2 is a good start.', 'membrayn-motion' ); ?></p></td>
					</tr>
					<tr>
						<th scope="row"><?php esc_html_e( 'Touch devices', 'membrayn-motion' ); ?></th>
						<td><label><input type="checkbox" name="<?php echo esc_attr( self::OPTION ); ?>[lenis_touch]" value="1" <?php checked( $o['lenis_touch'], 1 ); ?>> <?php esc_html_e( 'Also smooth scrolling on phones and tablets (not recommended: native touch scrolling usually feels better)', 'membrayn-motion' ); ?></label></td>
					</tr>
					<tr>
						<th scope="row"><label for="mbm-lenis-exclude"><?php esc_html_e( 'Areas that scroll normally', 'membrayn-motion' ); ?></label></th>
						<td><textarea id="mbm-lenis-exclude" name="<?php echo esc_attr( self::OPTION ); ?>[lenis_exclude]" rows="2" class="large-text code" placeholder=".my-popup, #side-menu"><?php echo esc_textarea( $o['lenis_exclude'] ); ?></textarea>
						<p class="description"><?php esc_html_e( 'CSS selectors, separated by commas, for boxes with their own scrollbar that should ignore smooth scrolling. Ordinary scrollable boxes are usually detected automatically.', 'membrayn-motion' ); ?></p></td>
					</tr>
				</table>
				<?php submit_button(); ?>
			</form>
			<?php Membrayn_Motion_Sequences::render_admin_section(); ?>
		</div>
		<?php
	}
}
