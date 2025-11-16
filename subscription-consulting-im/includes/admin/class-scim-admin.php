<?php
/**
 * The admin-specific functionality of the plugin.
 *
 * @link       https://example.com
 * @since      1.0.0
 *
 * @package    Subscription_Consulting_IM
 * @subpackage Subscription_Consulting_IM/admin
 */

/**
 * The admin-specific functionality of the plugin.
 *
 * Defines the plugin name, version, and two examples hooks for how to
 * enqueue the admin-specific stylesheet and JavaScript.
 *
 * @package    Subscription_Consulting_IM
 * @subpackage Subscription_Consulting_IM/admin
 * @author     Your Name <email@example.com>
 */
class Subscription_Consulting_IM_Admin {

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
     * @param    string    $plugin_name       The name of this plugin.
     * @param    string    $version           The version of this plugin.
     */
    public function __construct( $plugin_name, $version ) {
        $this->plugin_name = $plugin_name;
        $this->version = $version;

        // Hook to insert shortcodes when settings are saved
        add_action( 'updated_option', array( $this, 'maybe_insert_shortcode' ), 10, 3 );
    }

    /**
     * Register the stylesheets for the admin area.
     *
     * @since    1.0.0
     */
    public function enqueue_styles() {
        wp_enqueue_style( $this->plugin_name, plugin_dir_url( __FILE__ ) . '../../assets/css/scim-admin.css', array(), $this->version, 'all' );
    }

    /**
     * Register the JavaScript for the admin area.
     *
     * @since    1.0.0
     */
    public function enqueue_scripts( $hook_suffix ) {
        // Always enqueue the main admin script
        wp_enqueue_script( $this->plugin_name, plugin_dir_url( __FILE__ ) . '../../assets/js/scim-admin.js', array( 'jquery' ), $this->version, false );

        // Localize the script with data for AJAX
        wp_localize_script( $this->plugin_name, 'scim_admin_ajax', array(
            'ajax_url' => admin_url( 'admin-ajax.php' ),
            'nonce' => wp_create_nonce( 'scim_admin_nonce' ),
            // Add translations if needed for admin JS
            'i18n' => [
                'upload_image_title' => __( 'Select or Upload Image', 'subscription-consulting-im' ),
                'use_this_image' => __( 'Use this image', 'subscription-consulting-im' ),
                'upload_file_title' => __( 'Select or Upload File', 'subscription-consulting-im' ),
                'use_this_file' => __( 'Use this file', 'subscription-consulting-im' ),
            ]
        ) );

        // Conditionally load media uploader scripts
        // Check if we are on a page related to 'scim-consultants'
        // The hook_suffix for add_submenu_page is typically 'toplevel_page_{parent_slug}' or '{parent_slug}_page_{sub_slug}'
        // Find the exact hook suffix by inspecting the page source or logging $hook_suffix
        // Assuming the main menu page slug is 'subscription-consulting-im' and sub slug is 'scim-consultants'
        // The expected hook might be 'subscription-consulting_page_scim-consultants' or similar.
        // A more robust check looks at the $_GET['page'] parameter.
        $current_page = isset($_GET['page']) ? $_GET['page'] : '';
        $current_action = isset($_GET['action']) ? $_GET['action'] : '';

        if ($current_page === 'scim-consultants' && ($current_action === 'add' || $current_action === 'edit')) {
             error_log('SCIM: Enqueuing media scripts for consultants edit/add page.'); // Debug log
            wp_enqueue_media();
        }
    }

    /**
     * Add menu items to the admin menu.
     *
     * @since    1.0.0
     */
    public function add_admin_menu() {
        // Main menu item
        add_menu_page(
            __( 'Subscription Consulting', 'subscription-consulting-im' ),
            __( 'Subscription Consulting', 'subscription-consulting-im' ),
            'manage_options',
            'subscription-consulting-im',
            array( $this, 'display_dashboard_page' ),
            'dashicons-calendar-alt',
            30
        );

        // Dashboard submenu
        add_submenu_page(
            'subscription-consulting-im',
            __( 'Dashboard', 'subscription-consulting-im' ),
            __( 'Dashboard', 'subscription-consulting-im' ),
            'manage_options',
            'subscription-consulting-im',
            array( $this, 'display_dashboard_page' )
        );

        // Subscriptions submenu
        add_submenu_page(
            'subscription-consulting-im',
            __( 'Subscriptions', 'subscription-consulting-im' ),
            __( 'Subscriptions', 'subscription-consulting-im' ),
            'manage_options',
            'scim-subscriptions',
            array( $this, 'display_subscriptions_page' )
        );

        // Subscription Plans submenu
        add_submenu_page(
            'subscription-consulting-im',
            __( 'Subscription Plans', 'subscription-consulting-im' ),
            __( 'Subscription Plans', 'subscription-consulting-im' ),
            'manage_options',
            'scim-subscription-plans',
            array( $this, 'display_subscription_plans_page' )
        );

        // Consultants submenu
        add_submenu_page(
            'subscription-consulting-im',
            __( 'Consultants', 'subscription-consulting-im' ),
            __( 'Consultants', 'subscription-consulting-im' ),
            'manage_options',
            'scim-consultants',
            array( $this, 'display_consultants_page' )
        );

        // Consultant Categories submenu
        add_submenu_page(
            'subscription-consulting-im',
            __( 'Consultant Categories', 'subscription-consulting-im' ),
            __( 'Consultant Categories', 'subscription-consulting-im' ),
            'manage_options',
            'scim-consultant-categories',
            array( $this, 'display_consultant_categories_page' )
        );

        // Consulting Days submenu
        add_submenu_page(
            'subscription-consulting-im',
            __( 'Consulting Days', 'subscription-consulting-im' ),
            __( 'Consulting Days', 'subscription-consulting-im' ),
            'manage_options',
            'scim-consulting-days',
            array( $this, 'display_consulting_days_page' )
        );

        // Reports submenu
        add_submenu_page(
            'subscription-consulting-im',
            __( 'Reports', 'subscription-consulting-im' ),
            __( 'Reports', 'subscription-consulting-im' ),
            'manage_options',
            'scim-reports',
            array( $this, 'display_reports_page' )
        );

        // Settings submenu
        add_submenu_page(
            'subscription-consulting-im',
            __( 'Settings', 'subscription-consulting-im' ),
            __( 'Settings', 'subscription-consulting-im' ),
            'manage_options',
            'scim-settings',
            array( $this, 'display_settings_page' )
        );

        // License submenu
        add_submenu_page(
            'subscription-consulting-im', // Parent slug
            __( 'License', 'subscription-consulting-im' ), // Page title
            __( 'License', 'subscription-consulting-im' ), // Menu title
            'manage_options', // Capability
            'scim-license', // Menu slug
            array( $this, 'display_license_page' ) // Callback function
        );
    }

