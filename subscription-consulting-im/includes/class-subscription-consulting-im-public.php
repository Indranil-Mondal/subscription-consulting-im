<?php

/**
 * The public-facing functionality of the plugin.
 *
 * @link       https://example.com
 * @since      1.0.0
 *
 * @package    Subscription_Consulting_IM
 * @subpackage Subscription_Consulting_IM/includes
 */

/**
 * The public-facing functionality of the plugin.
 *
 * Defines the plugin name, version, and two examples hooks for how to
 * enqueue the public-facing stylesheet and JavaScript.
 *
 * @package    Subscription_Consulting_IM
 * @subpackage Subscription_Consulting_IM/includes
 * @author     Your Name <email@example.com>
 */
class Subscription_Consulting_IM_Public {

	/**
	 * The ID of this plugin.
	 *
	 * @since    1.0.0
	 * @access   private
	 * @var      string    $plugin_name    The ID of this plugin.
	 */
	private $plugin_name;

	/**
	 * The version of this plugin.
	 *
	 * @since    1.0.0
	 * @access   private
	 * @var      string    $version    The current version of this plugin.
	 */
	private $version;

	/**
	 * Initialize the class and set its properties.
	 *
	 * @since    1.0.0
	 * @param      string    $plugin_name       The name of the plugin.
	 * @param      string    $version    The version of this plugin.
	 */
	public function __construct( $plugin_name, $version ) {

		$this->plugin_name = $plugin_name;
		$this->version = $version;

		// Add other public hooks here...

		// Hook for handling consultant filtering via AJAX
		add_action( 'wp_ajax_scim_filter_consultants', array( $this, 'scim_filter_consultants_ajax_handler' ) );
		add_action( 'wp_ajax_nopriv_scim_filter_consultants', array( $this, 'scim_filter_consultants_ajax_handler' ) );

	}

	/**
	 * Register the stylesheets for the public-facing side of the site.
	 *
	 * @since    1.0.0
	 */
	public function enqueue_styles() {

		/**
		 * This function is provided for demonstration purposes only.
		 *
		 * An instance of this class should be passed to the run() function
		 * defined in Subscription_Consulting_IM_Loader as all of the hooks are defined
		 * in that particular class.
		 *
		 * The Subscription_Consulting_IM_Loader will then create the relationship
		 * between the defined hooks and the functions defined in this class.
		 */

		wp_enqueue_style( $this->plugin_name, plugin_dir_url( __FILE__ ) . 'css/subscription-consulting-im-public.css', array(), $this->version, 'all' );

	}

	/**
	 * Register the JavaScript for the public-facing side of the site.
	 *
	 * @since    1.0.0
	 */
	public function enqueue_scripts() {

		/**
		 * This function is provided for demonstration purposes only.
		 *
		 * An instance of this class should be passed to the run() function
		 * defined in Subscription_Consulting_IM_Loader as all of the hooks are defined
		 * in that particular class.
		 *
		 * The Subscription_Consulting_IM_Loader will then create the relationship
		 * between the defined hooks and the functions defined in this class.
		 */

		wp_enqueue_script( $this->plugin_name, plugin_dir_url( __FILE__ ) . 'js/subscription-consulting-im-public.js', array( 'jquery' ), $this->version, false );

		// Prepare data for localization
		$data = array(
			'ajax_url' => admin_url( 'admin-ajax.php' ),
			'filter_nonce' => wp_create_nonce( 'scim_filter_nonce' )
			// Add other data needed by the script here
		);

		// Localize script with necessary data
		wp_localize_script( $this->plugin_name, 'scim_data', $data );
	}

