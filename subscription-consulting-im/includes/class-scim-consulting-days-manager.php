<?php
/**
 * The consulting days management functionality of the plugin.
 *
 * @link       https://example.com
 * @since      1.0.0
 *
 * @package    Subscription_Consulting_IM
 * @subpackage Subscription_Consulting_IM/includes
 */

/**
 * The consulting days management functionality of the plugin.
 *
 * Handles all consulting days-related functionality, including booking,
 * tracking, and managing consulting days.
 *
 * @package    Subscription_Consulting_IM
 * @subpackage Subscription_Consulting_IM/includes
 * @author     Your Name <email@example.com>
 */
class Subscription_Consulting_IM_Consulting_Days_Manager {

    /**
     * Initialize the class.
     *
     * @since    1.0.0
     */
    public function __construct() {
        // Create consulting days table if it doesn't exist
        $this->create_consulting_days_table();
    }

    /**
     * Get all consulting days.
     *
     * @since    1.0.0
     * @param    array    $args    Query arguments.
     * @return   array             Array of consulting days.
     */
    public function get_consulting_days( $args = array() ) {
        global $wpdb;
        
        $defaults = array(
            'subscription_id' => 0,
            'consultant_id' => 0,
            'status' => '',
            'start_date' => '',
            'end_date' => '',
            'limit' => -1,
            'offset' => 0,
            'orderby' => 'date',
            'order' => 'ASC',
        );
        
        $args = wp_parse_args( $args, $defaults );
        
        $table_name = $wpdb->prefix . 'scim_consulting_days';
        
        $sql = "SELECT * FROM $table_name WHERE 1=1";
        
        if ( ! empty( $args['subscription_id'] ) ) {
            $sql .= $wpdb->prepare( " AND subscription_id = %d", $args['subscription_id'] );
        }
        
        if ( ! empty( $args['consultant_id'] ) ) {
            $sql .= $wpdb->prepare( " AND consultant_id = %d", $args['consultant_id'] );
        }
        
        if ( ! empty( $args['status'] ) ) {
            $sql .= $wpdb->prepare( " AND status = %s", $args['status'] );
        }
        
        if ( ! empty( $args['start_date'] ) ) {
            $sql .= $wpdb->prepare( " AND date >= %s", $args['start_date'] );
        }
        
        if ( ! empty( $args['end_date'] ) ) {
            $sql .= $wpdb->prepare( " AND date <= %s", $args['end_date'] );
        }
        
        $sql .= " ORDER BY " . sanitize_sql_orderby( $args['orderby'] . ' ' . $args['order'] );
        
        if ( $args['limit'] > 0 ) {
            $sql .= $wpdb->prepare( " LIMIT %d, %d", $args['offset'], $args['limit'] );
        }
        
        $consulting_days = $wpdb->get_results( $sql, ARRAY_A );
        
        return $consulting_days;
    }

    /**
     * Get a specific consulting day by ID.
     *
     * @since    1.0.0
     * @param    int      $consulting_day_id    The consulting day ID.
     * @return   array                         The consulting day data.
     */
    public function get_consulting_day( $consulting_day_id ) {
        global $wpdb;
        
        $table_name = $wpdb->prefix . 'scim_consulting_days';
        
        $consulting_day = $wpdb->get_row( $wpdb->prepare( "SELECT * FROM $table_name WHERE id = %d", $consulting_day_id ), ARRAY_A );
        
        return $consulting_day;
    }

    /**
     * Get consulting days for a specific user.
     *
     * @since    1.0.0
     * @param    int       $user_id      The user ID.
     * @param    string    $status       The status to filter by (optional).
     * @param    string    $start_date   The start date (optional).
     * @param    string    $end_date     The end date (optional).
     * @return   array                  Array of consulting days.
     */
    public function get_user_consulting_days( $user_id, $status = '', $start_date = '', $end_date = '' ) {
        global $wpdb;
        
        $subscription_manager = new Subscription_Consulting_IM_Subscription_Manager();
        $subscription = $subscription_manager->get_user_active_subscription( $user_id );
        
        if ( ! $subscription ) {
            return array();
        }
        
        $args = array(
            'subscription_id' => $subscription['id'],
            'status' => $status,
            'start_date' => $start_date,
            'end_date' => $end_date,
            'orderby' => 'date',
            'order' => 'ASC',
        );
        
        return $this->get_consulting_days( $args );
    }