    /**
     * Display the dashboard page.
     *
     * @since    1.0.0
     */
    public function display_dashboard_page() {
        include_once SCIM_PLUGIN_DIR . 'templates/admin/dashboard.php';
    }

    /**
     * Display the subscriptions page.
     *
     * @since    1.0.0
     */
    public function display_subscriptions_page() {
        include_once SCIM_PLUGIN_DIR . 'templates/admin/subscriptions.php';
    }

    /**
     * Display the subscription plans admin page
     */
    public function display_subscription_plans_page() {
        include_once SCIM_PLUGIN_DIR . 'templates/admin/subscription-plans.php';
    }

    /**
     * Display the consultants page.
     *
     * @since    1.0.0
     */
    public function display_consultants_page() {
        include_once SCIM_PLUGIN_DIR . 'templates/admin/consultants.php';
    }

    /**
     * Display the consultant categories page.
     *
     * @since    1.0.0
     */
    public function display_consultant_categories_page() {
        include_once SCIM_PLUGIN_DIR . 'templates/admin/consultant-categories.php';
    }

    /**
     * Display the consulting days page.
     *
     * @since    1.0.0
     */
    public function display_consulting_days_page() {
        include_once SCIM_PLUGIN_DIR . 'templates/admin/consulting-days.php';
        
        // Also include bookings on the consulting days admin page
        // $this->include_bookings_in_consulting_days(); // Commented out to remove the redundant table
    }
    
