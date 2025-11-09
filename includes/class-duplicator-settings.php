<?php
/**
 * Settings page functionality.
 *
 * @package EasyDuplicator
 * @since 1.0.0
 */

// Exit if accessed directly.
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Settings class.
 */
class Easy_Duplicator_Settings {

	/**
	 * Single instance.
	 *
	 * @var Easy_Duplicator_Settings
	 */
	private static $instance = null;

	/**
	 * Settings option name.
	 *
	 * @var string
	 */
	private $option_name = 'easy_duplicator_settings';

	/**
	 * Get instance.
	 *
	 * @return Easy_Duplicator_Settings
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
		add_action( 'admin_menu', array( $this, 'add_settings_page' ) );
		add_action( 'admin_init', array( $this, 'register_settings' ) );
	}

	/**
	 * Add settings page to menu.
	 */
	public function add_settings_page() {
		add_options_page(
			__( 'Easy Duplicator Settings', 'easy-duplicator' ),
			__( 'Easy Duplicator', 'easy-duplicator' ),
			'manage_options',
			'easy-duplicator',
			array( $this, 'render_settings_page' )
		);
	}

	/**
	 * Register settings.
	 */
	public function register_settings() {
		register_setting(
			'easy_duplicator_settings_group',
			$this->option_name,
			array( $this, 'sanitize_settings' )
		);

		// General section.
		add_settings_section(
			'easy_duplicator_general_section',
			__( 'General Settings', 'easy-duplicator' ),
			array( $this, 'render_general_section' ),
			'easy-duplicator'
		);

		// Enable/Disable options.
		add_settings_field(
			'enable_posts',
			__( 'Enable for Posts', 'easy-duplicator' ),
			array( $this, 'render_checkbox_field' ),
			'easy-duplicator',
			'easy_duplicator_general_section',
			array(
				'label_for'   => 'enable_posts',
				'description' => __( 'Allow duplicating posts', 'easy-duplicator' ),
			)
		);

		add_settings_field(
			'enable_pages',
			__( 'Enable for Pages', 'easy-duplicator' ),
			array( $this, 'render_checkbox_field' ),
			'easy-duplicator',
			'easy_duplicator_general_section',
			array(
				'label_for'   => 'enable_pages',
				'description' => __( 'Allow duplicating pages', 'easy-duplicator' ),
			)
		);

		add_settings_field(
			'enable_custom_types',
			__( 'Enable for Custom Post Types', 'easy-duplicator' ),
			array( $this, 'render_checkbox_field' ),
			'easy-duplicator',
			'easy_duplicator_general_section',
			array(
				'label_for'   => 'enable_custom_types',
				'description' => __( 'Allow duplicating custom post types', 'easy-duplicator' ),
			)
		);

		add_settings_field(
			'enable_taxonomies',
			__( 'Copy Taxonomies', 'easy-duplicator' ),
			array( $this, 'render_checkbox_field' ),
			'easy-duplicator',
			'easy_duplicator_general_section',
			array(
				'label_for'   => 'enable_taxonomies',
				'description' => __( 'Copy categories, tags, and custom taxonomies', 'easy-duplicator' ),
			)
		);

		// Duplication options.
		add_settings_section(
			'easy_duplicator_duplication_section',
			__( 'Duplication Options', 'easy-duplicator' ),
			array( $this, 'render_duplication_section' ),
			'easy-duplicator'
		);

		add_settings_field(
			'copy_status',
			__( 'Duplicated Post Status', 'easy-duplicator' ),
			array( $this, 'render_select_field' ),
			'easy-duplicator',
			'easy_duplicator_duplication_section',
			array(
				'label_for' => 'copy_status',
				'options'   => array(
					'draft'   => __( 'Draft', 'easy-duplicator' ),
					'publish' => __( 'Published', 'easy-duplicator' ),
					'pending' => __( 'Pending Review', 'easy-duplicator' ),
					'private' => __( 'Private', 'easy-duplicator' ),
				),
			)
		);

		add_settings_field(
			'copy_author',
			__( 'Duplicated Post Author', 'easy-duplicator' ),
			array( $this, 'render_select_field' ),
			'easy-duplicator',
			'easy_duplicator_duplication_section',
			array(
				'label_for' => 'copy_author',
				'options'   => array(
					'current'  => __( 'Current User', 'easy-duplicator' ),
					'original' => __( 'Original Author', 'easy-duplicator' ),
				),
			)
		);

		add_settings_field(
			'title_prefix',
			__( 'Title Prefix', 'easy-duplicator' ),
			array( $this, 'render_text_field' ),
			'easy-duplicator',
			'easy_duplicator_duplication_section',
			array(
				'label_for'   => 'title_prefix',
				'placeholder' => '',
				'description' => __( 'Text to add before the title (optional)', 'easy-duplicator' ),
			)
		);

		add_settings_field(
			'title_suffix',
			__( 'Title Suffix', 'easy-duplicator' ),
			array( $this, 'render_text_field' ),
			'easy-duplicator',
			'easy_duplicator_duplication_section',
			array(
				'label_for'   => 'title_suffix',
				'placeholder' => __( '(Copy)', 'easy-duplicator' ),
				'description' => __( 'Text to add after the title', 'easy-duplicator' ),
			)
		);
	}