    /**
     * Add a new consulting day.
     *
     * @since    1.0.0
     */
    public function add_consulting_day() {
        // Check nonce
        if ( ! isset( $_POST['scim_nonce'] ) || ! wp_verify_nonce( $_POST['scim_nonce'], 'scim_add_consulting_day' ) ) {
            wp_die( __( 'Security check failed', 'subscription-consulting-im' ) );
        }
        
        // Check permissions
        if ( ! current_user_can( 'manage_options' ) ) {
            wp_die( __( 'You do not have sufficient permissions to perform this action', 'subscription-consulting-im' ) );
        }
        
        // Validate and sanitize input
        $subscription_id = isset( $_POST['subscription_id'] ) ? intval( $_POST['subscription_id'] ) : 0;
        $consultant_id = isset( $_POST['consultant_id'] ) ? intval( $_POST['consultant_id'] ) : 0;
        $date = isset( $_POST['date'] ) ? sanitize_text_field( $_POST['date'] ) : '';
        $status = isset( $_POST['status'] ) ? sanitize_text_field( $_POST['status'] ) : 'scheduled';
        
        // Validate required fields
        if ( empty( $subscription_id ) || empty( $consultant_id ) || empty( $date ) ) {
            wp_die( __( 'Please fill in all required fields', 'subscription-consulting-im' ) );
        }
        
        // Validate date format
        if ( ! preg_match( '/^\d{4}-\d{2}-\d{2}$/', $date ) ) {
            wp_die( __( 'Invalid date format. Please use YYYY-MM-DD', 'subscription-consulting-im' ) );
        }
        
        // Check if consultant is available
        $consultant_manager = new Subscription_Consulting_IM_Consultant_Manager();
        if ( ! $consultant_manager->is_consultant_available( $consultant_id, $date ) ) {
            wp_die( __( 'The consultant is not available on this date', 'subscription-consulting-im' ) );
        }
        
        // Insert consulting day
        global $wpdb;
        
        $table_name = $wpdb->prefix . 'scim_consulting_days';
        
        $result = $wpdb->insert(
            $table_name,
            array(
                'subscription_id' => $subscription_id,
                'consultant_id' => $consultant_id,
                'date' => $date,
                'hours_used' => 0,
                'status' => $status,
            ),
            array( '%d', '%d', '%s', '%f', '%s' )
        );
        
        if ( $result === false ) {
            wp_die( __( 'Error adding consulting day', 'subscription-consulting-im' ) );
        }
        
        // Redirect back to consulting days page
        wp_redirect( admin_url( 'admin.php?page=scim-consulting-days&message=1' ) );
        exit;
    }

