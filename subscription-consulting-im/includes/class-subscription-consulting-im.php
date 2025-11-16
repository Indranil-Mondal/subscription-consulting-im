<?php
/**
 * The core plugin class.
 *
 * This is used to define internationalization, admin-specific hooks, and
 * public-facing site hooks.
 *
 * @since      1.0.0
 * @package    Subscription_Consulting_IM
 * @subpackage Subscription_Consulting_IM/includes
 */

/**
 * The core plugin class.
 *
 * This is used to define internationalization, admin-specific hooks, and
 * public-facing site hooks.
 *
 * @since      1.0.0
 * @package    Subscription_Consulting_IM
 * @subpackage Subscription_Consulting_IM/includes
 * @author     Your Name <email@example.com>
 */
class Subscription_Consulting_IM {

    /**
     * The loader that's responsible for maintaining and registering all hooks that power
     * the plugin.
     *
     * @since    1.0.0
     * @access   protected
     * @var      Subscription_Consulting_IM_Loader    $loader    Maintains and registers all hooks for the plugin.
     */
    protected $loader;

    /**
     * The unique identifier of this plugin.
     *
     * @since    1.0.0
     * @access   protected
     * @var      string    $plugin_name    The string used to uniquely identify this plugin.
     */
    protected $plugin_name;

    /**
     * The current version of the plugin.
     *
     * @since    1.0.0
     * @access   protected
     * @var      string    $version    The current version of the plugin.
     */
    protected $version;

    /**
     * Store the single instance of the public class.
     *
     * @since NEXT_VERSION
     * @access private
     * @var Subscription_Consulting_IM_Public $plugin_public The public class instance.
     */
    private $plugin_public;

    /**
     * The license manager instance.
     *
     * @since NEXT_VERSION
     * @access protected
     * @var Subscription_Consulting_IM_License_Manager $license_manager Handles license activation.
     */
    protected $license_manager;

    /**
     * Define the core functionality of the plugin.
     *
     * Set the plugin name and the plugin version that can be used throughout the plugin.
     * Load the dependencies, define the locale, and set the hooks for the admin area and
     * the public-facing side of the site.
     *
     * @since    1.0.0
     */
    public function __construct() {
        // Define version first
        if ( defined( 'SCIM_VERSION' ) ) { // Assuming SCIM_VERSION is the correct constant
            $this->version = SCIM_VERSION;
        } else {
            $this->version = '1.0.0';
        }
        $this->plugin_name = 'subscription-consulting-im';

        $this->load_dependencies();
        
        // Instantiate License Manager first
        $this->license_manager = new Subscription_Consulting_IM_License_Manager();

        // Instantiate the public class *after* dependencies are loaded and store it
        $this->plugin_public = new Subscription_Consulting_IM_Public( $this->get_plugin_name(), $this->get_version() );

        $this->set_locale(); // Set locale can happen after public class instantiation
        $this->define_admin_hooks();
        $this->define_public_hooks();

        // Defer WooCommerce hook registration until plugins are loaded
        $this->loader->add_action( 'plugins_loaded', $this, 'initialize_woocommerce_integration' );
    }

