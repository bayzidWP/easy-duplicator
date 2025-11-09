<?php
/**
 * Plugin Name: Easy Duplicator
 * Plugin URI: https://wordpress.org/plugins/easy-duplicator
 * Description: Duplicate posts, pages, custom post types, and taxonomies with one click. Fast, lightweight, and fully extensible.
 * Version: 1.0.0
 * Requires at least: 5.8
 * Requires PHP: 7.4
 * Author: Bayzid Mia
 * Author URI: https://profiles.wordpress.org/bayziddev
 * License: GPL v2 or later
 * License URI: https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain: easy-duplicator
 *
 * @package EasyDuplicator
 */

// Exit if accessed directly.
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

// Define plugin constants.
define( 'EASY_DUPLICATOR_VERSION', '1.0.0' );
define( 'EASY_DUPLICATOR_PLUGIN_DIR', plugin_dir_path( __FILE__ ) );
define( 'EASY_DUPLICATOR_PLUGIN_URL', plugin_dir_url( __FILE__ ) );
define( 'EASY_DUPLICATOR_PLUGIN_BASENAME', plugin_basename( __FILE__ ) );

/**
 * Main plugin class.
 *
 * @since 1.0.0
 */
final class Easy_Duplicator {

	/**
	 * Single instance of the class.
	 *
	 * @var Easy_Duplicator
	 */
	private static $instance = null;

	/**
	 * Get single instance.
	 *
	 * @return Easy_Duplicator
	 */
	public static function get_instance() {
		if ( null === self::$instance ) {
			self::$instance = new self();
		}
		return self::$instance;
	}

	/**
	 * Constructor.
	 */
	private function __construct() {
		$this->load_dependencies();
		$this->init_hooks();
	}

	/**
	 * Load required dependencies.
	 */
	private function load_dependencies() {
		require_once EASY_DUPLICATOR_PLUGIN_DIR . 'includes/class-duplicator-core.php';
		require_once EASY_DUPLICATOR_PLUGIN_DIR . 'includes/class-duplicator-admin.php';
		require_once EASY_DUPLICATOR_PLUGIN_DIR . 'includes/class-duplicator-settings.php';
		require_once EASY_DUPLICATOR_PLUGIN_DIR . 'includes/class-duplicator-taxonomy.php';
	}

	/**
	 * Initialize hooks.
	 */
	private function init_hooks() {
		add_action( 'init', array( $this, 'init_components' ) );

		register_activation_hook( __FILE__, array( $this, 'activate' ) );
		register_deactivation_hook( __FILE__, array( $this, 'deactivate' ) );
	}

	/**
	 * Initialize plugin components.
	 */
	public function init_components() {
		if ( is_admin() ) {
			Easy_Duplicator_Admin::get_instance();
			Easy_Duplicator_Settings::get_instance();
		}

		Easy_Duplicator_Core::get_instance();
		Easy_Duplicator_Taxonomy::get_instance();
	}

	/**
	 * Plugin activation.
	 */
	public function activate() {
		$default_options = array(
			'enable_posts'        => true,
			'enable_pages'        => true,
			'enable_custom_types' => true,
			'enable_taxonomies'   => true,
			'copy_status'         => 'draft',
			'copy_author'         => 'current',
			'title_prefix'        => '',
			'title_suffix'        => __( '(Copy)', 'easy-duplicator' ),
		);

		add_option( 'easy_duplicator_settings', $default_options );

		flush_rewrite_rules();
	}

	/**
	 * Plugin deactivation.
	 */
	public function deactivate() {
		flush_rewrite_rules();
	}
}

/**
 * Initialize the plugin.
 *
 * @return Easy_Duplicator
 */
function easy_duplicator() {
	return Easy_Duplicator::get_instance();
}

// Start the plugin.
easy_duplicator();
