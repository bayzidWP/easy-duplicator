<?php
/**
 * Core duplicator functionality.
 *
 * @package EasyDuplicator
 * @since 1.0.0
 */

// Exit if accessed directly.
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Core duplicator class.
 */
class Easy_Duplicator_Core {

	/**
	 * Single instance.
	 *
	 * @var Easy_Duplicator_Core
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
	 * @return Easy_Duplicator_Core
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
		add_action( 'admin_action_easy_duplicate_post', array( $this, 'duplicate_post_action' ) );
	}

	/**
	 * Handle duplicate post action.
	 */
	public function duplicate_post_action() {
		// Verify nonce.
		if ( ! isset( $_GET['nonce'] ) || ! wp_verify_nonce( sanitize_text_field( wp_unslash( $_GET['nonce'] ) ), 'easy_duplicate_post' ) ) {
			wp_die( esc_html__( 'Security check failed.', 'easy-duplicator' ) );
		}

		// Get post ID.
		$post_id = isset( $_GET['post'] ) ? absint( $_GET['post'] ) : 0;

		if ( ! $post_id ) {
			wp_die( esc_html__( 'No post to duplicate.', 'easy-duplicator' ) );
		}

		// Get original post.
		$original_post = get_post( $post_id );

		if ( ! $original_post ) {
			wp_die( esc_html__( 'Post not found.', 'easy-duplicator' ) );
		}

		// Check permissions.
		if ( ! $this->can_duplicate_post( $original_post ) ) {
			wp_die( esc_html__( 'You do not have permission to duplicate this content.', 'easy-duplicator' ) );
		}

		// Duplicate the post.
		$new_post_id = $this->duplicate_post( $original_post );

		if ( is_wp_error( $new_post_id ) ) {
			wp_die( esc_html( $new_post_id->get_error_message() ) );
		}

		// Redirect to edit screen.
		$redirect_url = admin_url( 'post.php?action=edit&post=' . $new_post_id );
		wp_safe_redirect( $redirect_url );
		exit;
	}

	/**
	 * Check if user can duplicate post.
	 *
	 * @param WP_Post $post Post object.
	 * @return bool
	 */
	private function can_duplicate_post( $post ) {
		$post_type_object = get_post_type_object( $post->post_type );

		if ( ! $post_type_object ) {
			return false;
		}

		// Check if post type is enabled.
		if ( 'post' === $post->post_type && empty( $this->settings['enable_posts'] ) ) {
			return false;
		}

		if ( 'page' === $post->post_type && empty( $this->settings['enable_pages'] ) ) {
			return false;
		}

		if ( ! in_array( $post->post_type, array( 'post', 'page' ), true ) && empty( $this->settings['enable_custom_types'] ) ) {
			return false;
		}

		// Check capability.
		return current_user_can( $post_type_object->cap->edit_posts );
	}

	/**
	 * Duplicate a post.
	 *
	 * @param WP_Post $original_post Original post object.
	 * @return int|WP_Error New post ID or error.
	 */
	public function duplicate_post( $original_post ) {
		// Prepare new post data.
		$new_post_data = array(
			'post_title'     => $this->get_duplicated_title( $original_post->post_title ),
			'post_content'   => $original_post->post_content,
			'post_excerpt'   => $original_post->post_excerpt,
			'post_type'      => $original_post->post_type,
			'post_status'    => $this->get_copy_status(),
			'post_author'    => $this->get_copy_author( $original_post ),
			'post_parent'    => $original_post->post_parent,
			'menu_order'     => $original_post->menu_order,
			'comment_status' => $original_post->comment_status,
			'ping_status'    => $original_post->ping_status,
		);

		/**
		 * Filter post data before duplication.
		 *
		 * @param array   $new_post_data New post data.
		 * @param WP_Post $original_post Original post object.
		 */
		$new_post_data = apply_filters( 'easy_duplicator_post_data', $new_post_data, $original_post );

		// Insert new post.
		$new_post_id = wp_insert_post( $new_post_data, true );

		if ( is_wp_error( $new_post_id ) ) {
			return $new_post_id;
		}

		// Copy post meta.
		$this->copy_post_meta( $original_post->ID, $new_post_id );

		// Copy taxonomies.
		$this->copy_taxonomies( $original_post->ID, $new_post_id, $original_post->post_type );

		/**
		 * Action after post duplication.
		 *
		 * @param int     $new_post_id   New post ID.
		 * @param WP_Post $original_post Original post object.
		 */
		do_action( 'easy_duplicator_post_duplicated', $new_post_id, $original_post );

		return $new_post_id;
	}

	/**
	 * Get duplicated title.
	 *
	 * @param string $original_title Original title.
	 * @return string
	 */
	private function get_duplicated_title( $original_title ) {
		$prefix = isset( $this->settings['title_prefix'] ) ? $this->settings['title_prefix'] : '';
		$suffix = isset( $this->settings['title_suffix'] ) ? $this->settings['title_suffix'] : __( '(Copy)', 'easy-duplicator' );

		return $prefix . $original_title . ' ' . $suffix;
	}

	/**
	 * Get copy status.
	 *
	 * @return string
	 */
	private function get_copy_status() {
		$status = isset( $this->settings['copy_status'] ) ? $this->settings['copy_status'] : 'draft';
		return in_array( $status, array( 'draft', 'publish', 'pending', 'private' ), true ) ? $status : 'draft';
	}

	/**
	 * Get copy author.
	 *
	 * @param WP_Post $original_post Original post.
	 * @return int
	 */
	private function get_copy_author( $original_post ) {
		$setting = isset( $this->settings['copy_author'] ) ? $this->settings['copy_author'] : 'current';

		if ( 'original' === $setting ) {
			return $original_post->post_author;
		}

		return get_current_user_id();
	}

	/**
	 * Copy post meta.
	 *
	 * @param int $original_id Original post ID.
	 * @param int $new_id      New post ID.
	 */
	private function copy_post_meta( $original_id, $new_id ) {
		$post_meta = get_post_meta( $original_id );

		if ( empty( $post_meta ) ) {
			return;
		}

		/**
		 * Filter meta keys to exclude from duplication.
		 *
		 * @param array $excluded_keys Excluded meta keys.
		 */
		$excluded_keys = apply_filters(
			'easy_duplicator_excluded_meta_keys',
			array(
				'_edit_lock',
				'_edit_last',
			)
		);

		foreach ( $post_meta as $meta_key => $meta_values ) {
			if ( in_array( $meta_key, $excluded_keys, true ) ) {
				continue;
			}

			foreach ( $meta_values as $meta_value ) {
				$meta_value = maybe_unserialize( $meta_value );
				add_post_meta( $new_id, $meta_key, wp_slash( $meta_value ) );
			}
		}
	}

	/**
	 * Copy taxonomies.
	 *
	 * @param int    $original_id Original post ID.
	 * @param int    $new_id      New post ID.
	 * @param string $post_type   Post type.
	 */
	private function copy_taxonomies( $original_id, $new_id, $post_type ) {
		$taxonomies = get_object_taxonomies( $post_type, 'names' );

		foreach ( $taxonomies as $taxonomy ) {
			$terms = wp_get_object_terms( $original_id, $taxonomy, array( 'fields' => 'ids' ) );

			if ( ! is_wp_error( $terms ) && ! empty( $terms ) ) {
				wp_set_object_terms( $new_id, $terms, $taxonomy );
			}
		}
	}
}