    /**
     * Load the required dependencies for this plugin.
     *
     * Include the following files that make up the plugin:
     *
     * - Subscription_Consulting_IM_Loader. Orchestrates the hooks of the plugin.
     * - Subscription_Consulting_IM_i18n. Defines internationalization functionality.
     * - Subscription_Consulting_IM_Admin. Defines all hooks for the admin area.
     * - Subscription_Consulting_IM_Public. Defines all hooks for the public side of the site.
     * - Subscription_Consulting_IM_WooCommerce. Defines all hooks for WooCommerce integration.
     * - Subscription_Consulting_IM_Subscription_Manager. Defines all hooks for subscription management.
     * - Subscription_Consulting_IM_Consultant_Manager. Defines all hooks for consultant management.
     * - Subscription_Consulting_IM_Consulting_Days_Manager. Defines all hooks for consulting days allocation.
     * - Subscription_Consulting_IM_Settings. Defines all hooks for settings management.
     *
     * Create an instance of the loader which will be used to register the hooks
     * with WordPress.
     *
     * @since    1.0.0
     * @access   private
     */
    private function load_dependencies() {

        /**
         * The class responsible for license management.
         *
         * @since    NEXT_VERSION
         */
        require_once SCIM_PLUGIN_DIR . 'includes/class-scim-license-manager.php';

        /**
         * The class responsible for orchestrating the actions and filters of the
         * core plugin.
         */
        require_once SCIM_PLUGIN_DIR . 'includes/class-scim-loader.php';

        /**
         * The class responsible for defining internationalization functionality
         * of the plugin.
         */
        require_once SCIM_PLUGIN_DIR . 'includes/class-scim-i18n.php';

        /**
         * The class responsible for defining all actions that occur in the admin area.
         */
        require_once SCIM_PLUGIN_DIR . 'includes/admin/class-scim-admin.php';

        /**
         * The class responsible for defining all actions that occur in the public-facing
         * side of the site.
         */
        require_once SCIM_PLUGIN_DIR . 'includes/public/class-scim-public.php';

        /**
         * The class responsible for defining all actions related to WooCommerce integration.
         */
        require_once SCIM_PLUGIN_DIR . 'includes/woocommerce/class-scim-woocommerce.php';

        /**
         * The class responsible for subscription management.
         */
        require_once SCIM_PLUGIN_DIR . 'includes/class-scim-subscription-manager.php';

        /**
         * The class responsible for consultant management.
         */
        require_once SCIM_PLUGIN_DIR . 'includes/class-scim-consultant-manager.php';

        /**
         * The class responsible for consulting days allocation.
         */
        require_once SCIM_PLUGIN_DIR . 'includes/class-scim-consulting-days-manager.php';

        /**
         * The class responsible for settings management.
         */
        require_once SCIM_PLUGIN_DIR . 'includes/class-scim-settings.php';

        $this->loader = new Subscription_Consulting_IM_Loader();
    }

    /**
     * Define the locale for this plugin for internationalization.
     *
     * Uses the Subscription_Consulting_IM_i18n class in order to set the domain and to register the hook
     * with WordPress.
     *
     * @since    1.0.0
     * @access   private
     */
    private function set_locale() {
        $plugin_i18n = new Subscription_Consulting_IM_i18n();

        $this->loader->add_action( 'plugins_loaded', $plugin_i18n, 'load_plugin_textdomain' );
    }