    /**
     * Include bookings data on the consulting days page.
     */
    private function include_bookings_in_consulting_days() {
        global $wpdb;
        
        // Get bookings from scim_bookings table
        $bookings_table = $wpdb->prefix . 'scim_bookings';
        $consultants_table = $wpdb->prefix . 'scim_consultants';
        
        // Check if bookings table exists
        $bookings_table_exists = $wpdb->get_var( "SHOW TABLES LIKE '$bookings_table'" ) === $bookings_table;
        
        if (!$bookings_table_exists) {
            echo '<div class="wrap">';
            echo '<h2>' . esc_html__('Recent Bookings', 'subscription-consulting-im') . '</h2>';
            echo '<div class="notice notice-warning"><p>' . esc_html__('Bookings table does not exist yet. It will be created when the first booking is made.', 'subscription-consulting-im') . '</p></div>';
            echo '</div>';
            return;
        }
        
        // Apply filters if provided
        $where_clauses = array();
        $query_args = array();
        
        if (isset($_GET['status']) && !empty($_GET['status'])) {
            $where_clauses[] = 'b.status = %s';
            $query_args[] = sanitize_text_field($_GET['status']);
        }
        
        if (isset($_GET['date_from']) && !empty($_GET['date_from'])) {
            $where_clauses[] = 'b.booking_date >= %s';
            $query_args[] = sanitize_text_field($_GET['date_from']);
        }
        
        if (isset($_GET['date_to']) && !empty($_GET['date_to'])) {
            $where_clauses[] = 'b.booking_date <= %s';
            $query_args[] = sanitize_text_field($_GET['date_to']);
        }
        
        $where_sql = '';
        if (!empty($where_clauses)) {
            $where_sql = ' WHERE ' . implode(' AND ', $where_clauses);
        }
        
        // Build SQL query
        $sql = "SELECT b.*, c.name as consultant_name, u.display_name as user_name  
                FROM $bookings_table b
                LEFT JOIN $consultants_table c ON b.consultant_id = c.id
                LEFT JOIN {$wpdb->users} u ON b.user_id = u.ID
                $where_sql
                ORDER BY b.booking_date DESC, b.created_at DESC
                LIMIT 50";
                
        if (!empty($query_args)) {
            $bookings = $wpdb->get_results($wpdb->prepare($sql, $query_args), ARRAY_A);
        } else {
            $bookings = $wpdb->get_results($sql, ARRAY_A);
        }
        
        // Output bookings section
        echo '<div class="wrap scim-admin-section">';
        echo '<h2>' . esc_html__('Recent Bookings', 'subscription-consulting-im') . '</h2>';
        
        // Add filter form
        echo '<div class="scim-admin-filters">';
        echo '<form method="get" action="">';
        echo '<input type="hidden" name="page" value="scim-consulting-days">';
        
        echo '<div class="scim-admin-filter-row">';
        echo '<label for="scim-filter-status">' . esc_html__('Status:', 'subscription-consulting-im') . '</label>';
        echo '<select name="status" id="scim-filter-status">';
        echo '<option value="">' . esc_html__('All Statuses', 'subscription-consulting-im') . '</option>';
        echo '<option value="pending" ' . selected(isset($_GET['status']) && $_GET['status'] === 'pending', true, false) . '>' . esc_html__('Pending', 'subscription-consulting-im') . '</option>';
        echo '<option value="confirmed" ' . selected(isset($_GET['status']) && $_GET['status'] === 'confirmed', true, false) . '>' . esc_html__('Confirmed', 'subscription-consulting-im') . '</option>';
        echo '<option value="completed" ' . selected(isset($_GET['status']) && $_GET['status'] === 'completed', true, false) . '>' . esc_html__('Completed', 'subscription-consulting-im') . '</option>';
        echo '<option value="cancelled" ' . selected(isset($_GET['status']) && $_GET['status'] === 'cancelled', true, false) . '>' . esc_html__('Cancelled', 'subscription-consulting-im') . '</option>';
        echo '</select>';
        
        echo '<label for="scim-filter-date-from">' . esc_html__('From:', 'subscription-consulting-im') . '</label>';
        echo '<input type="date" name="date_from" id="scim-filter-date-from" value="' . (isset($_GET['date_from']) ? esc_attr($_GET['date_from']) : '') . '">';
        
        echo '<label for="scim-filter-date-to">' . esc_html__('To:', 'subscription-consulting-im') . '</label>';
        echo '<input type="date" name="date_to" id="scim-filter-date-to" value="' . (isset($_GET['date_to']) ? esc_attr($_GET['date_to']) : '') . '">';
        
        echo '<input type="submit" class="button" value="' . esc_attr__('Filter', 'subscription-consulting-im') . '">';
        
        if (isset($_GET['status']) || isset($_GET['date_from']) || isset($_GET['date_to'])) {
            echo '<a href="' . esc_url(admin_url('admin.php?page=scim-consulting-days')) . '" class="button">' . esc_html__('Reset', 'subscription-consulting-im') . '</a>';
        }
        
        echo '</div>';
        echo '</form>';
        echo '</div>';
        
        if (!empty($bookings)) {
            echo '<table class="wp-list-table widefat fixed striped">';
            echo '<thead><tr>';
            echo '<th>' . esc_html__('ID', 'subscription-consulting-im') . '</th>';
            echo '<th>' . esc_html__('User', 'subscription-consulting-im') . '</th>';
            echo '<th>' . esc_html__('Consultant', 'subscription-consulting-im') . '</th>';
            echo '<th>' . esc_html__('Date', 'subscription-consulting-im') . '</th>';
            echo '<th>' . esc_html__('Status', 'subscription-consulting-im') . '</th>';
            echo '<th>' . esc_html__('Message', 'subscription-consulting-im') . '</th>';
            echo '<th>' . esc_html__('Created', 'subscription-consulting-im') . '</th>';
            echo '<th>' . esc_html__('Actions', 'subscription-consulting-im') . '</th>';
            echo '</tr></thead><tbody>';
            
            foreach ($bookings as $booking) {
                echo '<tr>';
                echo '<td>' . esc_html($booking['id']) . '</td>';
                
                // User column with ID
                echo '<td>';
                echo esc_html($booking['user_name'] ?? __('Unknown', 'subscription-consulting-im'));
                if (!empty($booking['user_id'])) {
                    echo ' (ID: ' . esc_html($booking['user_id']) . ')';
                }
                echo '</td>';
                
                echo '<td>' . esc_html($booking['consultant_name'] ?? __('Unknown', 'subscription-consulting-im')) . '</td>';
                echo '<td>' . esc_html(date('Y-m-d', strtotime($booking['booking_date']))) . '</td>';
                echo '<td><span class="scim-status scim-status-' . esc_attr($booking['status']) . '">' . esc_html(ucfirst($booking['status'])) . '</span></td>';
                echo '<td>' . esc_html(substr($booking['message'] ?? '', 0, 50) . (strlen($booking['message'] ?? '') > 50 ? '...' : '')) . '</td>';
                echo '<td>' . esc_html(date('Y-m-d H:i', strtotime($booking['created_at']))) . '</td>';
                
                // Actions column with forms for AJAX-less operation
                echo '<td class="scim-actions">';
                
                // Only show Approve button for pending bookings
                if ($booking['status'] === 'pending') {
                    echo '<form method="post" action="' . esc_url(admin_url('admin-post.php')) . '" style="display:inline;">';
                    echo '<input type="hidden" name="action" value="scim_update_booking_status">';
                    echo '<input type="hidden" name="booking_id" value="' . esc_attr($booking['id']) . '">';
                    echo '<input type="hidden" name="status" value="confirmed">';
                    wp_nonce_field('scim_admin_nonce', 'scim_admin_nonce');
                    echo '<button type="submit" class="button button-primary button-small">' . esc_html__('Approve', 'subscription-consulting-im') . '</button>';
                    echo '</form> ';
                }
                
                // Show reschedule form for all bookings except cancelled
                if ($booking['status'] !== 'cancelled') {
                    echo '<form method="post" action="' . esc_url(admin_url('admin-post.php')) . '" style="display:inline;" class="scim-reschedule-form">';
                    echo '<input type="hidden" name="action" value="scim_reschedule_booking">';
                    echo '<input type="hidden" name="booking_id" value="' . esc_attr($booking['id']) . '">';
                    wp_nonce_field('scim_admin_nonce', 'scim_admin_nonce');
                    echo '<input type="date" name="new_date" class="scim-new-date" style="display:none;">';
                    echo '<button type="button" class="button button-small scim-reschedule-button">' . esc_html__('Reschedule', 'subscription-consulting-im') . '</button>';
                    echo '<button type="submit" class="button button-primary button-small scim-confirm-reschedule" style="display:none;">' . esc_html__('Confirm', 'subscription-consulting-im') . '</button>';
                    echo '<button type="button" class="button button-small scim-cancel-reschedule" style="display:none;">' . esc_html__('Cancel', 'subscription-consulting-im') . '</button>';
                    echo '</form> ';
                }
                
                // Show cancel button for all bookings except cancelled
                if ($booking['status'] !== 'cancelled') {
                    echo '<form method="post" action="' . esc_url(admin_url('admin-post.php')) . '" style="display:inline;">';
                    echo '<input type="hidden" name="action" value="scim_update_booking_status">';
                    echo '<input type="hidden" name="booking_id" value="' . esc_attr($booking['id']) . '">';
                    echo '<input type="hidden" name="status" value="cancelled">';
                    wp_nonce_field('scim_admin_nonce', 'scim_admin_nonce');
                    echo '<button type="submit" class="button button-small">' . esc_html__('Cancel', 'subscription-consulting-im') . '</button>';
                    echo '</form>';
                }
                
                echo '</td>';
                echo '</tr>';
            }
            
            echo '</tbody></table>';
            
            // Add JavaScript for reschedule buttons
            echo '<script>
                jQuery(document).ready(function($) {
                    $(".scim-reschedule-button").click(function() {
                        var form = $(this).closest("form");
                        form.find(".scim-new-date").show();
                        form.find(".scim-confirm-reschedule").show();
                        form.find(".scim-cancel-reschedule").show();
                        $(this).hide();
                    });
                    
                    $(".scim-cancel-reschedule").click(function() {
                        var form = $(this).closest("form");
                        form.find(".scim-new-date").hide().val("");
                        form.find(".scim-confirm-reschedule").hide();
                        form.find(".scim-cancel-reschedule").hide();
                        form.find(".scim-reschedule-button").show();
                    });
                    
                    $(".scim-reschedule-form").submit(function(e) {
                        var newDate = $(this).find(".scim-new-date").val();
                        if (!newDate) {
                            e.preventDefault();
                            alert("Please select a new date");
                            return false;
                        }
                        return true;
                    });
                });
            </script>';
            
        } else {
            echo '<div class="notice notice-info"><p>' . esc_html__('No bookings found.', 'subscription-consulting-im') . '</p></div>';
        }
        
        echo '</div>';
        
        echo '<style>
            .scim-admin-container {
                margin-top: 20px;
            }
            .scim-admin-section {
                margin-bottom: 30px;
                background: #fff;
                padding: 15px;
                border-radius: 3px;
                box-shadow: 0 1px 1px rgba(0,0,0,0.04);
            }
            .scim-admin-filters {
                margin-bottom: 20px;
                background: #fff;
                padding: 15px;
                border-radius: 3px;
                box-shadow: 0 1px 1px rgba(0,0,0,0.04);
            }
            .scim-admin-filter-row {
                display: flex;
                align-items: center;
                flex-wrap: wrap;
                gap: 10px;
            }
            .scim-admin-filter-row label {
                margin-right: 5px;
            }
            .scim-status {
                display: inline-block;
                padding: 3px 8px;
                border-radius: 3px;
                font-size: 12px;
                font-weight: bold;
                text-transform: uppercase;
            }
            .scim-status-pending {
                background-color: #f8d7da;
                color: #721c24;
            }
            .scim-status-confirmed {
                background-color: #d4edda;
                color: #155724;
            }
            .scim-status-completed {
                background-color: #d1ecf1;
                color: #0c5460;
            }
            .scim-status-cancelled {
                background-color: #e2e3e5;
                color: #383d41;
            }
            .scim-actions {
                white-space: nowrap;
            }
            .scim-actions form {
                margin: 3px 0;
            }
        </style>';
    }