    /**
     * Update an existing consulting day.
     *
     * @since    1.0.0
     */
    public function update_consulting_day() {
        // Check nonce
        if ( ! isset( $_POST['scim_nonce'] ) || ! wp_verify_nonce( $_POST['scim_nonce'], 'scim_update_consulting_day' ) ) {
            wp_die( __( 'Security check failed', 'subscription-consulting-im' ) );
        }
        
        // Check permissions
        if ( ! current_user_can( 'manage_options' ) ) {
            wp_die( __( 'You do not have sufficient permissions to perform this action', 'subscription-consulting-im' ) );
        }
        
        // Validate and sanitize input
        $consulting_day_id = isset( $_POST['consulting_day_id'] ) ? intval( $_POST['consulting_day_id'] ) : 0;
        $subscription_id = isset( $_POST['subscription_id'] ) ? intval( $_POST['subscription_id'] ) : 0;
        $consultant_id = isset( $_POST['consultant_id'] ) ? intval( $_POST['consultant_id'] ) : 0;
        $date = isset( $_POST['date'] ) ? sanitize_text_field( $_POST['date'] ) : '';
        $hours_used = isset( $_POST['hours_used'] ) ? floatval( $_POST['hours_used'] ) : 0;
        $status = isset( $_POST['status'] ) ? sanitize_text_field( $_POST['status'] ) : 'scheduled';
        
        // Validate required fields
        if ( empty( $consulting_day_id ) || empty( $subscription_id ) || empty( $consultant_id ) || empty( $date ) ) {
            wp_die( __( 'Please fill in all required fields', 'subscription-consulting-im' ) );
        }
        
        // Validate date format
        if ( ! preg_match( '/^\d{4}-\d{2}-\d{2}$/', $date ) ) {
            wp_die( __( 'Invalid date format. Please use YYYY-MM-DD', 'subscription-consulting-im' ) );
        }
        
        // Get existing consulting day
        $existing_consulting_day = $this->get_consulting_day( $consulting_day_id );
        
        if ( ! $existing_consulting_day ) {
            wp_die( __( 'Consulting day not found', 'subscription-consulting-im' ) );
        }
        
        // Check if date or consultant changed and if consultant is available
        if ( $date !== $existing_consulting_day['date'] || $consultant_id !== intval( $existing_consulting_day['consultant_id'] ) ) {
            $consultant_manager = new Subscription_Consulting_IM_Consultant_Manager();
            if ( ! $consultant_manager->is_consultant_available( $consultant_id, $date ) ) {
                wp_die( __( 'The consultant is not available on this date', 'subscription-consulting-im' ) );
            }
        }
        
        // Update consulting day
        global $wpdb;
        
        $table_name = $wpdb->prefix . 'scim_consulting_days';
        
        $result = $wpdb->update(
            $table_name,
            array(
                'subscription_id' => $subscription_id,
                'consultant_id' => $consultant_id,
                'date' => $date,
                'hours_used' => $hours_used,
                'status' => $status,
            ),
            array( 'id' => $consulting_day_id ),
            array( '%d', '%d', '%s', '%f', '%s' ),
            array( '%d' )
        );
        
        if ( $result === false ) {
            wp_die( __( 'Error updating consulting day', 'subscription-consulting-im' ) );
        }
        
        // Redirect back to consulting days page
        wp_redirect( admin_url( 'admin.php?page=scim-consulting-days&message=2' ) );
        exit;
    }

    /**
     * Delete a consulting day.
     *
     * @since    1.0.0
     */
    public function delete_consulting_day() {
        // Check nonce
        if ( ! isset( $_GET['scim_nonce'] ) || ! wp_verify_nonce( $_GET['scim_nonce'], 'scim_delete_consulting_day' ) ) {
            wp_die( __( 'Security check failed', 'subscription-consulting-im' ) );
        }
        
        // Check permissions
        if ( ! current_user_can( 'manage_options' ) ) {
            wp_die( __( 'You do not have sufficient permissions to perform this action', 'subscription-consulting-im' ) );
        }
        
        // Validate and sanitize input
        // The ID is passed as 'id' in the URL from wp_nonce_url
        $consulting_day_id = isset( $_GET['id'] ) ? intval( $_GET['id'] ) : 0;
        
        // Validate required fields
        if ( empty( $consulting_day_id ) ) {
            wp_die( __( 'Invalid consulting day ID', 'subscription-consulting-im' ) );
        }
        
        // Delete consulting day
        global $wpdb;
        
        $table_name = $wpdb->prefix . 'scim_consulting_days';
        
        $result = $wpdb->delete(
            $table_name,
            array( 'id' => $consulting_day_id ),
            array( '%d' )
        );
        
        if ( $result === false ) {
            wp_die( __( 'Error deleting consulting day', 'subscription-consulting-im' ) );
        }
        
        // Redirect back to consulting days page
        wp_redirect( admin_url( 'admin.php?page=scim-consulting-days&message=3' ) );
        exit;
    }

    /**
     * Book a consulting day.
     *
     * @since    1.0.0
     * @param    int       $user_id            The user ID.
     * @param    int       $subscription_id    The subscription ID.
     * @param    int       $consultant_id      The consultant ID.
     * @param    string    $date               The date (Y-m-d format).
     * @param    string    $notes              Optional notes for the booking.
     * @return   int|bool                     The consulting day ID on success, false on failure.
     */
    public function book_consulting_day( $user_id, $subscription_id, $consultant_id, $date, $notes = '' ) {
        global $wpdb;
        
        // Check if consultant is available
        $consultant_manager = new Subscription_Consulting_IM_Consultant_Manager();
        if ( ! $consultant_manager->is_consultant_available( $consultant_id, $date ) ) {
            return false;
        }
        
        // Insert consulting day
        $table_name = $wpdb->prefix . 'scim_consulting_days';
        
        $result = $wpdb->insert(
            $table_name,
            array(
                'user_id' => $user_id,
                'subscription_id' => $subscription_id,
                'consultant_id' => $consultant_id,
                'date' => $date,
                'hours_used' => 0,
                'status' => 'scheduled',
                'notes' => $notes,
                'created_at' => current_time('mysql'),
                'updated_at' => current_time('mysql')
            ),
            array( '%d', '%d', '%d', '%s', '%f', '%s', '%s', '%s', '%s' )
        );
        
        if ( $result === false ) {
            return false;
        }
        
        return $wpdb->insert_id;
    }

