<?php
/**
 * Fired when the plugin is uninstalled.
 *
 * @package    Subscription_Consulting_IM
 */

// If uninstall not called from WordPress, then exit.
if ( ! defined( 'WP_UNINSTALL_PLUGIN' ) ) {
    exit;
}

global $wpdb;

// Check if the user wants to delete data.
$delete_data = get_option( 'scim_delete_data_on_uninstall', 'no' );

if ( 'yes' === $delete_data ) {
    // Define table names
    $subscriptions_table = $wpdb->prefix . 'scim_subscriptions';
    $subscription_plans_table = $wpdb->prefix . 'scim_subscription_plans';
    $consultants_table = $wpdb->prefix . 'scim_consultants';
    $consulting_days_table = $wpdb->prefix . 'scim_consulting_days';
    $consultant_categories_table = $wpdb->prefix . 'scim_consultant_categories';
    // Add the bookings table if it was ever used/created
    $bookings_table = $wpdb->prefix . 'scim_bookings'; 

    // Drop custom tables
    $wpdb->query( "DROP TABLE IF EXISTS {$consulting_days_table}" );
    $wpdb->query( "DROP TABLE IF EXISTS {$consultants_table}" );
    $wpdb->query( "DROP TABLE IF EXISTS {$subscriptions_table}" );
    $wpdb->query( "DROP TABLE IF EXISTS {$subscription_plans_table}" );
    $wpdb->query( "DROP TABLE IF EXISTS {$consultant_categories_table}" );
    $wpdb->query( "DROP TABLE IF EXISTS {$bookings_table}" ); // Drop bookings table too

    // Delete options
    delete_option( 'scim_db_version' );
    delete_option( 'scim_plugin_version' );
    delete_option( 'scim_settings' ); // Delete main settings array
    delete_option( 'scim_delete_data_on_uninstall' );
    // Delete any other options the plugin might have saved...
    delete_option( 'scim_expiration_notification_days' );
    delete_option( 'scim_notification_email_subject' );
    delete_option( 'scim_notification_email_content' );
    delete_option( 'scim_booking_confirmation_subject' );
    delete_option( 'scim_booking_confirmation_content' );
    delete_option( 'scim_enable_woocommerce_integration' );
    delete_option( 'scim_subscription_page_id' );
    delete_option( 'scim_booking_page_id' );

    // Clear scheduled hooks (optional but good practice)
    wp_clear_scheduled_hook( 'scim_daily_subscription_check' );
    wp_clear_scheduled_hook( 'scim_monthly_days_reset' );

}
?> 