    /**
     * Display the reports page.
     *
     * @since    1.0.0
     */
    public function display_reports_page() {
        include_once SCIM_PLUGIN_DIR . 'templates/admin/reports.php';
    }

    /**
     * Display the settings page.
     *
     * @since    1.0.0
     */
    public function display_settings_page() {
        include_once SCIM_PLUGIN_DIR . 'templates/admin/settings.php';
    }

    /**
     * Display the license page.
     *
     * @since    1.0.0
     */
    public function display_license_page() {
        require_once SCIM_PLUGIN_DIR . 'templates/admin/license.php';
    }

    /**
     * Update database schema.
     *
     * @since    1.0.0
     */
    public function update_database_schema() {
        if ( ! current_user_can( 'manage_options' ) ) {
            wp_die( __( 'You do not have sufficient permissions to perform this action', 'subscription-consulting-im' ) );
        }

        // Check nonce
        if ( ! isset( $_GET['_wpnonce'] ) || ! wp_verify_nonce( $_GET['_wpnonce'], 'scim_update_db' ) ) {
            wp_die( __( 'Security check failed', 'subscription-consulting-im' ) );
        }

        require_once SCIM_PLUGIN_DIR . 'includes/class-scim-activator.php';
        Subscription_Consulting_IM_Activator::activate();

        // Redirect back to settings page
        wp_redirect( admin_url( 'admin.php?page=scim-settings&message=db_updated' ) );
        exit;
    }