    /**
     * AJAX handler for booking a consultant.
     *
     * @since    1.0.0
     */
    public function ajax_book_consultant() {
        error_log('--- [SCIM Debug] Booking AJAX Start ---');

        // Check if user is logged in
        if ( ! is_user_logged_in() ) {
            error_log('[SCIM Debug] Booking AJAX Error: User not logged in.');
            wp_send_json_error( array( 'message' => __( 'You must be logged in to book a consultant', 'subscription-consulting-im' ) ) );
        }
        
        // Check nonce
        // The JS sends nonce under 'nonce' key for the detail page form
        if ( ! isset( $_POST['nonce'] ) || ! wp_verify_nonce( $_POST['nonce'], 'scim_public_nonce' ) ) {
            error_log('[SCIM Debug] Booking AJAX Error: Nonce check failed.');
            wp_send_json_error( array( 'message' => __( 'Security check failed', 'subscription-consulting-im' ) ) );
        }
        
        // Get current user ID
        $user_id = get_current_user_id();
        error_log('[SCIM Debug] Booking AJAX: User ID: ' . $user_id);
        
        // Get active subscription
        $subscription_manager = new Subscription_Consulting_IM_Subscription_Manager();
        $subscription = $subscription_manager->get_user_active_subscription( $user_id );
        
        if ( ! $subscription ) {
            error_log('[SCIM Debug] Booking AJAX Error: No active subscription found for user ' . $user_id);
            wp_send_json_error( array( 'message' => __( 'You do not have an active subscription', 'subscription-consulting-im' ) ) );
        }
        
        // Check if user has remaining consulting days
        $remaining_days = $subscription_manager->get_remaining_consulting_days( $user_id );
        error_log('[SCIM Debug] Booking AJAX: Initial remaining days: ' . $remaining_days);
        
        // Validate and sanitize input
        $consultant_id = isset( $_POST['consultant_id'] ) ? intval( $_POST['consultant_id'] ) : 0;
        $dates_json = isset( $_POST['booking_dates'] ) ? stripslashes( $_POST['booking_dates'] ) : '[]'; // Expect booking_dates
        $dates = json_decode( $dates_json, true );
        $notes = isset( $_POST['booking_message'] ) ? sanitize_textarea_field( $_POST['booking_message'] ) : '';

        error_log('[SCIM Debug] Booking AJAX: Received POST Data: ' . print_r($_POST, true));
        error_log('[SCIM Debug] Booking AJAX: Decoded Dates: ' . print_r($dates, true));

        // Basic validation
        if ( empty( $consultant_id ) || empty( $dates ) || !is_array($dates) ) {
            error_log('[SCIM Debug] Booking AJAX Error: Invalid input (Consultant ID or Dates).');
            wp_send_json_error( array( 'message' => __( 'Invalid input. Please select at least one valid date.', 'subscription-consulting-im' ) ) );
        }

        $num_dates_to_book = count($dates);
        error_log('[SCIM Debug] Booking AJAX: Num dates to book: ' . $num_dates_to_book);

        // Check if user has enough remaining consulting days for ALL selected dates
        if ( $remaining_days < $num_dates_to_book ) {
            error_log('[SCIM Debug] Booking AJAX Error: Insufficient remaining days.');
            wp_send_json_error( array( 'message' => sprintf( 
                __( 'You only have %d consulting day(s) remaining, but you selected %d dates.', 'subscription-consulting-im' ), 
                $remaining_days, 
                $num_dates_to_book 
            ) ) );
        }

        $booked_ids = [];
        $errors = [];
        $all_booked_dates_for_response = [];

        foreach ( $dates as $date ) {
            $date = sanitize_text_field($date);
            if ( ! preg_match( '/^\d{4}-\d{2}-\d{2}$/', $date ) ) {
                $errors[] = sprintf(__( 'Invalid date format for %s.', 'subscription-consulting-im' ), $date);
                error_log('[SCIM Debug] Booking AJAX Warning: Skipping invalid date format: ' . $date);
                continue; 
            }

            error_log('[SCIM Debug] Booking AJAX: Attempting to book date: ' . $date);
            $consulting_day_id = $this->book_consulting_day( $user_id, $subscription['id'], $consultant_id, $date, $notes );

            if ( ! $consulting_day_id ) {
                $errors[] = sprintf(__( 'Error booking consultant for %s. The consultant may no longer be available on this date.', 'subscription-consulting-im' ), $date);
                error_log('[SCIM Debug] Booking AJAX Error: Failed to book date: ' . $date);
            } else {
                $booked_ids[] = $consulting_day_id;
                error_log('[SCIM Debug] Booking AJAX: Successfully booked date: ' . $date . ' (ID: ' . $consulting_day_id . ')');
            }
        }

        // Send booking confirmation email for the first successfully booked date
        if (!empty($booked_ids)) {
            $first_booked_id = $booked_ids[0];
            $first_booking_data = $this->get_consulting_day($first_booked_id); // Fetch the full data
            if ($first_booking_data) {
                 $this->send_booking_confirmation_email(
                     $first_booking_data['user_id'], 
                     $first_booking_data['date'], 
                     $first_booking_data['consultant_id']
                 );
                 error_log("[SCIM Debug] Attempted to send booking confirmation email for booking ID: {$first_booked_id}"); // Add log
            } else {
                 error_log("[SCIM Booking Error] Could not retrieve data for booked ID {$first_booked_id} to send confirmation email."); // Add log
            }
        }

        // Recalculate remaining days AFTER successful booking
        $new_remaining_days = $subscription_manager->get_remaining_consulting_days( $user_id );
        $booked_days_raw = $this->get_consulting_days(['consultant_id' => $consultant_id, 'status' => 'scheduled']);
        foreach ($booked_days_raw as $day) { $all_booked_dates_for_response[] = $day['date']; }

        if ( !empty($errors) && empty($booked_ids) ) { // All failed
            error_log('[SCIM Debug] Booking AJAX: All dates failed to book.');
            wp_send_json_error( array( 'message' => implode( '<br>', $errors ) ) );
        } elseif ( !empty($errors) ) { // Partial success
            error_log('[SCIM Debug] Booking AJAX: Partial success. Booked IDs: ' . print_r($booked_ids, true) . ' Errors: ' . print_r($errors, true));
            wp_send_json_success( array( 
                'message' => sprintf( __( 'Successfully booked %d date(s). Errors occurred for other dates:', 'subscription-consulting-im' ), count($booked_ids) ) . '<br>' . implode( '<br>', $errors ),
                'booked_ids' => $booked_ids,
                'remaining_days' => $new_remaining_days,
                'booked_dates' => $all_booked_dates_for_response
            ) );
        } else { // All succeeded
            error_log('[SCIM Debug] Booking AJAX: All dates booked successfully. Booked IDs: ' . print_r($booked_ids, true));
            wp_send_json_success( array( 
                'message' => sprintf( __( 'Successfully booked %d consultation date(s).', 'subscription-consulting-im' ), count($booked_ids) ),
                'booked_ids' => $booked_ids,
                'remaining_days' => $new_remaining_days,
                'booked_dates' => $all_booked_dates_for_response
            ) );
        }

        // Fallback exit if somehow wp_send_json wasn't called (should not happen)
        error_log('[SCIM Error] Booking AJAX: Reached end without sending JSON response.');
        exit;
    }

