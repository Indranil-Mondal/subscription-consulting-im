<?php
/**
 * The subscription management functionality of the plugin.
 *
 * @link       https://example.com
 * @since      1.0.0
 *
 * @package    Subscription_Consulting_IM
 * @subpackage Subscription_Consulting_IM/includes
 */

/**
 * The subscription management functionality of the plugin.
 *
 * Handles all subscription-related functionality, including CRUD operations
 * and subscription lifecycle management.
 *
 * @package    Subscription_Consulting_IM
 * @subpackage Subscription_Consulting_IM/includes
 * @author     Your Name <email@example.com>
 */
class Subscription_Consulting_IM_Subscription_Manager {

    /**
     * Initialize the class.
     *
     * @since    1.0.0
     */
    public function __construct() {
        // Constructor logic if needed
    }

    /**
     * Get all subscription plans.
     *
     * @since    1.0.0
     * @return   array    Array of subscription plans.
     */
    public function get_subscription_plans() {
        global $wpdb;
        
        $table_name = $wpdb->prefix . 'scim_subscription_plans';
        
        $plans = $wpdb->get_results( "SELECT * FROM $table_name ORDER BY days_per_month ASC", ARRAY_A );
        
        return $plans;
    }

    /**
     * Get a specific subscription plan by ID.
     *
     * @since    1.0.0
     * @param    int      $plan_id    The plan ID.
     * @return   array                The subscription plan data.
     */
    public function get_subscription_plan( $plan_id ) {
        global $wpdb;
        
        $table_name = $wpdb->prefix . 'scim_subscription_plans';
        
        $plan = $wpdb->get_row( $wpdb->prepare( "SELECT * FROM $table_name WHERE id = %d", $plan_id ), ARRAY_A );
        
        return $plan;
    }

    /**
     * Get all subscriptions.
     *
     * @since    1.0.0
     * @param    array    $args    Query arguments.
     * @return   array             Array of subscriptions.
     */
    public function get_subscriptions( $args = array() ) {
        global $wpdb;
        
        $defaults = array(
            'user_id' => 0,
            'status' => '',
            'limit' => -1,
            'offset' => 0,
            'orderby' => 'id',
            'order' => 'DESC',
        );
        
        $args = wp_parse_args( $args, $defaults );
        
        $table_name = $wpdb->prefix . 'scim_subscriptions';
        $plans_table = $wpdb->prefix . 'scim_subscription_plans';
        
        $sql = "SELECT s.*, p.name as plan_name, p.days_per_month 
                FROM $table_name s
                LEFT JOIN $plans_table p ON s.plan_id = p.id
                WHERE 1=1";
        
        if ( $args['user_id'] > 0 ) {
            $sql .= $wpdb->prepare( " AND s.user_id = %d", $args['user_id'] );
        }
        
        if ( ! empty( $args['status'] ) ) {
            $sql .= $wpdb->prepare( " AND s.status = %s", $args['status'] );
        }
        
        $sql .= " ORDER BY s." . sanitize_sql_orderby( $args['orderby'] . ' ' . $args['order'] );
        
        if ( $args['limit'] > 0 ) {
            $sql .= $wpdb->prepare( " LIMIT %d, %d", $args['offset'], $args['limit'] );
        }
        
        $subscriptions = $wpdb->get_results( $sql, ARRAY_A );
        
        return $subscriptions;
    }