    /**
     * Process consultant form submission
     */
    public function handle_consultant_submission() {
        // Check if this is a consultant form submission
        if (!isset($_POST['action'])) {
            return;
        }
        
        // Handle consultant update
        if ($_POST['action'] === 'scim_update_consultant' && isset($_POST['scim_consultant_nonce'])) {
            // Create data array with proper structure for the consultant manager
            $data = array(
                'name' => isset($_POST['name']) ? sanitize_text_field($_POST['name']) : '',
                'bio' => isset($_POST['bio']) ? wp_kses_post($_POST['bio']) : '',
                'availability' => isset($_POST['availability']) ? $_POST['availability'] : '{}'
            );
            
            // Handle category selection or new category
            if (isset($_POST['category']) && $_POST['category'] === 'new' && isset($_POST['new_category']) && !empty($_POST['new_category'])) {
                $data['category'] = sanitize_text_field($_POST['new_category']);
            } else if (isset($_POST['category'])) {
                $data['category'] = sanitize_text_field($_POST['category']);
            }
            
            // Get consultant ID
            $consultant_id = isset($_POST['consultant_id']) ? intval($_POST['consultant_id']) : 0;
            
            // Get consultant manager
            $consultant_manager = new Subscription_Consulting_IM_Consultant_Manager();
            
            // Process the update - pass ID separately as first parameter
            $result = $consultant_manager->update_consultant($consultant_id, $data);
            
            if ($result) {
                // Redirect back to consultants page with success message
                wp_redirect(admin_url('admin.php?page=scim-consultants&message=2'));
                exit;
            } else {
                // Redirect back with error message
                wp_redirect(admin_url('admin.php?page=scim-consultants&action=edit&id=' . $consultant_id . '&error=1'));
                exit;
            }
        }
    }
    