	/**
	 * AJAX handler for filtering consultants.
	 * 
	 * Fetches consultants based on selected filters (currently category)
	 * and returns the HTML for the consultant grid.
	 * 
	 * @since NEXT_VERSION
	 */
	public function scim_filter_consultants_ajax_handler() {
		// Verify nonce 
		check_ajax_referer( 'scim_filter_nonce', 'scim_filter_nonce_field' );
		error_log('[SCIM Debug] Filter AJAX: Nonce verified.');

		// Sanitize input - ensure filter_category is always an array
		$selected_categories = isset( $_POST['filter_category'] ) && is_array( $_POST['filter_category'] ) 
			? array_map( 'sanitize_text_field', $_POST['filter_category'] ) 
			: array(); // Default to empty array
		error_log('[SCIM Debug] Filter AJAX: Selected categories: ' . print_r($selected_categories, true));

		// Prepare arguments for the query
		$args = array(
			'limit'   => -1, 
			'orderby' => 'name', 
			'order'   => 'ASC',
		);

		if ( ! empty( $selected_categories ) ) {
			$args['category'] = $selected_categories;
		}
		error_log('[SCIM Debug] Filter AJAX: Query Args: ' . print_r($args, true));

		// Get consultants
		$consultant_manager = null; // Initialize
		$consultants = array();    // Initialize
		try {
		    $consultant_manager = new Subscription_Consulting_IM_Consultant_Manager();
		    error_log('[SCIM Debug] Filter AJAX: Consultant Manager instantiated.');
		    $consultants = $consultant_manager->get_consultants( $args );
		    error_log('[SCIM Debug] Filter AJAX: get_consultants result count: ' . count($consultants));
		} catch (Exception $e) {
		    error_log('[SCIM Error] Filter AJAX: Exception during get_consultants: ' . $e->getMessage());
            wp_send_json_error( array( 'message' => 'Server error during filtering.' ) );
		}

		// Generate HTML output
		ob_start();
		if ( ! empty( $consultants ) ) {
			foreach ( $consultants as $consultant ) {
				// Load the consultant card template part
				// Note: This requires creating the 'parts/consultant-card.php' file
				// For simplicity now, we'll include the card HTML directly
				// TODO: Refactor to use a template part like: 
				// include( plugin_dir_path( dirname( __FILE__ ) ) . 'templates/public/parts/consultant-card.php' );
				$detail_url = home_url( '/consultant/' . $consultant['id'] . '/' . sanitize_title( $consultant['name'] ) . '/' );
				?>
				<div class="scim-consultant-card">
					<div class="scim-card-content">
						<div class="scim-card-header-info">
							<?php if (!empty($consultant['profile_picture_url'])): ?>
								<img src="<?php echo esc_url($consultant['profile_picture_url']); ?>" alt="<?php echo esc_attr($consultant['name']); ?>" class="scim-card-profile-pic">
							<?php else: ?>
								<div class="scim-card-profile-pic-placeholder"></div>
							<?php endif; ?>
							<div class="scim-card-name-cat">
								<a href="<?php echo esc_url($detail_url); ?>" class="scim-card-title-link">
								   <h3><?php echo esc_html( $consultant['name'] ); ?></h3>
								</a>
								 <?php if ( ! empty( $consultant['category'] ) ) : ?>
									<span class="scim-category-tag"><?php echo esc_html( $consultant['category'] ); ?></span>
								<?php endif; ?>
							</div>
						 </div>
						 
						 <?php if ( ! empty( $consultant['experience'] ) ) : ?>
							 <p class="scim-consultant-experience">
								 <strong><?php esc_html_e('Experience:', 'subscription-consulting-im'); ?></strong> <?php echo wp_trim_words( wp_kses_post( $consultant['experience'] ), 15, '...' ); ?>
							 </p>
						 <?php endif; ?>
						 <?php if ( ! empty( $consultant['bio'] ) ) : ?>
							<p class="scim-consultant-description">
								<?php echo wp_trim_words( wp_kses_post( $consultant['bio'] ), 20, '...' ); ?>
							</p>
						<?php endif; ?>
					</div>
					<div class="scim-card-footer">
						<a href="<?php echo esc_url($detail_url); ?>" class="button scim-button-primary scim-view-details-btn">
							<?php esc_html_e( 'View Details', 'subscription-consulting-im' ); ?>
						</a>
					</div>
				</div>
				<?php
			}
		} else {
			// Display no results message
			// TODO: Use a template part for this message?
			echo '<p class="scim-no-consultants-found">' . esc_html__( 'No consultants found matching your criteria.', 'subscription-consulting-im' ) . '</p>';
		}
		$html = ob_get_clean();

		// Send JSON response
		wp_send_json_success( array( 'html' => $html ) );
	}

} 