	/**
	 * Render general section description.
	 */
	public function render_general_section() {
		echo '<p>' . esc_html__( 'Configure which content types can be duplicated.', 'easy-duplicator' ) . '</p>';
	}

	/**
	 * Render duplication section description.
	 */
	public function render_duplication_section() {
		echo '<p>' . esc_html__( 'Configure how duplicated content should be handled.', 'easy-duplicator' ) . '</p>';
	}

	/**
	 * Render checkbox field.
	 *
	 * @param array $args Field arguments.
	 */
	public function render_checkbox_field( $args ) {
		$settings = get_option( $this->option_name, array() );
		$value    = isset( $settings[ $args['label_for'] ] ) ? $settings[ $args['label_for'] ] : false;
		?>
		<label>
			<input type="checkbox" 
					id="<?php echo esc_attr( $args['label_for'] ); ?>" 
					name="<?php echo esc_attr( $this->option_name . '[' . $args['label_for'] . ']' ); ?>" 
					value="1" 
					<?php checked( $value, true ); ?>>
			<?php echo esc_html( $args['description'] ); ?>
		</label>
		<?php
	}

	/**
	 * Render select field.
	 *
	 * @param array $args Field arguments.
	 */
	public function render_select_field( $args ) {
		$settings = get_option( $this->option_name, array() );
		$value    = isset( $settings[ $args['label_for'] ] ) ? $settings[ $args['label_for'] ] : '';
		?>
		<select id="<?php echo esc_attr( $args['label_for'] ); ?>" 
				name="<?php echo esc_attr( $this->option_name . '[' . $args['label_for'] . ']' ); ?>">
			<?php foreach ( $args['options'] as $option_value => $option_label ) : ?>
				<option value="<?php echo esc_attr( $option_value ); ?>" <?php selected( $value, $option_value ); ?>>
					<?php echo esc_html( $option_label ); ?>
				</option>
			<?php endforeach; ?>
		</select>
		<?php
	}

	/**
	 * Render text field.
	 *
	 * @param array $args Field arguments.
	 */
	public function render_text_field( $args ) {
		$settings = get_option( $this->option_name, array() );
		$value    = isset( $settings[ $args['label_for'] ] ) ? $settings[ $args['label_for'] ] : '';
		?>
		<input type="text" 
				id="<?php echo esc_attr( $args['label_for'] ); ?>" 
				name="<?php echo esc_attr( $this->option_name . '[' . $args['label_for'] . ']' ); ?>" 
				value="<?php echo esc_attr( $value ); ?>"
				placeholder="<?php echo esc_attr( $args['placeholder'] ); ?>"
				class="regular-text">
		<?php if ( ! empty( $args['description'] ) ) : ?>
			<p class="description"><?php echo esc_html( $args['description'] ); ?></p>
		<?php endif; ?>
		<?php
	}