    /**
     * Update booking status handler.
     *
     * @since 1.0.0
     */
    public function update_booking_status() {
        // Check permissions
        if (!current_user_can('manage_options')) {
            wp_die(__('You do not have permission to perform this action.', 'subscription-consulting-im'));
        }

        // Verify nonce
        if (!isset($_POST['scim_admin_nonce']) || !wp_verify_nonce($_POST['scim_admin_nonce'], 'scim_admin_nonce')) {
            wp_die(__('Security check failed.', 'subscription-consulting-im'));
        }

        // Get booking ID and status
        $booking_id = isset($_POST['booking_id']) ? intval($_POST['booking_id']) : 0;
        $status = isset($_POST['status']) ? sanitize_text_field($_POST['status']) : '';

        // Validate booking ID and status
        if (empty($booking_id) || empty($status)) {
            wp_redirect(admin_url('admin.php?page=scim-consulting-days&error=1'));
            exit;
        }

        // Valid statuses
        $valid_statuses = array('pending', 'confirmed', 'completed', 'cancelled');
        if (!in_array($status, $valid_statuses)) {
            wp_redirect(admin_url('admin.php?page=scim-consulting-days&error=2'));
            exit;
        }

        global $wpdb;
        $bookings_table = $wpdb->prefix . 'scim_bookings';

        // Get the booking
        $booking = $wpdb->get_row($wpdb->prepare(
            "SELECT * FROM $bookings_table WHERE id = %d",
            $booking_id
        ), ARRAY_A);

        if (!$booking) {
            wp_redirect(admin_url('admin.php?page=scim-consulting-days&error=3'));
            exit;
        }

        // Update booking status
        $result = $wpdb->update(
            $bookings_table,
            array(
                'status' => $status,
                'updated_at' => current_time('mysql')
            ),
            array('id' => $booking_id),
            array('%s', '%s'),
            array('%d')
        );

        if ($result === false) {
            error_log('SCIM: Failed to update booking status: ' . $wpdb->last_error);
            wp_redirect(admin_url('admin.php?page=scim-consulting-days&error=4'));
            exit;
        }

        // If status is cancelled, update the corresponding consulting day status as well
        if ($status === 'cancelled' && !empty($booking['consulting_day_id'])) {
            $consulting_days_table = $wpdb->prefix . 'scim_consulting_days';
            $wpdb->update(
                $consulting_days_table,
                array(
                    'status' => 'cancelled', // Set consulting day status to cancelled
                    'updated_at' => current_time('mysql')
                ),
                array('id' => $booking['consulting_day_id']), // Find by linked ID
                array('%s', '%s'), // Data formats
                array('%d') // WHERE format
            );
             error_log("SCIM: Set consulting_day ID {$booking['consulting_day_id']} to cancelled due to booking cancellation.");
        }
        // Existing logic for confirmed status...
        elseif ($status === 'confirmed' && $booking['status'] !== 'confirmed') { // Use elseif to avoid running both blocks
            $consulting_days_table = $wpdb->prefix . 'scim_consulting_days';
            $consulting_day_id = $booking['consulting_day_id'];
            
            // Check if consulting day already exists for this booking
            if (!empty($consulting_day_id)) {
                 $existing_day_status = $wpdb->get_var($wpdb->prepare(
                     "SELECT status FROM $consulting_days_table WHERE id = %d",
                     $consulting_day_id
                 ));
                 // If it exists but isn't scheduled, update it.
                 if ($existing_day_status && $existing_day_status !== 'scheduled') {
                      $wpdb->update(
                          $consulting_days_table,
                          ['status' => 'scheduled', 'updated_at' => current_time('mysql')],
                          ['id' => $consulting_day_id],
                          ['%s', '%s'],
                          ['%d']
                      );
                      error_log("SCIM: Updated existing consulting_day ID {$consulting_day_id} to scheduled on booking confirmation.");
                 } elseif (!$existing_day_status) {
                      // If booking had an ID but day doesn't exist, nullify booking's ID
                      error_log("SCIM: Warning - Booking {$booking_id} had consulting_day_id {$consulting_day_id} but day not found. Nullifying link.");
                      $wpdb->update($bookings_table, ['consulting_day_id' => null], ['id' => $booking_id], ['%d'], ['%d']);
                      $consulting_day_id = null; // Reset ID so we create a new one below
                 }
            } 
            
            // If no consulting_day_id was linked or the linked one didn't exist, try to find/create one.
            if (empty($consulting_day_id)) {
                // Check again based on user/consultant/date in case booking link was missing
                 $existing_day_id = $wpdb->get_var($wpdb->prepare(
                    "SELECT id FROM $consulting_days_table WHERE user_id = %d AND consultant_id = %d AND date = %s",
                    $booking['user_id'], $booking['consultant_id'], $booking['booking_date']
                ));

                if ($existing_day_id) {
                     // Found a match, update its status if needed and link it
                     error_log("SCIM: Found matching consulting_day ID {$existing_day_id} for booking {$booking_id}. Linking and ensuring status is scheduled.");
                     $wpdb->update(
                         $consulting_days_table,
                         ['status' => 'scheduled', 'updated_at' => current_time('mysql')],
                         ['id' => $existing_day_id],
                         ['%s', '%s'], ['%d']
                     );
                      $wpdb->update(
                         $bookings_table,
                         ['consulting_day_id' => $existing_day_id],
                         ['id' => $booking_id],
                         ['%d'], ['%d']
                     );
                } else {
                    // Still no existing day found, create a new one
                    error_log("SCIM: No existing consulting day found for booking {$booking_id}. Creating a new one.");
                    $wpdb->insert(
                        $consulting_days_table,
                        array(
                            'user_id' => $booking['user_id'],
                            'subscription_id' => $booking['subscription_id'],
                            'consultant_id' => $booking['consultant_id'],
                            'date' => $booking['booking_date'],
                            'status' => 'scheduled',
                            'notes' => sprintf(__('Auto-created from booking #%d: %s', 'subscription-consulting-im'), 
                                              $booking_id, 
                                              substr($booking['message'] ?? '', 0, 100)), // Use null coalescing for message
                            'created_at' => current_time('mysql'),
                            'updated_at' => current_time('mysql')
                        ),
                        array('%d', '%d', '%d', '%s', '%s', '%s', '%s', '%s')
                    );
                    
                    $new_consulting_day_id = $wpdb->insert_id;
                    if ($new_consulting_day_id) {
                        // Update booking with reference to the new consulting day
                        $wpdb->update(
                            $bookings_table,
                            array('consulting_day_id' => $new_consulting_day_id),
                            array('id' => $booking_id),
                            array('%d'),
                            array('%d')
                        );
                        error_log("SCIM: Created new consulting_day ID {$new_consulting_day_id} and linked to booking {$booking_id}.");
                    } else {
                         error_log("SCIM: Error creating new consulting_day for booking {$booking_id}: " . $wpdb->last_error);
                    }
                }
            }
        }

        wp_redirect(admin_url('admin.php?page=scim-consulting-days&status_updated=1'));
        exit;
    }
    