    /**
     * Get a specific subscription by ID.
     *
     * @since    1.0.0
     * @param    int      $subscription_id    The subscription ID.
     * @return   array                       The subscription data.
     */
    public function get_subscription( $subscription_id ) {
        global $wpdb;
        
        $table_name = $wpdb->prefix . 'scim_subscriptions';
        $plans_table = $wpdb->prefix . 'scim_subscription_plans';
        
        $sql = $wpdb->prepare( "SELECT s.*, p.name as plan_name, p.days_per_month 
                FROM $table_name s
                LEFT JOIN $plans_table p ON s.plan_id = p.id
                WHERE s.id = %d", $subscription_id );
        
        $subscription = $wpdb->get_row( $sql, ARRAY_A );
        
        return $subscription;
    }

    /**
     * Get a user's active subscription.
     *
     * @since    1.0.0
     * @param    int      $user_id    The user ID.
     * @return   array               The subscription data or false if no active subscription.
     */
    public function get_user_active_subscription( $user_id ) {
        global $wpdb;
        
        $table_name = $wpdb->prefix . 'scim_subscriptions';
        $plans_table = $wpdb->prefix . 'scim_subscription_plans';
        
        $sql = $wpdb->prepare( "SELECT s.*, p.name as plan_name, p.days_per_month 
                FROM $table_name s
                LEFT JOIN $plans_table p ON s.plan_id = p.id
                WHERE s.user_id = %d AND s.status = 'active'
                ORDER BY s.end_date DESC
                LIMIT 1", $user_id );
        
        $subscription = $wpdb->get_row( $sql, ARRAY_A );
        
        return $subscription;
    }

    /**
     * Add a new subscription.
     *
     * @since    1.0.0
     */
    public function add_subscription() {
        // Check nonce
        if ( ! isset( $_POST['scim_nonce'] ) || ! wp_verify_nonce( $_POST['scim_nonce'], 'scim_add_subscription' ) ) {
            wp_die( __( 'Security check failed', 'subscription-consulting-im' ) );
        }
        
        // Check permissions
        if ( ! current_user_can( 'manage_options' ) ) {
            wp_die( __( 'You do not have sufficient permissions to perform this action', 'subscription-consulting-im' ) );
        }
        
        // Validate and sanitize input
        $user_id = isset( $_POST['user_id'] ) ? intval( $_POST['user_id'] ) : 0;
        $plan_id = isset( $_POST['plan_id'] ) ? intval( $_POST['plan_id'] ) : 0;
        $start_date = isset( $_POST['start_date'] ) ? sanitize_text_field( $_POST['start_date'] ) : '';
        $end_date = isset( $_POST['end_date'] ) ? sanitize_text_field( $_POST['end_date'] ) : '';
        $status = isset( $_POST['status'] ) ? sanitize_text_field( $_POST['status'] ) : 'active';
        $payment_id = isset( $_POST['payment_id'] ) ? intval( $_POST['payment_id'] ) : 0;
        
        // Validate required fields
        if ( empty( $user_id ) || empty( $plan_id ) || empty( $start_date ) || empty( $end_date ) ) {
            wp_die( __( 'Please fill in all required fields', 'subscription-consulting-im' ) );
        }
        
        // Insert subscription
        global $wpdb;
        
        $table_name = $wpdb->prefix . 'scim_subscriptions';
        
        $result = $wpdb->insert(
            $table_name,
            array(
                'user_id' => $user_id,
                'plan_id' => $plan_id,
                'start_date' => $start_date,
                'end_date' => $end_date,
                'status' => $status,
                'payment_id' => $payment_id,
            ),
            array( '%d', '%d', '%s', '%s', '%s', '%d' )
        );
        
        if ( $result === false ) {
            wp_die( __( 'Error adding subscription', 'subscription-consulting-im' ) );
        }
        
        // Redirect back to subscriptions page
        wp_redirect( admin_url( 'admin.php?page=scim-subscriptions&message=1' ) );
        exit;
    }

    /**
     * Update an existing subscription.
     *
     * @since    1.0.0
     */
    public function update_subscription() {
        // Check nonce
        if ( ! isset( $_POST['scim_nonce'] ) || ! wp_verify_nonce( $_POST['scim_nonce'], 'scim_update_subscription' ) ) {
            wp_die( __( 'Security check failed', 'subscription-consulting-im' ) );
        }
        
        // Check permissions
        if ( ! current_user_can( 'manage_options' ) ) {
            wp_die( __( 'You do not have sufficient permissions to perform this action', 'subscription-consulting-im' ) );
        }
        
        // Validate and sanitize input
        $subscription_id = isset( $_POST['subscription_id'] ) ? intval( $_POST['subscription_id'] ) : 0;
        $user_id = isset( $_POST['user_id'] ) ? intval( $_POST['user_id'] ) : 0;
        $plan_id = isset( $_POST['plan_id'] ) ? intval( $_POST['plan_id'] ) : 0;
        $start_date = isset( $_POST['start_date'] ) ? sanitize_text_field( $_POST['start_date'] ) : '';
        $end_date = isset( $_POST['end_date'] ) ? sanitize_text_field( $_POST['end_date'] ) : '';
        $status = isset( $_POST['status'] ) ? sanitize_text_field( $_POST['status'] ) : 'active';
        $payment_id = isset( $_POST['payment_id'] ) ? intval( $_POST['payment_id'] ) : 0;
        
        // Validate required fields
        if ( empty( $subscription_id ) || empty( $user_id ) || empty( $plan_id ) || empty( $start_date ) || empty( $end_date ) ) {
            wp_die( __( 'Please fill in all required fields', 'subscription-consulting-im' ) );
        }
        
        // Update subscription
        global $wpdb;
        
        $table_name = $wpdb->prefix . 'scim_subscriptions';
        
        $result = $wpdb->update(
            $table_name,
            array(
                'user_id' => $user_id,
                'plan_id' => $plan_id,
                'start_date' => $start_date,
                'end_date' => $end_date,
                'status' => $status,
                'payment_id' => $payment_id,
            ),
            array( 'id' => $subscription_id ),
            array( '%d', '%d', '%s', '%s', '%s', '%d' ),
            array( '%d' )
        );
        
        if ( $result === false ) {
            wp_die( __( 'Error updating subscription', 'subscription-consulting-im' ) );
        }
        
        // Redirect back to subscriptions page
        wp_redirect( admin_url( 'admin.php?page=scim-subscriptions&message=2' ) );
        exit;
    }

    /**
     * Delete a subscription.
     *
     * @since    1.0.0
     */
    public function delete_subscription() {
        // Check nonce
        if ( ! isset( $_GET['scim_nonce'] ) || ! wp_verify_nonce( $_GET['scim_nonce'], 'scim_delete_subscription' ) ) {
            wp_die( __( 'Security check failed', 'subscription-consulting-im' ) );
        }
        
        // Check permissions
        if ( ! current_user_can( 'manage_options' ) ) {
            wp_die( __( 'You do not have sufficient permissions to perform this action', 'subscription-consulting-im' ) );
        }
        
        // Validate and sanitize input
        $subscription_id = isset( $_GET['subscription_id'] ) ? intval( $_GET['subscription_id'] ) : 0;
        
        // Validate required fields
        if ( empty( $subscription_id ) ) {
            wp_die( __( 'Invalid subscription ID', 'subscription-consulting-im' ) );
        }
        
        // Delete subscription
        global $wpdb;
        
        $table_name = $wpdb->prefix . 'scim_subscriptions';
        
        $result = $wpdb->delete(
            $table_name,
            array( 'id' => $subscription_id ),
            array( '%d' )
        );
        
        if ( $result === false ) {
            wp_die( __( 'Error deleting subscription', 'subscription-consulting-im' ) );
        }
        
        // Redirect back to subscriptions page
        wp_redirect( admin_url( 'admin.php?page=scim-subscriptions&message=3' ) );
        exit;
    }

    /**
     * Check for expiring subscriptions and send notifications.
     *
     * @since    1.0.0
     */
    public function check_expiring_subscriptions() {
        global $wpdb;
        
        $table_name = $wpdb->prefix . 'scim_subscriptions';
        $plans_table = $wpdb->prefix . 'scim_subscription_plans';
        
        // Get subscriptions expiring in the next 7 days
        $expiry_date = date( 'Y-m-d', strtotime( '+7 days' ) );
        
        $sql = $wpdb->prepare( "SELECT s.*, p.name as plan_name, p.days_per_month, u.user_email, u.display_name
                FROM $table_name s
                LEFT JOIN $plans_table p ON s.plan_id = p.id
                LEFT JOIN {$wpdb->users} u ON s.user_id = u.ID
                WHERE s.status = 'active' AND DATE(s.end_date) = %s", $expiry_date );
        
        $expiring_subscriptions = $wpdb->get_results( $sql );
        
        // Send notifications for each expiring subscription
        foreach ( $expiring_subscriptions as $subscription ) {
            $this->send_expiration_notification( $subscription );
        }
        
        // Update expired subscriptions
        $today = date( 'Y-m-d' );
        
        $wpdb->query( $wpdb->prepare( "UPDATE $table_name SET status = 'expired' WHERE status = 'active' AND DATE(end_date) < %s", $today ) );
    }

    /**
     * Send subscription expiration notification.
     *
     * @since    1.0.0
     * @param    object    $subscription    The subscription object.
     */
    private function send_expiration_notification( $subscription ) {
        $settings = Subscription_Consulting_IM_Settings::get_settings();
        
        $to = $subscription->user_email;
        $subject = sprintf( __( 'Your %s subscription is expiring soon', 'subscription-consulting-im' ), $subscription->plan_name );
        
        $message = sprintf(
            __( 'Hello %s,

Your %s subscription is set to expire on %s.

To renew your subscription and continue enjoying our consulting services, please visit your account dashboard.

Thank you for your business!

Regards,
%s', 'subscription-consulting-im' ),
            $subscription->display_name,
            $subscription->plan_name,
            date_i18n( get_option( 'date_format' ), strtotime( $subscription->end_date ) ),
            $settings['email_sender_name']
        );
        
        $headers = array(
            'Content-Type: text/html; charset=UTF-8',
            'From: ' . $settings['email_sender_name'] . ' <' . $settings['email_sender_address'] . '>',
        );
        
        wp_mail( $to, $subject, $message, $headers );
    }

    /**
     * AJAX handler for getting subscription details.
     *
     * @since    1.0.0
     */
    public function ajax_get_subscription_details() {
        // Check nonce
        if ( ! isset( $_POST['nonce'] ) || ! wp_verify_nonce( $_POST['nonce'], 'scim_public_nonce' ) ) {
            wp_send_json_error( array( 'message' => __( 'Security check failed', 'subscription-consulting-im' ) ) );
        }
        
        // Check if user is logged in
        if ( ! is_user_logged_in() ) {
            wp_send_json_error( array( 'message' => __( 'You must be logged in to view subscription details', 'subscription-consulting-im' ) ) );
        }
        
        $user_id = get_current_user_id();
        
        // Get user's active subscription
        $subscription = $this->get_user_active_subscription( $user_id );
        
        if ( ! $subscription ) {
            wp_send_json_error( array( 'message' => __( 'No active subscription found', 'subscription-consulting-im' ) ) );
        }
        
        // Get remaining days
        $remaining_days = $this->get_remaining_consulting_days( $user_id );
        
        // Prepare response
        $response = array(
            'subscription' => $subscription,
            'remaining_days' => $remaining_days,
            'start_date_formatted' => date_i18n( get_option( 'date_format' ), strtotime( $subscription['start_date'] ) ),
            'end_date_formatted' => date_i18n( get_option( 'date_format' ), strtotime( $subscription['end_date'] ) ),
        );
        
        wp_send_json_success( $response );
    }

    /**
     * Get the number of remaining consulting days for a user.
     *
     * @since    1.0.0
     * @param    int      $user_id    The user ID.
     * @return   int                 The number of remaining consulting days.
     */
    public function get_remaining_consulting_days( $user_id ) {
        global $wpdb;
        
        // error_log("[SCIM Debug] Calculating days left for user: {$user_id}"); // Removed debug log
        
        // Get user's active subscription
        $subscription = $this->get_user_active_subscription( $user_id );
        // error_log("[SCIM Debug] User {$user_id} - Found raw subscription: " . print_r($subscription, true)); // Removed debug log
        
        if ( ! $subscription ) {
            // error_log("[SCIM Debug] User {$user_id} - No active/pending subscription found in scim_subscriptions table."); // Removed debug log
            // error_log("[SCIM Debug] User {$user_id} has no active/pending subscription. Returning 0 days left."); // Removed debug log
            return 0;
        }
        
        // Calculate the current billing period for the subscription
        $plan = $this->get_subscription_plan($subscription['plan_id']);
        // error_log("[SCIM Debug] Plan data: " . print_r($plan, true)); // Removed debug log
        if (!$plan) {
            error_log("[SCIM Error] Could not find plan data for plan ID: {$subscription['plan_id']}"); // Keep error log
            return 0;
        }

        $days_per_month = intval( $plan['days_per_month'] );
        // error_log("[SCIM Debug] Total consultation days based on 'days_per_month' for plan {$plan['id']}: {$days_per_month}"); // Removed debug log

        $period_months = intval($plan['period_months']); // Or determine from subscription data if stored differently
        $start_date = new DateTime($subscription['start_date']);
        $now = new DateTime();

        // Calculate the start and end of the current billing period based on the subscription start date
        $elapsed_months = $start_date->diff($now)->m + ($start_date->diff($now)->y * 12);
        $current_period_start_month_offset = floor($elapsed_months / $period_months) * $period_months;
        
        $current_period_start = clone $start_date;
        $current_period_start->modify("+" . $current_period_start_month_offset . " months");
        
        $current_period_end = clone $current_period_start;
        $current_period_end->modify("+" . $period_months . " months")->modify("-1 day"); // End of the period

        $current_period_start_str = $current_period_start->format('Y-m-d');
        $current_period_end_str = $current_period_end->format('Y-m-d');
        
        // error_log("[SCIM Debug] User {$user_id} - Calculated Period Start: {$current_period_start_str}, Calculated Period End: {$current_period_end_str}"); // Removed debug log
        // error_log("[SCIM Debug] User {$user_id} - Using period: {$current_period_start_str} to {$current_period_end_str}"); // Removed debug log
        
        // Get bookings count for the current calculated billing period
        $consulting_days_table = $wpdb->prefix . 'scim_consulting_days';
        
        $sql = $wpdb->prepare(
            "SELECT COUNT(*) FROM {$consulting_days_table} WHERE user_id = %d AND date >= %s AND date <= %s AND status != 'cancelled'", // Exclude cancelled
            $user_id,
            $current_period_start_str, 
            $current_period_end_str   
        );
        // error_log("[SCIM Debug] User {$user_id} - SQL to count used days: " . $sql); // Removed debug log

        $used_days = (int) $wpdb->get_var($sql);
        // error_log("[SCIM Debug] User {$user_id} - Used days counted in period: {$used_days}"); // Removed debug log
        
        // Calculate remaining days
        $remaining_days = $days_per_month - $used_days;
        // error_log("[SCIM Debug] User {$user_id} - Calculated days left: {$remaining_days} (Total: {$days_per_month} - Used: {$used_days})"); // Removed debug log
        
        // Rollover logic needs adjustment to consider the *actual* previous period dates
        // $settings = Subscription_Consulting_IM_Settings::get_settings();
        // if ( $settings['enable_rollover'] ) { ... } 
        
        return max( 0, $remaining_days );
    }

    /**
     * Add a new subscription plan.
     *
     * @since    1.0.0
     */
    public function add_subscription_plan() {
        // Check nonce
        if ( ! isset( $_POST['scim_nonce'] ) || ! wp_verify_nonce( $_POST['scim_nonce'], 'scim_add_subscription_plan' ) ) {
            wp_die( __( 'Security check failed', 'subscription-consulting-im' ) );
        }
        
        // Check permissions
        if ( ! current_user_can( 'manage_options' ) ) {
            wp_die( __( 'You do not have sufficient permissions to perform this action', 'subscription-consulting-im' ) );
        }
        
        // Validate and sanitize input
        $name = isset( $_POST['name'] ) ? sanitize_text_field( $_POST['name'] ) : '';
        $description = isset( $_POST['description'] ) ? sanitize_textarea_field( $_POST['description'] ) : '';
        $price = isset( $_POST['price'] ) ? floatval( $_POST['price'] ) : 0;
        $period_months = isset( $_POST['period_months'] ) ? intval( $_POST['period_months'] ) : 1;
        $days_per_month = isset( $_POST['days_per_month'] ) ? intval( $_POST['days_per_month'] ) : 1;
        $status = isset( $_POST['status'] ) ? sanitize_text_field( $_POST['status'] ) : 'active';
        
        // Validate required fields
        if ( empty( $name ) || $price <= 0 || $period_months <= 0 || $days_per_month <= 0 ) {
            wp_die( __( 'Please fill in all required fields with valid values', 'subscription-consulting-im' ) );
        }
        
        // Insert subscription plan
        global $wpdb;
        
        $table_name = $wpdb->prefix . 'scim_subscription_plans';
        
        $result = $wpdb->insert(
            $table_name,
            array(
                'name' => $name,
                'description' => $description,
                'price' => $price,
                'period_months' => $period_months,
                'days_per_month' => $days_per_month,
                'status' => $status,
            ),
            array( '%s', '%s', '%f', '%d', '%d', '%s' )
        );
        
        if ( $result === false ) {
            wp_die( __( 'Error adding subscription plan', 'subscription-consulting-im' ) );
        }
        
        // Redirect back to subscription plans page
        wp_redirect( admin_url( 'admin.php?page=scim-subscription-plans&message=1' ) );
        exit;
    }

    /**
     * Update an existing subscription plan.
     *
     * @since    1.0.0
     */
    public function update_subscription_plan() {
        // Check nonce
        if ( ! isset( $_POST['scim_nonce'] ) || ! wp_verify_nonce( $_POST['scim_nonce'], 'scim_update_subscription_plan' ) ) {
            wp_die( __( 'Security check failed', 'subscription-consulting-im' ) );
        }
        
        // Check permissions
        if ( ! current_user_can( 'manage_options' ) ) {
            wp_die( __( 'You do not have sufficient permissions to perform this action', 'subscription-consulting-im' ) );
        }
        
        // Validate and sanitize input
        $plan_id = isset( $_POST['plan_id'] ) ? intval( $_POST['plan_id'] ) : 0;
        $name = isset( $_POST['name'] ) ? sanitize_text_field( $_POST['name'] ) : '';
        $description = isset( $_POST['description'] ) ? sanitize_textarea_field( $_POST['description'] ) : '';
        $price = isset( $_POST['price'] ) ? floatval( $_POST['price'] ) : 0;
        $period_months = isset( $_POST['period_months'] ) ? intval( $_POST['period_months'] ) : 1;
        $days_per_month = isset( $_POST['days_per_month'] ) ? intval( $_POST['days_per_month'] ) : 1;
        $status = isset( $_POST['status'] ) ? sanitize_text_field( $_POST['status'] ) : 'active';
        
        // Validate required fields
        if ( empty( $plan_id ) || empty( $name ) || $price <= 0 || $period_months <= 0 || $days_per_month <= 0 ) {
            wp_die( __( 'Please fill in all required fields with valid values', 'subscription-consulting-im' ) );
        }
        
        // Update subscription plan
        global $wpdb;
        
        $table_name = $wpdb->prefix . 'scim_subscription_plans';
        
        $result = $wpdb->update(
            $table_name,
            array(
                'name' => $name,
                'description' => $description,
                'price' => $price,
                'period_months' => $period_months,
                'days_per_month' => $days_per_month,
                'status' => $status,
            ),
            array( 'id' => $plan_id ),
            array( '%s', '%s', '%f', '%d', '%d', '%s' ),
            array( '%d' )
        );
        
        if ( $result === false ) {
            wp_die( __( 'Error updating subscription plan', 'subscription-consulting-im' ) );
        }
        
        // Redirect back to subscription plans page
        wp_redirect( admin_url( 'admin.php?page=scim-subscription-plans&message=2' ) );
        exit;
    }

    /**
     * Delete a subscription plan.
     *
     * @since    1.0.0
     */
    public function delete_subscription_plan() {
        // Check nonce
        if ( ! isset( $_GET['scim_nonce'] ) || ! wp_verify_nonce( $_GET['scim_nonce'], 'scim_delete_subscription_plan' ) ) {
            wp_die( __( 'Security check failed', 'subscription-consulting-im' ) );
        }
        
        // Check permissions
        if ( ! current_user_can( 'manage_options' ) ) {
            wp_die( __( 'You do not have sufficient permissions to perform this action', 'subscription-consulting-im' ) );
        }
        
        // Validate and sanitize input
        $plan_id = isset( $_GET['plan_id'] ) ? intval( $_GET['plan_id'] ) : 0;
        
        // Validate required fields
        if ( empty( $plan_id ) ) {
            wp_die( __( 'Invalid subscription plan ID', 'subscription-consulting-im' ) );
        }
        
        // Check if plan is in use
        global $wpdb;
        
        $subscriptions_table = $wpdb->prefix . 'scim_subscriptions';
        
        $in_use = $wpdb->get_var( $wpdb->prepare( "SELECT COUNT(*) FROM $subscriptions_table WHERE plan_id = %d", $plan_id ) );
        
        if ( $in_use > 0 ) {
            wp_die( __( 'This subscription plan cannot be deleted because it is currently in use by one or more subscriptions.', 'subscription-consulting-im' ) );
        }
        
        // Delete subscription plan
        $table_name = $wpdb->prefix . 'scim_subscription_plans';
        
        $result = $wpdb->delete(
            $table_name,
            array( 'id' => $plan_id ),
            array( '%d' )
        );
        
        if ( $result === false ) {
            wp_die( __( 'Error deleting subscription plan', 'subscription-consulting-im' ) );
        }
        
        // Redirect back to subscription plans page
        wp_redirect( admin_url( 'admin.php?page=scim-subscription-plans&message=3' ) );
        exit;
    }
} 