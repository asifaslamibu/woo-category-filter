<?php
/**
 * Plugin Name: WooCommerce Category Filter Designer
 * Plugin URI:  https://example.com/woo-category-filter
 * Description: A powerful WooCommerce product category filter with full visual designer — manage colors, text styles, spacing, borders, hover effects, and display modes from the admin panel. Includes widget, shortcode, and AJAX filtering.
 * Version:     1.0.3
 * Author:      Your Name
 * Author URI:  https://example.com
 * License:     GPL-2.0+
 * License URI: http://www.gnu.org/licenses/gpl-2.0.txt
 * Text Domain: woo-category-filter
 * Domain Path: /languages
 *
 * Requires at least: 5.6
 * Requires PHP:      7.2
 * WC requires at least: 4.0
 * WC tested up to:      8.5
 *
 * @package WooCategoryFilter
 */

defined( 'ABSPATH' ) || exit;

/* ----------------------------------------------------------------------------
 * Constants
 * ------------------------------------------------------------------------- */
// Guarded so a same-prefixed plugin can't trigger "constant already defined".
defined( 'WCF_VERSION' )    || define( 'WCF_VERSION',    '1.0.3' );
defined( 'WCF_FILE' )       || define( 'WCF_FILE',       __FILE__ );
defined( 'WCF_DIR' )        || define( 'WCF_DIR',        plugin_dir_path( __FILE__ ) );
defined( 'WCF_URL' )        || define( 'WCF_URL',        plugin_dir_url( __FILE__ ) );
defined( 'WCF_BASENAME' )   || define( 'WCF_BASENAME',   plugin_basename( __FILE__ ) );
defined( 'WCF_OPTION_KEY' ) || define( 'WCF_OPTION_KEY', 'wcf_settings' );

/* ----------------------------------------------------------------------------
 * Main plugin class
 * ------------------------------------------------------------------------- */
if ( ! class_exists( 'Woo_Category_Filter' ) ) :
final class Woo_Category_Filter {
	/** @var Woo_Category_Filter */
	private static $instance = null;

	/**
	 * Singleton accessor.
	 */
	public static function instance() {
		if ( null === self::$instance ) {
			self::$instance = new self();
			self::$instance->setup();
		}
		return self::$instance;
	}

	/**
	 * Hook bootstrapping.
	 */
	private function setup() {
		// Check WooCommerce dependency.
		add_action( 'admin_init', array( $this, 'check_woocommerce' ) );

		// Load text domain.
		add_action( 'plugins_loaded', array( $this, 'load_textdomain' ) );

		// Load core files after plugins are loaded so WC classes exist.
		add_action( 'plugins_loaded', array( $this, 'includes' ), 20 );

		// Activation / deactivation.
		register_activation_hook( WCF_FILE, array( $this, 'activate' ) );

		// Plugin row "Settings" link.
		add_filter( 'plugin_action_links_' . WCF_BASENAME, array( $this, 'action_links' ) );
	}

	/**
	 * Load required files and instantiate sub-modules.
	 */
	public function includes() {
		if ( ! class_exists( 'WooCommerce' ) ) {
			return;
		}

		require_once WCF_DIR . 'includes/class-wcf-settings.php';
		require_once WCF_DIR . 'includes/class-wcf-admin.php';
		require_once WCF_DIR . 'includes/class-wcf-frontend.php';
		require_once WCF_DIR . 'includes/class-wcf-ajax.php';
		require_once WCF_DIR . 'includes/class-wcf-widget.php';
		require_once WCF_DIR . 'includes/class-wcf-shortcode.php';

		WCF_Settings::instance();
		WCF_Admin::instance();
		WCF_Frontend::instance();
		WCF_Ajax::instance();
		WCF_Shortcode::instance();

		add_action( 'widgets_init', function () {
			register_widget( 'WCF_Widget' );
		} );
	}

	/**
	 * Plugin activation: seed default settings.
	 */
	public function activate() {
		if ( false === get_option( WCF_OPTION_KEY ) ) {
			require_once WCF_DIR . 'includes/class-wcf-settings.php';
			update_option( WCF_OPTION_KEY, WCF_Settings::defaults() );
		}
	}

	/**
	 * Show admin notice if WooCommerce is missing.
	 */
	public function check_woocommerce() {
		if ( ! class_exists( 'WooCommerce' ) ) {
			add_action( 'admin_notices', function () {
				echo '<div class="notice notice-error"><p>';
				echo esc_html__( 'WooCommerce Category Filter Designer requires WooCommerce to be installed and active.', 'woo-category-filter' );
				echo '</p></div>';
			} );
		}
	}

	/**
	 * Load translations.
	 */
	public function load_textdomain() {
		load_plugin_textdomain(
			'woo-category-filter',
			false,
			dirname( WCF_BASENAME ) . '/languages'
		);
	}

	/**
	 * Add a Settings link on the plugins page.
	 */
	public function action_links( $links ) {
		$settings = '<a href="' . esc_url( admin_url( 'admin.php?page=wcf-settings' ) ) . '">'
				  . esc_html__( 'Settings', 'woo-category-filter' ) . '</a>';
		array_unshift( $links, $settings );
		return $links;
	}
}
endif; // class_exists( 'Woo_Category_Filter' )

/**
 * Boot.
 */
if ( ! function_exists( 'wcf' ) ) {
	function wcf() {
		return Woo_Category_Filter::instance();
	}
}
wcf();