    /**
     * Reset monthly consulting days for all active subscriptions.
     *
     * @since    1.0.0
     */
    public function reset_monthly_days() {
        global $wpdb;
        
        // Get all active subscriptions
        $subscriptions_table = $wpdb->prefix . 'scim_subscriptions';
        $subscriptions = $wpdb->get_results( "SELECT * FROM $subscriptions_table WHERE status = 'active'", ARRAY_A );
        
        if ( ! $subscriptions ) {
            return;
        }
        
        // Get settings
        $settings = Subscription_Consulting_IM_Settings::get_settings();
        $enable_rollover = isset( $settings['enable_rollover'] ) ? (bool) $settings['enable_rollover'] : false;
        
        // Get subscription plans
        $subscription_manager = new Subscription_Consulting_IM_Subscription_Manager();
        $plans = $subscription_manager->get_subscription_plans();
        
        $plans_by_id = array();
        foreach ( $plans as $plan ) {
            $plans_by_id[ $plan['id'] ] = $plan;
        }
        
        // Get current month and year
        $current_month = date( 'n' );
        $current_year = date( 'Y' );
        
        // Get previous month and year
        $prev_month = $current_month - 1;
        $prev_year = $current_year;
        
        if ( $prev_month == 0 ) {
            $prev_month = 12;
            $prev_year--;
        }
        
        // Get first day of current month
        $first_day_current_month = date( 'Y-m-d', mktime( 0, 0, 0, $current_month, 1, $current_year ) );
        
        // Get first day of previous month
        $first_day_prev_month = date( 'Y-m-d', mktime( 0, 0, 0, $prev_month, 1, $prev_year ) );
        
        // Get last day of previous month
        $last_day_prev_month = date( 'Y-m-d', mktime( 0, 0, 0, $current_month, 0, $current_year ) );
        
        // Process each subscription
        foreach ( $subscriptions as $subscription ) {
            $plan_id = $subscription['plan_id'];
            
            // Skip if plan doesn't exist
            if ( ! isset( $plans_by_id[ $plan_id ] ) ) {
                continue;
            }
            
            $plan = $plans_by_id[ $plan_id ];
            $days_per_month = $plan['days_per_month'];
            
            // If rollover is enabled, check for unused days from previous month
            $unused_days = 0;
            
            if ( $enable_rollover ) {
                // Get used days from previous month
                $consulting_days_table = $wpdb->prefix . 'scim_consulting_days';
                
                $sql = $wpdb->prepare( "SELECT COUNT(*) FROM $consulting_days_table 
                        WHERE subscription_id = %d 
                        AND date >= %s 
                        AND date <= %s", 
                        $subscription['id'], $first_day_prev_month, $last_day_prev_month );
                
                $used_days_prev_month = (int) $wpdb->get_var( $sql );
                
                // Calculate unused days
                $unused_days = max( 0, $days_per_month - $used_days_prev_month );
            }
            
            // Store the unused days count for the subscription
            $meta_table = $wpdb->prefix . 'scim_subscription_meta';
            
            // Check if meta table exists, create it if not
            if ( $wpdb->get_var( "SHOW TABLES LIKE '$meta_table'" ) != $meta_table ) {
                $charset_collate = $wpdb->get_charset_collate();
                
                $sql = "CREATE TABLE $meta_table (
                    id bigint(20) NOT NULL AUTO_INCREMENT,
                    subscription_id bigint(20) NOT NULL,
                    meta_key varchar(255) NOT NULL,
                    meta_value longtext NOT NULL,
                    created_at datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
                    PRIMARY KEY  (id),
                    KEY subscription_id (subscription_id),
                    KEY meta_key (meta_key)
                ) $charset_collate;";
                
                require_once( ABSPATH . 'wp-admin/includes/upgrade.php' );
                dbDelta( $sql );
            }
            
            // Check if meta already exists
            $existing_meta = $wpdb->get_row( $wpdb->prepare( "SELECT * FROM $meta_table WHERE subscription_id = %d AND meta_key = 'unused_days'", $subscription['id'] ) );
            
            if ( $existing_meta ) {
                // Update existing meta
                $wpdb->update(
                    $meta_table,
                    array( 'meta_value' => $unused_days ),
                    array( 'id' => $existing_meta->id ),
                    array( '%s' ),
                    array( '%d' )
                );
            } else {
                // Insert new meta
                $wpdb->insert(
                    $meta_table,
                    array(
                        'subscription_id' => $subscription['id'],
                        'meta_key' => 'unused_days',
                        'meta_value' => $unused_days,
                    ),
                    array( '%d', '%s', '%s' )
                );
            }
        }
    }

    /**
     * Get unused days for a subscription.
     *
     * @since    1.0.0
     * @param    int       $subscription_id    The subscription ID.
     * @return   int                          The number of unused days.
     */
    public function get_unused_days( $subscription_id ) {
        global $wpdb;
        
        $meta_table = $wpdb->prefix . 'scim_subscription_meta';
        
        // Check if meta table exists
        if ( $wpdb->get_var( "SHOW TABLES LIKE '$meta_table'" ) != $meta_table ) {
            return 0;
        }
        
        $unused_days = $wpdb->get_var( $wpdb->prepare( "SELECT meta_value FROM $meta_table WHERE subscription_id = %d AND meta_key = 'unused_days'", $subscription_id ) );
        
        return $unused_days ? (int) $unused_days : 0;
    }

    /**
     * Get total available days for a subscription (monthly days + unused days).
     *
     * @since    1.0.0
     * @param    int       $subscription_id    The subscription ID.
     * @return   int                          The total available days.
     */
    public function get_total_available_days( $subscription_id ) {
        global $wpdb;
        
        // Get subscription
        $subscriptions_table = $wpdb->prefix . 'scim_subscriptions';
        $subscription = $wpdb->get_row( $wpdb->prepare( "SELECT * FROM $subscriptions_table WHERE id = %d", $subscription_id ), ARRAY_A );
        
        if ( ! $subscription ) {
            return 0;
        }
        
        // Get plan
        $subscription_manager = new Subscription_Consulting_IM_Subscription_Manager();
        $plan = $subscription_manager->get_subscription_plan( $subscription['plan_id'] );
        
        if ( ! $plan ) {
            return 0;
        }
        
        $monthly_days = $plan['days_per_month'];
        
        // Get unused days
        $unused_days = $this->get_unused_days( $subscription_id );
        
        return $monthly_days + $unused_days;
    }

    /**
     * Get used days for a subscription in the current month.
     *
     * @since    1.0.0
     * @param    int       $subscription_id    The subscription ID.
     * @return   int                          The number of used days.
     */
    public function get_used_days_current_month( $subscription_id ) {
        global $wpdb;
        
        // Get first day of current month
        $first_day = date( 'Y-m-01' );
        
        // Get last day of current month
        $last_day = date( 'Y-m-t' );
        
        // Get used days
        $consulting_days_table = $wpdb->prefix . 'scim_consulting_days';
        
        $sql = $wpdb->prepare( "SELECT COUNT(*) FROM $consulting_days_table 
                WHERE subscription_id = %d 
                AND date >= %s 
                AND date <= %s", 
                $subscription_id, $first_day, $last_day );
        
        $used_days = (int) $wpdb->get_var( $sql );
        
        return $used_days;
    }

    /**
     * Get remaining days for a subscription in the current month.
     *
     * @since    1.0.0
     * @param    int       $subscription_id    The subscription ID.
     * @return   int                          The number of remaining days.
     */
    public function get_remaining_days( $subscription_id ) {
        $total_days = $this->get_total_available_days( $subscription_id );
        $used_days = $this->get_used_days_current_month( $subscription_id );
        
        return max( 0, $total_days - $used_days );
    }

    /**
     * Get the total count of consulting days based on query arguments.
     *
     * @since    1.0.0
     * @param    array    $args    Query arguments.
     * @return   int      Total count of consulting days.
     */
    public function get_consulting_days_count( $args = array() ) {
        global $wpdb;
        
        $defaults = array(
            'user_id'       => 0,
            'consultant_id' => 0,
            'status'        => '',
            'date_from'     => '',
            'date_to'       => '',
        );
        
        $args = wp_parse_args( $args, $defaults );
        
        $table_name = $wpdb->prefix . 'scim_consulting_days';
        
        $query = "SELECT COUNT(*) FROM $table_name WHERE 1=1";
        
        // Add filters
        if ( ! empty( $args['user_id'] ) ) {
            $query .= $wpdb->prepare( " AND user_id = %d", $args['user_id'] );
        }
        
        if ( ! empty( $args['consultant_id'] ) ) {
            $query .= $wpdb->prepare( " AND consultant_id = %d", $args['consultant_id'] );
        }
        
        if ( ! empty( $args['status'] ) ) {
            $query .= $wpdb->prepare( " AND status = %s", $args['status'] );
        }
        
        if ( ! empty( $args['date_from'] ) ) {
            $query .= $wpdb->prepare( " AND date >= %s", $args['date_from'] );
        }
        
        if ( ! empty( $args['date_to'] ) ) {
            $query .= $wpdb->prepare( " AND date <= %s", $args['date_to'] );
        }
        
        return (int) $wpdb->get_var( $query );
    }

    /**
     * Create the consulting days table if it doesn't exist.
     *
     * @since    1.0.0
     */
    public function create_consulting_days_table() {
        global $wpdb;
        
        $charset_collate = $wpdb->get_charset_collate();
        $table_name = $wpdb->prefix . 'scim_consulting_days';
        
        $sql = "CREATE TABLE $table_name (
            id bigint(20) NOT NULL AUTO_INCREMENT,
            user_id bigint(20) NOT NULL,
            subscription_id bigint(20) NOT NULL,
            consultant_id bigint(20) NOT NULL,
            date date NOT NULL,
            hours_used decimal(5,2) NOT NULL DEFAULT 0,
            status varchar(20) NOT NULL,
            notes text,
            created_at datetime NOT NULL,
            updated_at datetime NOT NULL,
            PRIMARY KEY  (id),
            KEY user_id (user_id),
            KEY subscription_id (subscription_id),
            KEY consultant_id (consultant_id)
        ) $charset_collate;";
        
        require_once(ABSPATH . 'wp-admin/includes/upgrade.php');
        dbDelta($sql);
    }

    /**
     * Sends the booking confirmation email.
     *
     * @since NEXT_VERSION
     * @access private
     * @param int $user_id
     * @param string $booking_date (YYYY-MM-DD)
     * @param int $consultant_id
     */
    private function send_booking_confirmation_email( $user_id, $booking_date, $consultant_id ) {
        $user_info = get_userdata($user_id);
        if (!$user_info) {
            error_log("[SCIM Email Error] Cannot send booking confirmation: User ID {$user_id} not found.");
            return;
        }

        // Need Consultant Manager to get name
        $consultant_manager = new Subscription_Consulting_IM_Consultant_Manager(); 
        $consultant = $consultant_manager->get_consultant($consultant_id);
        if (!$consultant) {
            error_log("[SCIM Email Error] Cannot send booking confirmation: Consultant ID {$consultant_id} not found.");
            return;
        }

        $to = $user_info->user_email;
        $subject_template = get_option( 'scim_booking_confirmation_subject', __( 'Your consulting day has been booked', 'subscription-consulting-im' ) );
        $content_template = get_option( 'scim_booking_confirmation_content', __( "Hello {user_name},\n\nYour consulting day has been successfully booked for {booking_date} with {consultant_name}.\n\nThank you,\n{site_name}", 'subscription-consulting-im' ) );
        
        // Format booking date for display
        $formatted_date = date_i18n( get_option( 'date_format' ), strtotime( $booking_date ) );

        // Placeholder replacements
        $placeholders = array(
            '{user_name}'       => $user_info->display_name,
            '{booking_date}'    => $formatted_date,
            '{consultant_name}' => $consultant['name'],
            '{site_name}'       => get_bloginfo( 'name' ),
        );

        $subject = str_replace( array_keys( $placeholders ), array_values( $placeholders ), $subject_template );
        $message = wpautop( str_replace( array_keys( $placeholders ), array_values( $placeholders ), $content_template ) ); // Use wpautop for basic HTML formatting

        $headers = array('Content-Type: text/html; charset=UTF-8');
        
        // Allow filtering of email arguments
        $args = apply_filters('scim_booking_confirmation_email_args', array(
            'to' => $to,
            'subject' => $subject,
            'message' => $message,
            'headers' => $headers,
            'user_id' => $user_id,
            'consultant_id' => $consultant_id,
            'booking_date' => $booking_date
        ));

        $sent = wp_mail( $args['to'], $args['subject'], $args['message'], $args['headers'] );

        if (!$sent) {
            error_log("[SCIM Email Error] Failed to send booking confirmation to {$to} for date {$booking_date}.");
        } else {
             error_log("[SCIM Email Info] Sent booking confirmation to {$to} for date {$booking_date}."); // Keep this for confirmation
        }
    }

     /**
      * AJAX handler for cancelling a consultation.
      *
      * @since NEXT_VERSION
      * @access private
      * @param int $consulting_day_id
      */
    private function ajax_cancel_consultation( $consulting_day_id ) {
        // Implementation of the AJAX handler for cancelling a consultation
        // This method should be implemented to handle the cancellation logic
        // and return the appropriate response
        exit;
    }
} 