	/**
	 * Sanitize settings.
	 *
	 * @param array $input Input values.
	 * @return array
	 */
	public function sanitize_settings( $input ) {
		$sanitized = array();

		// Checkboxes.
		$checkboxes = array( 'enable_posts', 'enable_pages', 'enable_custom_types', 'enable_taxonomies' );
		foreach ( $checkboxes as $checkbox ) {
			$sanitized[ $checkbox ] = ! empty( $input[ $checkbox ] );
		}

		// Select fields.
		$sanitized['copy_status'] = isset( $input['copy_status'] ) && in_array( $input['copy_status'], array( 'draft', 'publish', 'pending', 'private' ), true ) ? $input['copy_status'] : 'draft';
		$sanitized['copy_author'] = isset( $input['copy_author'] ) && in_array( $input['copy_author'], array( 'current', 'original' ), true ) ? $input['copy_author'] : 'current';

		// Text fields.
		$sanitized['title_prefix'] = isset( $input['title_prefix'] ) ? sanitize_text_field( $input['title_prefix'] ) : '';
		$sanitized['title_suffix'] = isset( $input['title_suffix'] ) ? sanitize_text_field( $input['title_suffix'] ) : __( '(Copy)', 'easy-duplicator' );

		return $sanitized;
	}

	/**
	 * Render settings page.
	 */
	public function render_settings_page() {
		if ( ! current_user_can( 'manage_options' ) ) {
			return;
		}
		?>
		<div class="wrap">
			<h1><?php echo esc_html( get_admin_page_title() ); ?></h1>
			
			<?php settings_errors( $this->option_name ); ?>

			<form action="options.php" method="post">
				<?php
				settings_fields( 'easy_duplicator_settings_group' );
				do_settings_sections( 'easy-duplicator' );
				submit_button( __( 'Save Settings', 'easy-duplicator' ) );
				?>
			</form>

			<div class="easy-duplicator-info-box" style="margin-top: 30px; padding: 20px; background: #f9f9f9; border-left: 4px solid #2271b1;">
				<h2><?php esc_html_e( 'How to Use', 'easy-duplicator' ); ?></h2>
				<ol>
					<li><?php esc_html_e( 'Go to Posts, Pages, or any custom post type list', 'easy-duplicator' ); ?></li>
					<li><?php esc_html_e( 'Hover over any item to see the "Duplicate" link', 'easy-duplicator' ); ?></li>
					<li><?php esc_html_e( 'Click "Duplicate" to create a copy', 'easy-duplicator' ); ?></li>
					<li><?php esc_html_e( 'You will be redirected to edit the duplicated item', 'easy-duplicator' ); ?></li>
				</ol>
				
				<h3><?php esc_html_e( 'Developer Hooks', 'easy-duplicator' ); ?></h3>
				<p><?php esc_html_e( 'Developers can extend the plugin using these filters and actions:', 'easy-duplicator' ); ?></p>
				<ul style="list-style: disc; margin-left: 20px;">
					<li><code>easy_duplicator_post_data</code> - <?php esc_html_e( 'Filter post data before duplication', 'easy-duplicator' ); ?></li>
					<li><code>easy_duplicator_excluded_meta_keys</code> - <?php esc_html_e( 'Filter meta keys to exclude', 'easy-duplicator' ); ?></li>
					<li><code>easy_duplicator_post_duplicated</code> - <?php esc_html_e( 'Action after post duplication', 'easy-duplicator' ); ?></li>
					<li><code>easy_duplicator_taxonomy_duplicated</code> - <?php esc_html_e( 'Action after taxonomy duplication', 'easy-duplicator' ); ?></li>
				</ul>
			</div>
		</div>
		<?php
	}
}
