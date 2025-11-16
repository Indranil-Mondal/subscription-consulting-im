<?php
/**
 * Fired during plugin deactivation.
 *
 * @link       https://example.com
 * @since      1.0.0
 *
 * @package    Subscription_Consulting_IM
 * @subpackage Subscription_Consulting_IM/includes
 */

/**
 * Fired during plugin deactivation.
 *
 * This class defines all code necessary to run during the plugin's deactivation.
 *
 * @since      1.0.0
 * @package    Subscription_Consulting_IM
 * @subpackage Subscription_Consulting_IM/includes
 * @author     Your Name <email@example.com>
 */
class Subscription_Consulting_IM_Deactivator {

    /**
     * Perform tasks during plugin deactivation.
     *
     * @since    1.0.0
     */
    public static function deactivate() {
        // Clear any scheduled events
        wp_clear_scheduled_hook( 'scim_daily_subscription_check' );
        wp_clear_scheduled_hook( 'scim_monthly_days_reset' );
        
        // We don't delete the database tables here to preserve user data
        // If you want to remove tables on deactivation, uncomment the code below
        
        /*
        global $wpdb;
        
        $wpdb->query( "DROP TABLE IF EXISTS {$wpdb->prefix}scim_consulting_days" );
        $wpdb->query( "DROP TABLE IF EXISTS {$wpdb->prefix}scim_consultants" );
        $wpdb->query( "DROP TABLE IF EXISTS {$wpdb->prefix}scim_subscriptions" );
        $wpdb->query( "DROP TABLE IF EXISTS {$wpdb->prefix}scim_subscription_plans" );
        
        delete_option( 'scim_db_version' );
        */
    }
} 