    /**
     * Reschedule booking handler.
     *
     * @since 1.0.0
     */
    public function reschedule_booking() {
        // Verify the form submission
        if (!isset($_POST['action']) || $_POST['action'] !== 'scim_reschedule_booking') {
            wp_redirect(admin_url('admin.php?page=scim-consulting-days&error=1'));
            exit;
        }

        // Check permissions
        if (!current_user_can('manage_options')) {
            wp_die(__('You do not have permission to perform this action.', 'subscription-consulting-im'));
        }

        // Verify nonce
        if (!isset($_POST['scim_admin_nonce']) || !wp_verify_nonce($_POST['scim_admin_nonce'], 'scim_admin_nonce')) {
            wp_die(__('Security check failed.', 'subscription-consulting-im'));
        }

        // Get booking ID and new date
        $booking_id = isset($_POST['booking_id']) ? intval($_POST['booking_id']) : 0;
        $new_date = isset($_POST['new_date']) ? sanitize_text_field($_POST['new_date']) : '';

        // Validate booking ID and new date
        if (empty($booking_id) || empty($new_date)) {
            wp_redirect(admin_url('admin.php?page=scim-consulting-days&error=2'));
            exit;
        }

        // Validate date format
        $date_obj = DateTime::createFromFormat('Y-m-d', $new_date);
        if ($date_obj === false) {
            wp_redirect(admin_url('admin.php?page=scim-consulting-days&error=3'));
            exit;
        }

        global $wpdb;
        $bookings_table = $wpdb->prefix . 'scim_bookings';

        // Get the booking
        $booking = $wpdb->get_row($wpdb->prepare(
            "SELECT * FROM $bookings_table WHERE id = %d",
            $booking_id
        ));

        if (!$booking) {
            wp_redirect(admin_url('admin.php?page=scim-consulting-days&error=4'));
            exit;
        }

        // Update booking date
        $result = $wpdb->update(
            $bookings_table,
            array(
                'booking_date' => $new_date,
                'updated_at' => current_time('mysql')
            ),
            array('id' => $booking_id),
            array('%s', '%s'),
            array('%d')
        );

        if ($result === false) {
            error_log('SCIM: Failed to reschedule booking: ' . $wpdb->last_error);
            wp_redirect(admin_url('admin.php?page=scim-consulting-days&error=5'));
            exit;
        }

        // If there's an associated consulting day, update it too
        if (!empty($booking->consulting_day_id)) {
            $consulting_days_table = $wpdb->prefix . 'scim_consulting_days';
            $wpdb->update(
                $consulting_days_table,
                array(
                    'date' => $new_date,
                    'updated_at' => current_time('mysql'),
                    'notes' => $wpdb->get_var($wpdb->prepare(
                        "SELECT notes FROM $consulting_days_table WHERE id = %d",
                        $booking->consulting_day_id
                    )) . sprintf(__(' (Rescheduled from %s to %s)', 'subscription-consulting-im'), 
                                 date('Y-m-d', strtotime($booking->booking_date)), 
                                 $new_date)
                ),
                array('id' => $booking->consulting_day_id),
                array('%s', '%s', '%s'),
                array('%d')
            );
        }

        wp_redirect(admin_url('admin.php?page=scim-consulting-days&rescheduled=1'));
        exit;
    }

    /**
     * AJAX handler to check user subscription status.
     * Used in the admin consulting days add/edit form.
     *
     * @since 1.0.0
     */
    public function ajax_check_user_subscription() {
        // Verify nonce
        if (!isset($_POST['nonce']) || !wp_verify_nonce($_POST['nonce'], 'scim_check_user_subscription')) {
            wp_send_json_error(['message' => __('Security check failed.', 'subscription-consulting-im')]);
            return;
        }

        // Check permissions
        if (!current_user_can('manage_options')) {
             wp_send_json_error(['message' => __('Insufficient permissions.', 'subscription-consulting-im')]);
            return;
        }

        $user_id = isset($_POST['user_id']) ? intval($_POST['user_id']) : 0;

        if (empty($user_id)) {
            wp_send_json_error(['message' => __('User ID not provided.', 'subscription-consulting-im')]);
            return;
        }

        // Use the Public class method to check subscription
        // Note: Ensure correct instantiation if $this->plugin_name and $this->version are needed elsewhere
        // Or pass them if the constructor requires them.
        // Assuming the constructor in Public class doesn't strictly need them for this specific method call.
        $public_handler = new Subscription_Consulting_IM_Public('subscription-consulting-im', '1.0.0'); // Adjust plugin name/version if needed
        $subscription = $public_handler->get_user_subscription($user_id); // Reuse existing logic

        $has_active_subscription = ($subscription && $subscription['status'] === 'active');

        wp_send_json_success(['has_active_subscription' => $has_active_subscription]);
    }

