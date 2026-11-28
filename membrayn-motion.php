<?php
/**
 * Plugin Name:       Membrayn Motion
 * Description:       Scroll-driven animation toolkit for Elementor (free). Adds a Motion section to every widget and container, powered by GSAP + ScrollTrigger.
 * Version:           0.5.1
 * Requires at least: 6.0
 * Requires PHP:      7.4
 * Author:            Membrayn Limited
 * Update URI:        https://membrayn.com/membrayn-motion
 * Text Domain:       membrayn-motion
 * License:           GPL-2.0-or-later
 */

defined( 'ABSPATH' ) || exit;

define( 'MEMBRAYN_MOTION_VERSION', '0.5.1' );
define( 'MEMBRAYN_MOTION_FILE', __FILE__ );
define( 'MEMBRAYN_MOTION_PATH', plugin_dir_path( __FILE__ ) );
define( 'MEMBRAYN_MOTION_URL', plugin_dir_url( __FILE__ ) );

require_once MEMBRAYN_MOTION_PATH . 'includes/class-settings.php';
require_once MEMBRAYN_MOTION_PATH . 'includes/class-sequences.php';
require_once MEMBRAYN_MOTION_PATH . 'includes/class-lenis.php';
require_once MEMBRAYN_MOTION_PATH . 'includes/class-motion-tab.php';
require_once MEMBRAYN_MOTION_PATH . 'includes/class-widgets.php';

add_action( 'plugins_loaded', 'membrayn_motion_boot' );

function membrayn_motion_boot() {
	Membrayn_Motion_Settings::instance();
	Membrayn_Motion_Sequences::instance();
	Membrayn_Motion_Lenis::instance();

	if ( ! did_action( 'elementor/loaded' ) ) {
		add_action( 'admin_notices', 'membrayn_motion_missing_elementor_notice' );
		return;
	}

	Membrayn_Motion_Controls::instance();
	Membrayn_Motion_Widgets::instance();
}

function membrayn_motion_missing_elementor_notice() {
	if ( ! current_user_can( 'activate_plugins' ) ) {
		return;
	}
	echo '<div class="notice notice-warning"><p>' . esc_html__( 'Membrayn Motion needs the Elementor plugin to be installed and active.', 'membrayn-motion' ) . '</p></div>';
}
