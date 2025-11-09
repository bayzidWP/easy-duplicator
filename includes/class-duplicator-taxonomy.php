<?php
/**
 * Taxonomy duplicator functionality.
 *
 * @package EasyDuplicator
 * @since 1.0.0
 */

// Exit if accessed directly.
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Taxonomy duplicator class.
 */
class Easy_Duplicator_Taxonomy {

	/**
	 * Single instance.
	 *
	 * @var Easy_Duplicator_Taxonomy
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
	 * @return Easy_Duplicator_Taxonomy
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
		if ( empty( $this->settings['enable_taxonomies'] ) ) {
			return;
		}

		add_action( 'admin_action_easy_duplicate_term', array( $this, 'duplicate_term_action' ) );
		add_filter( 'tag_row_actions', array( $this, 'add_duplicate_term_link' ), 10, 2 );
		add_filter( 'category_row_actions', array( $this, 'add_duplicate_term_link' ), 10, 2 );

		// Add for all taxonomies.
		$taxonomies = get_taxonomies( array( 'public' => true ), 'names' );
		foreach ( $taxonomies as $taxonomy ) {
			add_filter( "{$taxonomy}_row_actions", array( $this, 'add_duplicate_term_link' ), 10, 2 );
		}
	}

	/**
	 * Add duplicate link to term row actions.
	 *
	 * @param array  $actions Row actions.
	 * @param object $term    Term object.
	 * @return array
	 */
	public function add_duplicate_term_link( $actions, $term ) {
		$taxonomy = get_taxonomy( $term->taxonomy );

		if ( ! $taxonomy || ! current_user_can( $taxonomy->cap->edit_terms ) ) {
			return $actions;
		}

		$url = wp_nonce_url(
			add_query_arg(
				array(
					'action'   => 'easy_duplicate_term',
					'term_id'  => $term->term_id,
					'taxonomy' => $term->taxonomy,
				),
				admin_url( 'admin.php' )
			),
			'easy_duplicate_term',
			'nonce'
		);

		$actions['easy_duplicate'] = sprintf(
			'<a href="%s" aria-label="%s">%s</a>',
			esc_url( $url ),
			esc_attr(
				sprintf(
				/* translators: %s: Term name. */
					__( 'Duplicate "%s"', 'easy-duplicator' ),
					$term->name
				)
			),
			esc_html__( 'Duplicate', 'easy-duplicator' )
		);

		return $actions;
	}

	/**
	 * Handle duplicate term action.
	 */
	public function duplicate_term_action() {
		// Verify nonce.
		if ( ! isset( $_GET['nonce'] ) || ! wp_verify_nonce( sanitize_text_field( wp_unslash( $_GET['nonce'] ) ), 'easy_duplicate_term' ) ) {
			wp_die( esc_html__( 'Security check failed.', 'easy-duplicator' ) );
		}

		// Get parameters.
		$term_id  = isset( $_GET['term_id'] ) ? absint( $_GET['term_id'] ) : 0;
		$taxonomy = isset( $_GET['taxonomy'] ) ? sanitize_text_field( wp_unslash( $_GET['taxonomy'] ) ) : '';

		if ( ! $term_id || ! $taxonomy ) {
			wp_die( esc_html__( 'Invalid term or taxonomy.', 'easy-duplicator' ) );
		}

		// Get original term.
		$original_term = get_term( $term_id, $taxonomy );

		if ( is_wp_error( $original_term ) || ! $original_term ) {
			wp_die( esc_html__( 'Term not found.', 'easy-duplicator' ) );
		}

		// Check permissions.
		$taxonomy_object = get_taxonomy( $taxonomy );
		if ( ! $taxonomy_object || ! current_user_can( $taxonomy_object->cap->edit_terms ) ) {
			wp_die( esc_html__( 'You do not have permission to duplicate this term.', 'easy-duplicator' ) );
		}

		// Duplicate the term.
		$new_term_id = $this->duplicate_term( $original_term );

		if ( is_wp_error( $new_term_id ) ) {
			wp_die( esc_html( $new_term_id->get_error_message() ) );
		}

		// Redirect to taxonomy page.
		$redirect_url = add_query_arg(
			array(
				'taxonomy'  => $taxonomy,
				'post_type' => isset( $_GET['post_type'] ) ? sanitize_text_field( wp_unslash( $_GET['post_type'] ) ) : 'post',
				'message'   => 'duplicated',
			),
			admin_url( 'edit-tags.php' )
		);

		wp_safe_redirect( $redirect_url );
		exit;
	}

	/**
	 * Duplicate a term.
	 *
	 * @param WP_Term $original_term Original term object.
	 * @return int|WP_Error New term ID or error.
	 */
	private function duplicate_term( $original_term ) {
		// Prepare term data.
		$args = array(
			'description' => $original_term->description,
			'parent'      => $original_term->parent,
			'slug'        => '',
		);

		// Get new name.
		$new_name = $this->get_duplicated_term_name( $original_term->name, $original_term->taxonomy );

		/**
		 * Filter term data before duplication.
		 *
		 * @param array   $args          Term arguments.
		 * @param WP_Term $original_term Original term object.
		 */
		$args = apply_filters( 'easy_duplicator_term_data', $args, $original_term );

		// Insert new term.
		$new_term = wp_insert_term( $new_name, $original_term->taxonomy, $args );

		if ( is_wp_error( $new_term ) ) {
			return $new_term;
		}

		$new_term_id = $new_term['term_id'];

		// Copy term meta.
		$this->copy_term_meta( $original_term->term_id, $new_term_id );

		/**
		 * Action after term duplication.
		 *
		 * @param int     $new_term_id   New term ID.
		 * @param WP_Term $original_term Original term object.
		 */
		do_action( 'easy_duplicator_taxonomy_duplicated', $new_term_id, $original_term );

		return $new_term_id;
	}

	/**
	 * Get duplicated term name.
	 *
	 * @param string $original_name Original name.
	 * @param string $taxonomy      Taxonomy name.
	 * @return string
	 */
	private function get_duplicated_term_name( $original_name, $taxonomy ) {
		$suffix   = isset( $this->settings['title_suffix'] ) ? $this->settings['title_suffix'] : __( '(Copy)', 'easy-duplicator' );
		$new_name = $original_name . ' ' . $suffix;

		// Check if name exists.
		$counter = 1;
		while ( term_exists( $new_name, $taxonomy ) ) {
			$new_name = $original_name . ' ' . $suffix . ' ' . $counter;
			++$counter;
		}

		return $new_name;
	}

	/**
	 * Copy term meta.
	 *
	 * @param int $original_id Original term ID.
	 * @param int $new_id      New term ID.
	 */
	private function copy_term_meta( $original_id, $new_id ) {
		$term_meta = get_term_meta( $original_id );

		if ( empty( $term_meta ) ) {
			return;
		}

		/**
		 * Filter meta keys to exclude from term duplication.
		 *
		 * @param array $excluded_keys Excluded meta keys.
		 */
		$excluded_keys = apply_filters( 'easy_duplicator_excluded_term_meta_keys', array() );

		foreach ( $term_meta as $meta_key => $meta_values ) {
			if ( in_array( $meta_key, $excluded_keys, true ) ) {
				continue;
			}

			foreach ( $meta_values as $meta_value ) {
				$meta_value = maybe_unserialize( $meta_value );
				add_term_meta( $new_id, $meta_key, wp_slash( $meta_value ) );
			}
		}
	}
}