    /**
     * Check if a page ID setting was updated and insert the corresponding shortcode if needed.
     *
     * @since 1.0.2
     * @param string $option_name Name of the updated option.
     * @param mixed  $old_value   The old option value.
     * @param mixed  $new_value   The new option value.
     */
    public function maybe_insert_shortcode( $option_name, $old_value, $new_value ) {
        $page_id_options = array(
            'scim_subscription_page_id' => '[scim_my_subscriptions]', // Use the correct shortcode name if different
            'scim_booking_page_id'      => '[scim_consultants]',
        );

        // Check if the updated option is one of our target page ID options
        if ( ! array_key_exists( $option_name, $page_id_options ) ) {
            return;
        }

        // Check if the new value is a valid page ID and different from the old one
        $page_id = intval( $new_value );
        if ( $page_id <= 0 || $page_id === intval( $old_value ) ) {
            return;
        }

        // Get the target page object
        $page = get_post( $page_id );
        if ( ! $page || $page->post_type !== 'page' ) {
            error_log("SCIM Settings: Could not find page with ID {$page_id} for shortcode insertion.");
            return;
        }

        // Get the target shortcode
        $shortcode_to_insert = $page_id_options[ $option_name ];

        // Check if the shortcode already exists in the page content
        if ( has_shortcode( $page->post_content, trim( $shortcode_to_insert, '[]' ) ) ) {
            error_log("SCIM Settings: Shortcode {$shortcode_to_insert} already exists in page ID {$page_id}.");
            return;
        }

        // Append the shortcode to the page content
        $new_content = $page->post_content . "\n\n" . $shortcode_to_insert;

        // Update the page
        $update_result = wp_update_post( array(
            'ID'           => $page_id,
            'post_content' => $new_content,
        ), true ); // true for WP_Error on failure

        if ( is_wp_error( $update_result ) ) {
            error_log("SCIM Settings: Failed to insert shortcode {$shortcode_to_insert} into page ID {$page_id}. Error: " . $update_result->get_error_message());
        } else {
            error_log("SCIM Settings: Successfully inserted shortcode {$shortcode_to_insert} into page ID {$page_id}.");
            // Optional: Add an admin notice here?
        }
    }

    // Add handler for license activation
    public function handle_activate_license() {
        // Verify nonce
        if ( ! isset( $_POST['scim_license_nonce'] ) || ! wp_verify_nonce( $_POST['scim_license_nonce'], 'scim_activate_license_nonce' ) ) {
            wp_die( __( 'Security check failed', 'subscription-consulting-im' ) );
        }

        // Check permissions
        if ( ! current_user_can( 'manage_options' ) ) {
            wp_die( __( 'You do not have sufficient permissions.', 'subscription-consulting-im' ) );
        }

        $license_key = isset( $_POST['scim_license_key_input'] ) ? sanitize_text_field( $_POST['scim_license_key_input'] ) : '';
        $redirect_url = admin_url( 'admin.php?page=scim-license' );

        if ( empty( $license_key ) ) {
            wp_redirect( add_query_arg( 'error', 'invalid_key', $redirect_url ) );
            exit;
        }

        // Use the License Manager
        $license_manager = new Subscription_Consulting_IM_License_Manager();
        $activated = $license_manager->activate_license( $license_key );

        if ( $activated ) {
            wp_redirect( add_query_arg( 'message', 'activated', $redirect_url ) );
        } else {
            wp_redirect( add_query_arg( 'error', 'invalid_key', $redirect_url ) );
        }
        exit;
    }

    // Add handler for license deactivation
    public function handle_deactivate_license() {
        // Verify nonce
        if ( ! isset( $_POST['scim_license_nonce'] ) || ! wp_verify_nonce( $_POST['scim_license_nonce'], 'scim_deactivate_license_nonce' ) ) {
            wp_die( __( 'Security check failed', 'subscription-consulting-im' ) );
        }

        // Check permissions
        if ( ! current_user_can( 'manage_options' ) ) {
            wp_die( __( 'You do not have sufficient permissions.', 'subscription-consulting-im' ) );
        }

        $license_manager = new Subscription_Consulting_IM_License_Manager();
        $license_manager->deactivate_license();

        $redirect_url = admin_url( 'admin.php?page=scim-license' );
        wp_redirect( add_query_arg( 'message', 'deactivated', $redirect_url ) );
        exit;
    }

    /**
     * Displays an admin notice if the license is not active.
     *
     * @since NEXT_VERSION
     */
    public function display_license_notice() {
        // Get the license manager instance - ideally passed via constructor or retrieved safely
        // For now, instantiate directly, assuming dependencies are loaded.
        $license_manager = new Subscription_Consulting_IM_License_Manager();

        if ( !$license_manager->is_active() ) {
            // Check if we are on the license page itself
            $screen = get_current_screen();
            if ( $screen && $screen->id === 'subscription-consulting_page_scim-license' ) { 
                return; // Don't show the notice on the license page itself
            }
            
            $license_page_url = admin_url( 'admin.php?page=scim-license' );
            ?>
            <div class="notice notice-error">
                <p>
                    <?php 
                    printf(
                        wp_kses(
                            /* translators: %s: Link to license activation page */
                            __( '<strong>Subscription Consulting IM:</strong> License is not active. Please <a href="%s">activate your license</a> to enable plugin functionality.', 'subscription-consulting-im' ),
                            array( 'strong' => array(), 'a' => array( 'href' => array() ) )
                        ),
                        esc_url( $license_page_url )
                    );
                    ?>
                </p>
            </div>
            <?php
        }
    }
} 