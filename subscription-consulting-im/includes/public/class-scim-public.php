<?php
/**
 * The public-facing functionality of the plugin.
 *
 * @link       https://example.com
 * @since      1.0.0
 *
 * @package    Subscription_Consulting_IM
 * @subpackage Subscription_Consulting_IM/public
 */

/**
 * The public-facing functionality of the plugin.
 *
 * Defines the plugin name, version, and hooks for
 * the public-facing side of the site.
 *
 * @package    Subscription_Consulting_IM
 * @subpackage Subscription_Consulting_IM/public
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
     * The path to this plugin directory.
     *
     * @since    1.0.0
     * @access   private
     * @var      string    $plugin_path    The path to this plugin directory.
     */
    private $plugin_path;

    /**
     * The URL to this plugin directory.
     *
     * @since    1.0.0
     * @access   private
     * @var      string    $plugin_url    The URL to this plugin directory.
     */
    private $plugin_url;

    /**
     * Initialize the class and set its properties.
     *
     * @since    1.0.0
     * @param    string    $plugin_name       The name of this plugin.
     * @param    string    $version           The version of this plugin.
     */
    public function __construct( $plugin_name, $version ) {
        // error_log('[SCIM Debug] Subscription_Consulting_IM_Public constructor STARTED.'); // Removed debug log
        $this->plugin_name = $plugin_name;
        $this->version = $version;
        $this->plugin_path = plugin_dir_path( dirname( dirname( __FILE__ ) ) );
        $this->plugin_url = plugin_dir_url( dirname( dirname( __FILE__ ) ) );
        // Hooks moved to separate registration methods called by the loader
        // error_log('[SCIM Debug] Subscription_Consulting_IM_Public constructor FINISHED.'); // Removed debug log
    }

    /**
     * Register shortcodes used on the public side.
     * Hooked usually to 'init'.
     */
    public function register_shortcodes_public() {
        add_shortcode( 'scim_subscription_plans', array( $this, 'subscription_plans_shortcode' ) );
        add_shortcode( 'scim_consultants', array( $this, 'consultants_shortcode' ) );
        add_shortcode( 'scim_user_dashboard', array( $this, 'user_dashboard_shortcode' ) );
        // add_shortcode( 'scim_booking_form', array( $this, 'booking_form_shortcode' ) ); // Keep this commented unless needed
    }

    /**
     * Register AJAX actions specific to this public class.
     * Hooks added via Subscription_Consulting_IM_Loader.
     */
    public function register_ajax_public() {
        // Only register AJAX hooks handled *by this class* here.
        // Filter handler hook is added in define_public_hooks
        // Booking handler hook is added in define_public_hooks (pointing to Days Manager)
         add_action( 'wp_ajax_scim_get_consultant_available_dates', array( $this, 'ajax_get_consultant_available_dates' ) );
         add_action( 'wp_ajax_nopriv_scim_get_consultant_available_dates', array( $this, 'ajax_get_consultant_available_dates' ) );
    }

    /**
     * Register rewrite rules and query vars.
     * Hooked usually to 'init'.
     */
    public function register_rewrites_public() {
         add_rewrite_rule(
            '^consultant/([0-9]+)(?:/([^/]+))?/?$',
            'index.php?scim_consultant_id=$matches[1]&scim_consultant_name=$matches[2]',
            'top'
        );
        add_filter( 'query_vars', array( $this, 'add_query_vars' ) );
        // template_redirect hook remains separate as it runs later
        add_action( 'template_redirect', array( $this, 'load_consultant_template' ) );
    }

    /**
     * Register the stylesheets for the public-facing side of the site.
     *
     * @since    1.0.0
     */
    public function enqueue_styles() {
        wp_enqueue_style( $this->plugin_name, plugin_dir_url( __FILE__ ) . '../../assets/css/scim-public.css', array(), $this->version, 'all' );
        
        // Add custom colors from settings
        $settings = Subscription_Consulting_IM_Settings::get_settings();
        $custom_css = "
            :root {
                --scim-primary-color: {$settings['primary_color']};
                --scim-secondary-color: {$settings['secondary_color']};
                --scim-accent-color: {$settings['accent_color']};
            }
        ";
        wp_add_inline_style( $this->plugin_name, $custom_css );
    }

    /**
     * Register the JavaScript for the public-facing side of the site.
     *
     * @since    1.0.0
     */
    public function enqueue_scripts() {
        wp_enqueue_script( $this->plugin_name, $this->plugin_url . 'assets/js/scim-public.js', array( 'jquery' ), $this->version, false );
        
        // Localize the script with data for AJAX - use a single consistent variable name
        wp_localize_script( $this->plugin_name, 'scim_data', array(
            'ajax_url' => admin_url( 'admin-ajax.php' ),
            'nonce' => wp_create_nonce( 'scim_public_nonce' ),
            'days_left' => is_user_logged_in() ? $this->get_user_consultation_days_left(get_current_user_id()) : 0,
            'is_logged_in' => is_user_logged_in(),
            'login_url' => wp_login_url(get_permalink()),
            'i18n' => array(
                'confirm_booking' => __('Are you sure you want to book this consultation?', 'subscription-consulting-im'),
                'no_dates_available' => __('No available dates found for this consultant.', 'subscription-consulting-im'),
                'please_select_date' => __('Please select a date for your consultation.', 'subscription-consulting-im'),
            )
        ));
    }

    /**
     * Shortcode to display subscription plans.
     *
     * @since    1.0.0
     * @param    array    $atts    Shortcode attributes.
     * @return   string            Shortcode output.
     */
    public function subscription_plans_shortcode( $atts ) {
        // Normalize attribute keys to lowercase
        $atts = array_change_key_case( (array) $atts, CASE_LOWER );

        // Override default attributes with user attributes
        $atts = shortcode_atts(
            array(
                'layout' => 'grid',
                'show_prices' => 'true',
                'show_features' => 'true',
                'button_text' => __( 'Subscribe Now', 'subscription-consulting-im' )
            ),
            $atts,
            'scim_subscription_plans'
        );

        ob_start();
        include plugin_dir_path( dirname( dirname( __FILE__ ) ) ) . 'templates/public/subscription-plans.php';
        return ob_get_clean();
    }

    /**
     * Shortcode callback for consultants.
     *
     * @since    1.0.0
     * @param    array    $atts    Shortcode attributes.
     * @return   string            Shortcode output.
     */
    public function consultants_shortcode( $atts ) {
        // Normalize attribute keys to lowercase
        $atts = array_change_key_case( (array) $atts, CASE_LOWER );

        // Override default attributes with user attributes
        $atts = shortcode_atts(
            array(
                'layout' => 'grid',
                'category' => null, // Default from shortcode attribute
                'limit' => -1,
                'orderby' => 'name', // Changed default to 'name'
                'order' => 'ASC'
            ),
            $atts,
            'scim_consultants'
        );
        
        // Check for category filter from URL parameter
        $filter_category = isset($_GET['filter_category']) ? sanitize_text_field($_GET['filter_category']) : '';
        
        // If URL filter is set, it overrides the shortcode attribute
        if (!empty($filter_category)) {
            $atts['category'] = $filter_category;
        }

        error_log('Shortcode atts after filter: ' . print_r($atts, true));

        ob_start();
        // Pass the processed atts to the template
        include SCIM_PLUGIN_DIR . 'templates/public/consultants.php'; 
        return ob_get_clean();
    }

    /**
     * Shortcode to display user dashboard.
     *
     * @since    1.0.0
     * @param    array    $atts    Shortcode attributes.
     * @return   string            Shortcode output.
     */
    public function user_dashboard_shortcode( $atts ) {
        // Extract shortcode attributes
        $atts = shortcode_atts( array(
            'show_subscription' => 'true',
            'show_consultants' => 'true',
            'show_calendar' => 'true',
        ), $atts, 'scim_user_dashboard' );
        
        // Check if user is logged in
        if ( ! is_user_logged_in() ) {
            return '<p>' . __( 'Please log in to view your dashboard.', 'subscription-consulting-im' ) . '</p>';
        }
        
        // Start output buffering
        ob_start();
        
        // Include the template
        include SCIM_PLUGIN_DIR . 'templates/public/user-dashboard.php';
        
        // Return the buffered content
        return ob_get_clean();
    }

    /**
     * AJAX handler for getting consultant available dates.
     */
    public function ajax_get_consultant_available_dates() {
        // Check nonce
        if ( ! isset( $_POST['nonce'] ) || ! wp_verify_nonce( $_POST['nonce'], 'scim_public_nonce' ) ) {
            wp_send_json_error( array( 'message' => __( 'Security check failed', 'subscription-consulting-im' ) ) );
        }
        
        $consultant_id = isset( $_POST['consultant_id'] ) ? intval( $_POST['consultant_id'] ) : 0;
        
        if ( empty( $consultant_id ) ) {
            wp_send_json_error( array( 'message' => __( 'Consultant ID is required', 'subscription-consulting-im' ) ) );
        }
        
        // Get consultant manager
        $consultant_manager = new Subscription_Consulting_IM_Consultant_Manager();
        
        // Get consultant
        $consultant = $consultant_manager->get_consultant( $consultant_id );
        
        if ( ! $consultant ) {
            wp_send_json_error( array( 'message' => __( 'Consultant not found', 'subscription-consulting-im' ) ) );
        }
        
        // Get availability
        $availability = array();
        $formatted_dates = array();
        
        if ( ! empty( $consultant['availability'] ) ) {
            try {
                // Parse availability JSON
                $availability_data = array();
                
                // Handle JSON encoded as string with potential escaping issues
                if (is_string($consultant['availability'])) {
                    $availability_json = $consultant['availability'];
                    
                    // Remove slashes if present
                    if (strpos($availability_json, '\\') !== false) {
                        $availability_json = stripslashes($availability_json);
                    }
                    
                    // Remove outer quotes if present
                    if (strlen($availability_json) > 1 && $availability_json[0] === '"' && $availability_json[strlen($availability_json) - 1] === '"') {
                        $availability_json = substr($availability_json, 1, -1);
                    }
                    
                    // Decode the JSON
                    $availability_data = json_decode($availability_json, true);
                    
                    // Log any JSON errors
                    if (json_last_error() !== JSON_ERROR_NONE) {
                        error_log('Error parsing consultant availability JSON: ' . json_last_error_msg() . ', Raw JSON: ' . $consultant['availability']);
                        $availability_data = array(); // Set to empty array on error
                    }
                } else {
                    // Handle already decoded JSON
                    $availability_data = $consultant['availability'];
                }
                
                // Get today and next 60 days
                $today = date( 'Y-m-d' );
                $end_date = date( 'Y-m-d', strtotime( '+60 days' ) );
                
                // Check which dates are available
                foreach ( $availability_data as $date => $is_available ) {
                    if ( $is_available && $date >= $today && $date <= $end_date ) {
                        // Check if date is already booked
                        if ( $consultant_manager->is_consultant_available( $consultant_id, $date ) ) {
                            $availability[] = $date;
                            $formatted_dates[] = date_i18n( get_option( 'date_format' ), strtotime( $date ) );
                        }
                    }
                }
            } catch ( Exception $e ) {
                error_log( 'Exception parsing consultant availability: ' . $e->getMessage() );
                wp_send_json_error( array( 'message' => __( 'Error processing availability data', 'subscription-consulting-im' ) ) );
            }
        }
        
        // Return available dates
        wp_send_json_success( array(
            'consultant_id' => $consultant_id,
            'consultant_name' => $consultant['name'],
            'dates' => $availability,
            'formatted_dates' => $formatted_dates,
        ) );
    }

    /**
     * Create the bookings table if it doesn't exist.
     */
    private function create_bookings_table() {
        global $wpdb;
        
        $charset_collate = $wpdb->get_charset_collate();
        $table_name = $wpdb->prefix . 'scim_bookings';
        
        $sql = "CREATE TABLE $table_name (
            id bigint(20) NOT NULL AUTO_INCREMENT,
            user_id bigint(20) NOT NULL,
            subscription_id bigint(20) NOT NULL,
            consultant_id bigint(20) NOT NULL,
            consulting_day_id bigint(20) DEFAULT NULL,
            booking_date date NOT NULL,
            message text,
            status varchar(20) NOT NULL DEFAULT 'pending',
            created_at datetime NOT NULL,
            updated_at datetime NOT NULL,
            PRIMARY KEY  (id),
            KEY user_id (user_id),
            KEY consultant_id (consultant_id),
            KEY booking_date (booking_date),
            KEY status (status)
        ) $charset_collate;";
        
        require_once(ABSPATH . 'wp-admin/includes/upgrade.php');
        dbDelta($sql);
    }
    
    /**
     * Check if user has an active subscription.
     *
     * @param int $user_id The user ID.
     * @return bool        True if the user has an active subscription, false otherwise.
     */
    private function user_has_active_subscription( $user_id ) {
        global $wpdb;
        
        $table_name = $wpdb->prefix . 'scim_subscriptions';
        
        // Check if table exists
        $table_exists = $wpdb->get_var( "SHOW TABLES LIKE '$table_name'" ) === $table_name;
        
        if ( ! $table_exists ) {
            // Create the table if it doesn't exist
            return false;
        }
        
        // Check for active subscription
        $sql = $wpdb->prepare(
            "SELECT COUNT(*) FROM $table_name 
            WHERE user_id = %d 
            AND status = 'active' 
            AND end_date >= %s",
            $user_id,
            date('Y-m-d')
        );
        
        $has_subscription = (int) $wpdb->get_var( $sql ) > 0;
        
        error_log("User $user_id has active subscription: " . ($has_subscription ? 'yes' : 'no'));
        
        return $has_subscription;
    }
    
    /**
     * Get user's active subscription.
     *
     * @param int $user_id The user ID.
     * @return array|null The subscription data or null if no active subscription.
     */
    public function get_user_subscription($user_id) {
        global $wpdb;
        
        $table_name = $wpdb->prefix . 'scim_subscriptions';
        
        // Fetch the most recent active or on-hold subscription first
        $subscription = $wpdb->get_row($wpdb->prepare(
            "SELECT * FROM $table_name WHERE user_id = %d AND status IN ('active', 'on-hold') ORDER BY start_date DESC LIMIT 1",
            $user_id
        ), ARRAY_A);

        // If no active/on-hold, check for pending (useful for initial setup)
        if (!$subscription) {
             $subscription = $wpdb->get_row($wpdb->prepare(
                 "SELECT * FROM $table_name WHERE user_id = %d AND status = 'pending' ORDER BY created_at DESC LIMIT 1",
                 $user_id
             ), ARRAY_A);
        }
        
        if ($subscription) {
            error_log("[SCIM Debug] User $user_id - Found raw subscription: " . print_r($subscription, true));
            // Ensure billing period dates are calculated if missing or potentially stale
            // Use WC_Subscriptions_Manager::get_subscription() if WC Subscriptions is active and integrated?
            // For now, stick to the manual calculation based on start_date
            if (!empty($subscription['start_date'])) {
                $start_date_obj = date_create($subscription['start_date']);
                if ($start_date_obj) {
                    $now = new DateTime();
                    $interval = $start_date_obj->diff($now);
                    $months_passed = $interval->y * 12 + $interval->m;
                    
                    // Calculate current period start date
                    $current_period_start_obj = clone $start_date_obj;
                    $current_period_start_obj->add(new DateInterval("P{$months_passed}M"));
                    
                    // Calculate current period end date (start + months_passed + 1 month - 1 day)
                    $current_period_end_obj = clone $start_date_obj;
                    $current_period_end_obj->add(new DateInterval('P' . ($months_passed + 1) . 'M'));
                    $current_period_end_obj->sub(new DateInterval('P1D'));
                    
                    // Ensure end date doesn't exceed subscription end date if set
                    if (!empty($subscription['end_date'])) {
                        $subscription_end_obj = date_create($subscription['end_date']);
                        if ($subscription_end_obj && $current_period_end_obj > $subscription_end_obj) {
                            $current_period_end_obj = $subscription_end_obj;
                        }
                    }
                    
                    $current_period_start_calc = $current_period_start_obj->format('Y-m-d');
                    $current_period_end_calc = $current_period_end_obj->format('Y-m-d');
                    
                    error_log("[SCIM Debug] User $user_id - Calculated Period Start: $current_period_start_calc, Calculated Period End: $current_period_end_calc");
                    
                    // Assign calculated dates (overwrite if needed)
                    $subscription['current_period_start'] = $current_period_start_calc;
                    $subscription['current_period_end'] = $current_period_end_calc;
                } else {
                     error_log("[SCIM Warning] User $user_id - Could not parse start_date: {$subscription['start_date']}");
                     $subscription['current_period_start'] = null;
                     $subscription['current_period_end'] = null;
                }
            } else {
                error_log("[SCIM Warning] User $user_id - Subscription found but has no start_date. Cannot calculate period.");
                $subscription['current_period_start'] = null; 
                $subscription['current_period_end'] = null;
            }
        } else {
            error_log("[SCIM Debug] User $user_id - No active/pending subscription found in scim_subscriptions table.");
        }

        return $subscription;
    }
    
    /**
     * Get user consultation days left.
     * 
     * @since 1.0.0
     * @param int $user_id User ID
     * @return int Number of consultation days left
     */
    public function get_user_consultation_days_left($user_id) {
        $user_id = intval($user_id);
        if (empty($user_id)) {
            error_log("[SCIM Debug] get_user_consultation_days_left called with empty user_id.");
            return 0;
        }
        
        error_log("[SCIM Debug] Calculating days left for user: {$user_id}");

        $subscription = $this->get_user_subscription($user_id);
        
        if (!$subscription) {
            error_log("[SCIM Debug] User {$user_id} has no active/pending subscription. Returning 0 days left.");
            return 0;
        }

        // Check if period dates are available
        if (empty($subscription['current_period_start']) || empty($subscription['current_period_end'])) {
            error_log("[SCIM Error] User {$user_id} - Subscription period start/end dates are missing. Cannot calculate days left accurately.");
            return 0; // Or handle this case as appropriate
        }
        
        $period_start = $subscription['current_period_start'];
        $period_end = $subscription['current_period_end'];
        error_log("[SCIM Debug] User {$user_id} - Using period: $period_start to $period_end");

        global $wpdb;
        $plans_table = $wpdb->prefix . 'scim_subscription_plans';
        
        // Get plan details
        $plan = $wpdb->get_row($wpdb->prepare(
            "SELECT p.* FROM $plans_table p WHERE p.id = %d",
            $subscription['plan_id']
        ), ARRAY_A);
        
        if (!$plan) {
            error_log("[SCIM Debug] Plan not found for plan_id: {$subscription['plan_id']}, returning 0 days left.");
            return 0;
        }
        error_log("[SCIM Debug] Plan data: " . print_r($plan, true));
        
        // Check if days_per_month column exists and use it directly
        $columns = $wpdb->get_col("DESCRIBE $plans_table");
        if (!in_array('days_per_month', $columns)) {
            error_log("[SCIM Error] Critical: 'days_per_month' column missing from $plans_table. Cannot calculate days.");
            // Attempt to add the column if missing (consider if this should be in activation)
            // $wpdb->query("ALTER TABLE $plans_table ADD COLUMN days_per_month INT NOT NULL DEFAULT 0");
            return 0; // Cannot proceed without the correct column
        }

        // Use days_per_month directly
        $consultation_days = isset($plan['days_per_month']) ? intval($plan['days_per_month']) : 0;

        if ($consultation_days === 0) {
             error_log("[SCIM Warning] Plan {$plan['id']} ('{$plan['name']}') has 0 days_per_month configured. Returning 0 days left.");
             return 0; // If the configured value is 0, respect it.
        }
        
        error_log("[SCIM Debug] Total consultation days based on 'days_per_month' for plan {$plan['id']}: {$consultation_days}");
        
        // Get bookings count for current billing period FROM scim_consulting_days
        $consulting_days_table = $wpdb->prefix . 'scim_consulting_days'; // Changed table
        
        $sql = $wpdb->prepare(
            "SELECT COUNT(*) FROM {$consulting_days_table} WHERE user_id = %d AND date >= %s AND date <= %s AND status != 'cancelled'",
            $user_id,
            $period_start, // Use calculated period start
            $period_end    // Use calculated period end
        );
        error_log("[SCIM Debug] User {$user_id} - SQL to count used days: " . $sql);

        $used_days = (int) $wpdb->get_var($sql);
        error_log("[SCIM Debug] User {$user_id} - Used days counted in period: {$used_days}");

        $days_left = $consultation_days - $used_days;
        error_log("[SCIM Debug] User {$user_id} - Calculated days left: {$days_left} (Total: {$consultation_days} - Used: {$used_days})");

        return max(0, $days_left); // Ensure it doesn't go below zero
    }
    
    /**
     * Deduct a consultation day from user's allowed days.
     *
     * @param int $user_id The user ID.
     * @return bool Whether the deduction was successful.
     */
    private function deduct_consultation_day($user_id) {
        // Create a record in scim_consulting_days to represent the used day
        global $wpdb;
        
        // Get active subscription
        $subscription = $this->get_user_subscription($user_id);
        if (!$subscription) {
            return false;
        }
        
        // We don't actually need to do anything here as the consultation day
        // will be created when the booking is approved
        // This is just a placeholder to handle the logic if needed
        
        return true;
    }

    /**
     * Get bookings for a specific user.
     *
     * @param int    $user_id     The user ID.
     * @param string $status      Optional. The status to filter by.
     * @param string $start_date  Optional. The start date in Y-m-d format.
     * @param string $end_date    Optional. The end date in Y-m-d format.
     * 
     * @return array Array of bookings.
     */
    public function get_user_bookings($user_id, $status = '', $start_date = '', $end_date = '') {
        global $wpdb;
        
        $table_name = $wpdb->prefix . 'scim_bookings';
        
        // Check if table exists, create if not
        $this->create_bookings_table();
        
        // Start building the query
        $sql = "SELECT b.*, c.name as consultant_name 
                FROM $table_name b
                LEFT JOIN {$wpdb->prefix}scim_consultants c ON b.consultant_id = c.id
                WHERE b.user_id = %d";
        $params = array($user_id);
        
        // Add status filter if provided
        if (!empty($status)) {
            $sql .= " AND b.status = %s";
            $params[] = $status;
        }
        
        // Add date range filter if provided
        if (!empty($start_date)) {
            $sql .= " AND b.booking_date >= %s";
            $params[] = $start_date;
        }
        
        if (!empty($end_date)) {
            $sql .= " AND b.booking_date <= %s";
            $params[] = $end_date;
        }
        
        // Order by booking date
        $sql .= " ORDER BY b.booking_date ASC";
        
        // Prepare and execute the query
        $query = $wpdb->prepare($sql, $params);
        error_log("User bookings query: $query");
        $bookings = $wpdb->get_results($query, ARRAY_A);
        
        return $bookings;
    }

    /**
     * Filter the subscription data for the My Account page.
     *
     * @param array $data Subscription data.
     * @return array Modified subscription data.
     */
    public function filter_myaccount_subscription_data($data) {
        if (!is_user_logged_in()) {
            return $data;
        }
        
        // Get current user ID
        $user_id = get_current_user_id();
        
        // Get user bookings
        $bookings = $this->get_user_bookings($user_id);
        
        // Add bookings to the data
        $data['bookings'] = $bookings;
        
        return $data;
    }

    /**
     * Get available dates for a consultant.
     * 
     * @param int $consultant_id The consultant ID
     * @return array Array of available dates
     */
    private function get_consultant_available_dates($consultant_id) {
        $consultant_manager = new Subscription_Consulting_IM_Consultant_Manager();
        $consultant = $consultant_manager->get_consultant($consultant_id);
        
        if (!$consultant) {
            error_log("SCIM: Consultant not found with ID: " . $consultant_id);
            return [];
        }
        
        // Debug consultant data
        error_log("SCIM: Consultant data: " . print_r($consultant, true));
        
        // Make sure status is set to active
        if (!isset($consultant['status']) || $consultant['status'] !== 'active') {
            error_log("SCIM: Consultant not active: " . $consultant_id);
            return [];
        }
        
        // Get availability data
        $availability = $consultant['availability'];
        
        if (empty($availability) || !is_array($availability)) {
            error_log("SCIM: No valid availability data for consultant: " . $consultant_id);
            return [];
        }
        
        // Get dates where the consultant is available
        $available_dates = [];
        $now = new DateTime();
        $now->setTime(0, 0, 0); // Set to start of day
        
        foreach ($availability as $date => $is_available) {
            if ($is_available === true) {
                $date_obj = new DateTime($date);
                
                // Only include future dates
                if ($date_obj >= $now) {
                    // Check if consultant is already booked for this date
                    if ($consultant_manager->is_consultant_available($consultant_id, $date)) {
                        $available_dates[] = $date;
                    }
                }
            }
        }
        
        return $available_dates;
    }

    /**
     * Create the subscription plans table if it doesn't exist.
     */
    private function create_subscription_plans_table() {
        global $wpdb;
        
        $charset_collate = $wpdb->get_charset_collate();
        $table_name = $wpdb->prefix . 'scim_subscription_plans';
        
        $sql = "CREATE TABLE $table_name (
            id bigint(20) NOT NULL AUTO_INCREMENT,
            name varchar(255) NOT NULL,
            description text,
            price decimal(10,2) NOT NULL DEFAULT 0,
            billing_cycle varchar(20) NOT NULL DEFAULT 'monthly',
            features longtext,
            consultation_days int(11) NOT NULL DEFAULT 0,
            status varchar(20) NOT NULL DEFAULT 'active',
            created_at datetime NOT NULL,
            updated_at datetime NOT NULL,
            PRIMARY KEY  (id),
            KEY status (status)
        ) $charset_collate;";
        
        require_once(ABSPATH . 'wp-admin/includes/upgrade.php');
        dbDelta($sql);
    }
    
    /**
     * Add sample subscription plans.
     */
    private function add_sample_plans() {
        global $wpdb;
        
        $table_name = $wpdb->prefix . 'scim_subscription_plans';
        
        // Check if we already have plans
        $count = $wpdb->get_var("SELECT COUNT(*) FROM $table_name");
        
        if ($count > 0) {
            return; // Don't add sample plans if there are already plans
        }
        
        $current_time = current_time('mysql');
        
        // Basic plan features
        $basic_features = wp_json_encode(array(
            'consultation_days' => 3,
            'features' => array(
                'Email Support',
                'Basic Consultation',
                '3 Consulting Days per Month'
            )
        ));
        
        // Standard plan features
        $standard_features = wp_json_encode(array(
            'consultation_days' => 5,
            'features' => array(
                'Email Support',
                'Phone Support',
                'Priority Consultation',
                '5 Consulting Days per Month'
            )
        ));
        
        // Premium plan features
        $premium_features = wp_json_encode(array(
            'consultation_days' => 10,
            'features' => array(
                'Email Support',
                'Phone Support',
                'Priority Consultation',
                'Weekend Availability',
                '10 Consulting Days per Month'
            )
        ));
        
        // Insert sample plans
        $wpdb->insert(
            $table_name,
            array(
                'name' => 'Basic Plan',
                'description' => 'Basic subscription plan with essential consulting services.',
                'price' => 49.99,
                'billing_cycle' => 'monthly',
                'features' => $basic_features,
                'consultation_days' => 3,
                'status' => 'active',
                'created_at' => $current_time,
                'updated_at' => $current_time
            ),
            array('%s', '%s', '%f', '%s', '%s', '%d', '%s', '%s', '%s')
        );
        
        $wpdb->insert(
            $table_name,
            array(
                'name' => 'Standard Plan',
                'description' => 'Standard subscription plan with enhanced consulting services.',
                'price' => 99.99,
                'billing_cycle' => 'monthly',
                'features' => $standard_features,
                'consultation_days' => 5,
                'status' => 'active',
                'created_at' => $current_time,
                'updated_at' => $current_time
            ),
            array('%s', '%s', '%f', '%s', '%s', '%d', '%s', '%s', '%s')
        );
        
        $wpdb->insert(
            $table_name,
            array(
                'name' => 'Premium Plan',
                'description' => 'Premium subscription plan with comprehensive consulting services.',
                'price' => 199.99,
                'billing_cycle' => 'monthly',
                'features' => $premium_features,
                'consultation_days' => 10,
                'status' => 'active',
                'created_at' => $current_time,
                'updated_at' => $current_time
            ),
            array('%s', '%s', '%f', '%s', '%s', '%d', '%s', '%s', '%s')
        );
    }

    /**
     * Create the consulting days table if it doesn't exist.
     */
    private function create_consulting_days_table() {
        global $wpdb;
        
        $charset_collate = $wpdb->get_charset_collate();
        $table_name = $wpdb->prefix . 'scim_consulting_days';
        
        $sql = "CREATE TABLE $table_name (
            id bigint(20) NOT NULL AUTO_INCREMENT,
            user_id bigint(20) NOT NULL,
            subscription_id bigint(20) NOT NULL,
            consultant_id bigint(20) NOT NULL,
            date date NOT NULL,
            hours_used int(11) NOT NULL DEFAULT 0,
            status varchar(20) NOT NULL DEFAULT 'scheduled',
            notes text,
            created_at datetime NOT NULL,
            updated_at datetime NOT NULL,
            PRIMARY KEY  (id),
            KEY user_id (user_id),
            KEY consultant_id (consultant_id),
            KEY date (date),
            KEY status (status)
        ) $charset_collate;";
        
        require_once(ABSPATH . 'wp-admin/includes/upgrade.php');
        dbDelta($sql);
    }

    /**
     * Display remaining consultation days on the My Account page.
     *
     * @since 1.0.0
     */
    public function display_days_left_my_account() {
        if ( is_account_page() && is_user_logged_in() ) {
            $user_id = get_current_user_id();
            $subscription = $this->get_user_subscription($user_id);

            // Only display if the user has an active subscription managed by this plugin
            if ($subscription && $subscription['status'] === 'active') {
                $days_left = $this->get_user_consultation_days_left($user_id);
                
                echo '<div class="scim-myaccount-days-left woocommerce-info">';
                printf(
                    esc_html__( 'Consultation Days Remaining This Period: %d', 'subscription-consulting-im' ),
                    esc_html( $days_left )
                );
                echo '</div>';
            }
        }
    }

    /**
     * Add custom query variables.
     *
     * @since 1.1.0
     * @param array $vars The array of existing query variables.
     * @return array The modified array of query variables.
     */
    public function add_query_vars( $vars ) {
        $vars[] = 'scim_consultant_id';
        $vars[] = 'scim_consultant_name'; // Optional, mostly for nice URLs
        return $vars;
    }

    /**
     * Load the consultant template if the query variable is set.
     *
     * @since 1.1.0
     */
    public function load_consultant_template() {
        if ( get_query_var( 'scim_consultant_id' ) ) {
            // Locate template
            $template = locate_template( array(
                'subscription-consulting-im/public/single-consultant.php',
            ) );

            if ( ! $template ) {
                $template = SCIM_PLUGIN_DIR . 'templates/public/single-consultant.php';
            }

            // Ensure the template file exists before including
            if ( file_exists( $template ) ) {
                include( $template );
                exit; // Prevent default WordPress template loading
            } else {
                // Optional: Fallback or error handling if template doesn't exist
                global $wp_query;
                $wp_query->set_404();
                status_header(404);
                nocache_headers();
                include( get_query_template( '404' ) );
                exit;
            }
        }
    }
} 