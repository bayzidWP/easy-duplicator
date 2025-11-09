<?php
/**
 * Admin functionality.
 *
 * @package EasyDuplicator
 * @since 1.0.0
 */

// Exit if accessed directly.
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Admin class.
 */
class Easy_Duplicator_Admin {

	/**
	 * Single instance.
	 *
	 * @var Easy_Duplicator_Admin
	 */
	private static $instance = null;

	/**
	 * Settings.
	 *
	 * @var array
	 */
	private $settings;

	/**
	 * Get instance.
	 *
	 * @return Easy_Duplicator_Admin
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
		$this->settings = get_option( 'easy_duplicator_settings', array() );
		$this->init_hooks();
	}

	/**
	 * Initialize hooks.
	 */
	private function init_hooks() {
		add_filter( 'post_row_actions', array( $this, 'add_duplicate_link' ), 10, 2 );
		add_filter( 'page_row_actions', array( $this, 'add_duplicate_link' ), 10, 2 );
		add_action( 'admin_enqueue_scripts', array( $this, 'enqueue_admin_assets' ) );
		add_filter( 'plugin_action_links_' . EASY_DUPLICATOR_PLUGIN_BASENAME, array( $this, 'add_plugin_action_links' ) );
	}

	/**
	 * Add duplicate link to post row actions.
	 *
	 * @param array   $actions Row actions.
	 * @param WP_Post $post    Post object.
	 * @return array
	 */
	public function add_duplicate_link( $actions, $post ) {
		if ( ! $this->should_show_duplicate_link( $post ) ) {
			return $actions;
		}

		$post_type_object = get_post_type_object( $post->post_type );

		if ( ! $post_type_object || ! current_user_can( $post_type_object->cap->edit_posts ) ) {
			return $actions;
		}

		$url = wp_nonce_url(
			add_query_arg(
				array(
					'action' => 'easy_duplicate_post',
					'post'   => $post->ID,
				),
				admin_url( 'admin.php' )
			),
			'easy_duplicate_post',
			'nonce'
		);

		$actions['easy_duplicate'] = sprintf(
			'<a href="%s" aria-label="%s">%s</a>',
			esc_url( $url ),
			esc_attr(
				sprintf(
					/* translators: %s: Post title. */
					__( 'Duplicate "%s"', 'easy-duplicator' ),
					$post->post_title
				)
			),
			esc_html__( 'Duplicate', 'easy-duplicator' )
		);

		return $actions;
	}

	/**
	 * Check if duplicate link should be shown.
	 *
	 * @param WP_Post $post Post object.
	 * @return bool
	 */
	private function should_show_duplicate_link( $post ) {
		// Check if post type is enabled.
		if ( 'post' === $post->post_type ) {
			return ! empty( $this->settings['enable_posts'] );
		}

		if ( 'page' === $post->post_type ) {
			return ! empty( $this->settings['enable_pages'] );
		}

		// Custom post types.
		return ! empty( $this->settings['enable_custom_types'] );
	}

	/**
	 * Enqueue admin assets.
	 *
	 * @param string $hook Current admin page hook.
	 */
	public function enqueue_admin_assets( $hook ) {
		if ( ! in_array( $hook, array( 'edit.php', 'post.php', 'settings_page_easy-duplicator' ), true ) ) {
			return;
		}

		wp_enqueue_style(
			'easy-duplicator-admin',
			EASY_DUPLICATOR_PLUGIN_URL . 'assets/css/admin.css',
			array(),
			EASY_DUPLICATOR_VERSION
		);

		wp_enqueue_script(
			'easy-duplicator-admin',
			EASY_DUPLICATOR_PLUGIN_URL . 'assets/js/admin.js',
			array( 'jquery' ),
			EASY_DUPLICATOR_VERSION,
			true
		);

		wp_localize_script(
			'easy-duplicator-admin',
			'easyDuplicatorAdmin',
			array(
				'nonce'   => wp_create_nonce( 'easy_duplicator_admin' ),
				'ajaxUrl' => admin_url( 'admin-ajax.php' ),
				'strings' => array(
					'confirm' => __( 'Are you sure you want to duplicate this item?', 'easy-duplicator' ),
					'success' => __( 'Item duplicated successfully!', 'easy-duplicator' ),
					'error'   => __( 'An error occurred. Please try again.', 'easy-duplicator' ),
				),
			)
		);
	}

	/**
	 * Add plugin action links.
	 *
	 * @param array $links Existing links.
	 * @return array
	 */
	public function add_plugin_action_links( $links ) {
		$settings_link = sprintf(
			'<a href="%s">%s</a>',
			admin_url( 'options-general.php?page=easy-duplicator' ),
			esc_html__( 'Settings', 'easy-duplicator' )
		);

		array_unshift( $links, $settings_link );

		return $links;
	}
}