    /**
     * Register all of the hooks related to the admin area functionality
     * of the plugin.
     *
     * @since    1.0.0
     * @access   private
     */
    private function define_admin_hooks() {
        $plugin_admin = new Subscription_Consulting_IM_Admin( $this->get_plugin_name(), $this->get_version() );
        
        // Always load hooks required for license page and notices
        $this->loader->add_action( 'admin_menu', $plugin_admin, 'add_admin_menu' );
        $this->loader->add_action( 'admin_notices', $plugin_admin, 'display_license_notice' ); // Need to create this method
        $this->loader->add_action( 'admin_post_scim_activate_license', $plugin_admin, 'handle_activate_license' );
        $this->loader->add_action( 'admin_post_scim_deactivate_license', $plugin_admin, 'handle_deactivate_license' );

        // Conditionally load other admin hooks only if license is active
        if ( !$this->license_manager->is_active() ) {
            return; // Stop here if not active
        }

        $subscription_manager = new Subscription_Consulting_IM_Subscription_Manager();
        $consultant_manager = new Subscription_Consulting_IM_Consultant_Manager();
        $consulting_days_manager = new Subscription_Consulting_IM_Consulting_Days_Manager();

        $this->loader->add_action( 'admin_enqueue_scripts', $plugin_admin, 'enqueue_styles' );
        $this->loader->add_action( 'admin_enqueue_scripts', $plugin_admin, 'enqueue_scripts' );
        
        // Register AJAX actions for admin
        $this->loader->add_action( 'wp_ajax_scim_check_user_subscription', $plugin_admin, 'ajax_check_user_subscription' );
        
        // Register admin post actions for subscriptions
        $this->loader->add_action( 'admin_post_scim_add_subscription', $subscription_manager, 'add_subscription' );
        $this->loader->add_action( 'admin_post_scim_update_subscription', $subscription_manager, 'update_subscription' );
        $this->loader->add_action( 'admin_post_scim_delete_subscription', $subscription_manager, 'delete_subscription' );
        
        // Register admin post actions for subscription plans
        $this->loader->add_action( 'admin_post_scim_add_subscription_plan', $subscription_manager, 'add_subscription_plan' );
        $this->loader->add_action( 'admin_post_scim_update_subscription_plan', $subscription_manager, 'update_subscription_plan' );
        $this->loader->add_action( 'admin_post_scim_delete_subscription_plan', $subscription_manager, 'delete_subscription_plan' );
        
        // Register admin post actions for consultants
        $this->loader->add_action( 'admin_post_scim_add_consultant', $consultant_manager, 'add_consultant' );
        $this->loader->add_action( 'admin_post_scim_update_consultant', $consultant_manager, 'update_consultant' );
        $this->loader->add_action( 'admin_post_scim_delete_consultant', $consultant_manager, 'delete_consultant' );
        
        // Register admin post actions for consultant categories
        $this->loader->add_action( 'admin_post_scim_add_consultant_category', $consultant_manager, 'add_consultant_category' );
        $this->loader->add_action( 'admin_post_scim_update_consultant_category', $consultant_manager, 'update_consultant_category' );
        $this->loader->add_action( 'admin_post_scim_delete_consultant_category', $consultant_manager, 'delete_consultant_category' );
        
        // Register admin post actions for consulting days
        $this->loader->add_action( 'admin_post_scim_add_consulting_day', $consulting_days_manager, 'add_consulting_day' );
        $this->loader->add_action( 'admin_post_scim_update_consulting_day', $consulting_days_manager, 'update_consulting_day' );
        $this->loader->add_action( 'admin_post_scim_delete_consulting_day', $consulting_days_manager, 'delete_consulting_day' );
        
        // Register admin post actions for booking management
        $this->loader->add_action( 'admin_post_scim_update_booking_status', $plugin_admin, 'update_booking_status' );
        $this->loader->add_action( 'admin_post_scim_reschedule_booking', $plugin_admin, 'reschedule_booking' );
        
        // Register update database action
        $this->loader->add_action( 'admin_post_scim_update_db', $plugin_admin, 'update_database' );

        // Hook the daily subscription check action to its handler
        $this->loader->add_action( 'scim_daily_subscription_check', $subscription_manager, 'check_expiring_subscriptions' );
    }

    /**
     * Register all of the hooks related to the public-facing functionality
     * of the plugin.
     *
     * @since    1.0.0
     * @access   private
     */
    private function define_public_hooks() {
        // Conditionally load public hooks only if license is active
        if ( !$this->license_manager->is_active() ) {
            return; // Stop here if not active
        }

        // Instantiate managers needed in this scope
        $subscription_manager = new Subscription_Consulting_IM_Subscription_Manager();
        $consultant_manager = new Subscription_Consulting_IM_Consultant_Manager();
        $consulting_days_manager = new Subscription_Consulting_IM_Consulting_Days_Manager();

        // Get the public instance created in the constructor
        $plugin_public_instance = $this->get_public_instance(); 

        // Basic check if the instance is valid - error if constructor failed somehow
        if ( !is_object($plugin_public_instance) ) {
            error_log('[SCIM CRITICAL ERROR] Public instance is not a valid object in define_public_hooks!');
            return; 
        }

        // Enqueue styles and scripts
        $this->loader->add_action( 'wp_enqueue_scripts', $plugin_public_instance, 'enqueue_styles' );
        $this->loader->add_action( 'wp_enqueue_scripts', $plugin_public_instance, 'enqueue_scripts' );
        
        // Shortcodes, Rewrites, Template Redirect (hooked to init or template_redirect)
        $this->loader->add_action( 'init', $plugin_public_instance, 'register_shortcodes_public' );
        $this->loader->add_action( 'init', $plugin_public_instance, 'register_rewrites_public' ); 
        // template_redirect hook is added inside register_rewrites_public
        
        // Public AJAX handlers (hooked to wp_ajax_...)
        // Note: register_ajax_public in $plugin_public hooks its *own* handlers
        // We call it here just to trigger those internal add_action calls if needed
        // $this->loader->add_action( 'init', $plugin_public, 'register_ajax_public' ); // No - AJAX hooks should be added directly below
        
        // Get Available Dates AJAX (Handled by Subscription_Consulting_IM_Public)
        $this->loader->add_action( 'wp_ajax_scim_get_consultant_available_dates', $plugin_public_instance, 'ajax_get_consultant_available_dates' );
        $this->loader->add_action( 'wp_ajax_nopriv_scim_get_consultant_available_dates', $plugin_public_instance, 'ajax_get_consultant_available_dates' );

        // Other AJAX handlers (pointing to specific managers)
        $this->loader->add_action( 'wp_ajax_scim_get_consultants', $consultant_manager, 'ajax_get_consultants' );
        $this->loader->add_action( 'wp_ajax_nopriv_scim_get_consultants', $consultant_manager, 'ajax_get_consultants' );
        
        $this->loader->add_action( 'wp_ajax_scim_get_subscription_details', $subscription_manager, 'ajax_get_subscription_details' );
        
        // Display days left on My Account page
        $this->loader->add_action( 'woocommerce_after_my_account', $plugin_public_instance, 'display_days_left_my_account' );

        // Filter AJAX Handlers (REMOVED - Using page reload)
        // $this->loader->add_action( 'wp_ajax_scim_filter_consultants', $plugin_public_instance, 'scim_filter_consultants_ajax_handler' ); 
		// $this->loader->add_action( 'wp_ajax_nopriv_scim_filter_consultants', $plugin_public_instance, 'scim_filter_consultants_ajax_handler' ); 

		// Booking AJAX Handlers
		// Instantiated earlier: $consulting_days_manager = new Subscription_Consulting_IM_Consulting_Days_Manager();
        $this->loader->add_action( 'wp_ajax_scim_book_consultation', $consulting_days_manager, 'ajax_book_consultant' );
        $this->loader->add_action( 'wp_ajax_nopriv_scim_book_consultation', $consulting_days_manager, 'ajax_book_consultant' );
    }

    /**
     * Initialize WooCommerce integration hooks.
     * Moved from define_woocommerce_hooks to be hooked to plugins_loaded.
     *
     * @since    NEXT_VERSION
     */
    public function initialize_woocommerce_integration() {
        // Conditionally load WC hooks only if license is active
        if ( !$this->license_manager->is_active() ) {
            return; // Stop here if not active
        }

        // Ensure WooCommerce is active before proceeding
        if (!class_exists('WooCommerce')) {
            return;
        }

        // Instantiate necessary classes directly here
        // Note: $this->loader is NOT used for hooks within this method
        $woocommerce_integration = new Subscription_Consulting_IM_WooCommerce( $this->get_plugin_name(), $this->get_version() );
        $subscription_manager = new Subscription_Consulting_IM_Subscription_Manager(); 

        // Check if WC Subscriptions is active *now* (after plugins_loaded)
        $is_wc_subscriptions_active = class_exists('WC_Subscriptions');

        if ( !$is_wc_subscriptions_active ) {
            // --- Hooks for when WC Subscriptions is NOT active ---
            error_log("[SCIM Info] WC Subscriptions not active. Using manual order processing.");

            // Use standard WordPress add_action
            add_action( 'woocommerce_checkout_order_processed', array( $woocommerce_integration, 'process_subscription_order'), 10, 3 ); 
            add_action( 'woocommerce_order_status_completed', array( $woocommerce_integration, 'activate_subscription_on_order_complete' ) );
            add_action( 'woocommerce_order_status_cancelled', array( $woocommerce_integration, 'cancel_subscription_on_order_cancel' ) );
            add_action( 'woocommerce_order_status_refunded', array( $woocommerce_integration, 'cancel_subscription_on_order_refund' ) );

        } else {
            // --- Hooks for when WC Subscriptions IS active ---
            error_log("[SCIM Info] WC Subscriptions is active. Using WC Subscriptions hooks.");

            // Use standard WordPress add_action, pointing to the correct object and methods
            add_action( 'woocommerce_subscription_status_updated', array( $woocommerce_integration, 'handle_woocommerce_subscription_status_change'), 10, 3 );
            add_action( 'woocommerce_checkout_subscription_created', array( $woocommerce_integration, 'handle_wc_subscription_created'), 10, 3 );
        }

        // --- Hooks that run REGARDLESS of WC Subscriptions --- 

        // Add SCIM Plan ID field to products - Use standard WP hooks
        add_action( 'woocommerce_product_options_general_product_data', array( $woocommerce_integration, 'add_scim_plan_id_product_field') );
        add_action( 'woocommerce_process_product_meta_subscription', array( $woocommerce_integration, 'save_scim_plan_id_product_field') ); 
        add_action( 'woocommerce_process_product_meta_simple', array( $woocommerce_integration, 'save_scim_plan_id_product_field') ); 
        add_action( 'woocommerce_variation_options_pricing', array( $woocommerce_integration, 'add_scim_plan_id_variation_field'), 10, 3 );
        add_action( 'woocommerce_save_product_variation', array( $woocommerce_integration, 'save_scim_plan_id_variation_field'), 10, 2 );

        // My Account Integration - Use standard WP hooks
        add_filter( 'woocommerce_account_menu_items', array( $woocommerce_integration, 'add_subscription_account_menu_item') );
        add_action( 'init', array( $woocommerce_integration, 'add_subscription_endpoint') );
        add_action( 'woocommerce_account_consulting-details_endpoint', array( $woocommerce_integration, 'subscription_account_content') );
    }

    /**
     * Run the loader to execute all of the hooks with WordPress.
     *
     * @since    1.0.0
     */
    public function run() {
        $this->loader->run();
        
        // Schedule events if not already scheduled
        if ( ! wp_next_scheduled( 'scim_daily_subscription_check' ) ) {
            wp_schedule_event( time(), 'daily', 'scim_daily_subscription_check' );
        }
        
        if ( ! wp_next_scheduled( 'scim_monthly_days_reset' ) ) {
            // Schedule for first day of each month
            $next_month = strtotime( 'first day of next month midnight' );
            wp_schedule_event( $next_month, 'monthly', 'scim_monthly_days_reset' );
        }
    }

    /**
     * The name of the plugin used to uniquely identify it within the context of
     * WordPress and to define internationalization functionality.
     *
     * @since     1.0.0
     * @return    string    The name of the plugin.
     */
    public function get_plugin_name() {
        return $this->plugin_name;
    }

    /**
     * The reference to the class that orchestrates the hooks with the plugin.
     *
     * @since     1.0.0
     * @return    Subscription_Consulting_IM_Loader    Orchestrates the hooks of the plugin.
     */
    public function get_loader() {
        return $this->loader;
    }

    /**
     * Retrieve the version number of the plugin.
     *
     * @since     1.0.0
     * @return    string    The version number of the plugin.
     */
    public function get_version() {
        return $this->version;
    }

    /**
     * Getter for the public class instance.
     *
     * @since NEXT_VERSION
     * @return Subscription_Consulting_IM_Public|null The public class instance or null if not set.
     */
    public function get_public_instance() {
        return $this->plugin_public;
    }
} 