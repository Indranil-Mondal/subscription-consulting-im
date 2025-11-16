<?php
/**
 * Admin Dashboard template.
 *
 * @package    Subscription_Consulting_IM
 * @subpackage Subscription_Consulting_IM/templates/admin
 */

// Exit if accessed directly.
if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

// Get subscription manager
$subscription_manager = new Subscription_Consulting_IM_Subscription_Manager();
$consultant_manager = new Subscription_Consulting_IM_Consultant_Manager();
$consulting_days_manager = new Subscription_Consulting_IM_Consulting_Days_Manager();

// Get counts
global $wpdb;
$subscriptions_table = $wpdb->prefix . 'scim_subscriptions';
$consultants_table = $wpdb->prefix . 'scim_consultants';
$consulting_days_table = $wpdb->prefix . 'scim_consulting_days';

$active_subscriptions_count = $wpdb->get_var( "SELECT COUNT(*) FROM $subscriptions_table WHERE status = 'active'" );
$consultants_count = $wpdb->get_var( "SELECT COUNT(*) FROM $consultants_table" );
$upcoming_consulting_days_count = $wpdb->get_var( "SELECT COUNT(*) FROM $consulting_days_table WHERE date >= CURDATE() AND status = 'scheduled'" );

// Get recent subscriptions
$recent_subscriptions = $wpdb->get_results( "SELECT * FROM $subscriptions_table ORDER BY created_at DESC LIMIT 5", ARRAY_A );

// Get upcoming consulting days
$upcoming_consulting_days = $wpdb->get_results( "SELECT * FROM $consulting_days_table WHERE date >= CURDATE() AND status = 'scheduled' ORDER BY date ASC LIMIT 5", ARRAY_A );
?>

<div class="wrap">
    <h1><?php esc_html_e( 'Subscription Consulting Dashboard', 'subscription-consulting-im' ); ?></h1>
    
    <div class="scim-dashboard-widgets">
        <div class="scim-dashboard-widget">
            <h2><?php esc_html_e( 'Overview', 'subscription-consulting-im' ); ?></h2>
            <div class="scim-dashboard-stats">
                <div class="scim-dashboard-stat">
                    <span class="scim-dashboard-stat-number"><?php echo esc_html( $active_subscriptions_count ); ?></span>
                    <span class="scim-dashboard-stat-label"><?php esc_html_e( 'Active Subscriptions', 'subscription-consulting-im' ); ?></span>
                </div>
                <div class="scim-dashboard-stat">
                    <span class="scim-dashboard-stat-number"><?php echo esc_html( $consultants_count ); ?></span>
                    <span class="scim-dashboard-stat-label"><?php esc_html_e( 'Consultants', 'subscription-consulting-im' ); ?></span>
                </div>
                <div class="scim-dashboard-stat">
                    <span class="scim-dashboard-stat-number"><?php echo esc_html( $upcoming_consulting_days_count ); ?></span>
                    <span class="scim-dashboard-stat-label"><?php esc_html_e( 'Upcoming Consulting Days', 'subscription-consulting-im' ); ?></span>
                </div>
            </div>
        </div>
        
        <div class="scim-dashboard-widget">
            <h2><?php esc_html_e( 'Recent Subscriptions', 'subscription-consulting-im' ); ?></h2>
            <?php if ( ! empty( $recent_subscriptions ) ) : ?>
                <table class="widefat">
                    <thead>
                        <tr>
                            <th><?php esc_html_e( 'User', 'subscription-consulting-im' ); ?></th>
                            <th><?php esc_html_e( 'Plan', 'subscription-consulting-im' ); ?></th>
                            <th><?php esc_html_e( 'Start Date', 'subscription-consulting-im' ); ?></th>
                            <th><?php esc_html_e( 'End Date', 'subscription-consulting-im' ); ?></th>
                            <th><?php esc_html_e( 'Status', 'subscription-consulting-im' ); ?></th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ( $recent_subscriptions as $subscription ) : 
                            $user = get_userdata( $subscription['user_id'] );
                            $plan = $subscription_manager->get_subscription_plan( $subscription['plan_id'] );
                        ?>
                            <tr>
                                <td><?php echo esc_html( $user ? $user->display_name : __( 'Unknown', 'subscription-consulting-im' ) ); ?></td>
                                <td><?php echo esc_html( $plan ? $plan['name'] : __( 'Unknown', 'subscription-consulting-im' ) ); ?></td>
                                <td><?php echo esc_html( date_i18n( get_option( 'date_format' ), strtotime( $subscription['start_date'] ) ) ); ?></td>
                                <td><?php echo esc_html( date_i18n( get_option( 'date_format' ), strtotime( $subscription['end_date'] ) ) ); ?></td>
                                <td><span class="scim-status scim-status-<?php echo esc_attr( $subscription['status'] ); ?>"><?php echo esc_html( ucfirst( $subscription['status'] ) ); ?></span></td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
                <p class="scim-dashboard-more">
                    <a href="<?php echo esc_url( admin_url( 'admin.php?page=scim-subscriptions' ) ); ?>" class="button"><?php esc_html_e( 'View All Subscriptions', 'subscription-consulting-im' ); ?></a>
                </p>
            <?php else : ?>
                <p><?php esc_html_e( 'No subscriptions found.', 'subscription-consulting-im' ); ?></p>
            <?php endif; ?>
        </div>
        
        <div class="scim-dashboard-widget">
            <h2><?php esc_html_e( 'Upcoming Consulting Days', 'subscription-consulting-im' ); ?></h2>
            <?php if ( ! empty( $upcoming_consulting_days ) ) : ?>
                <table class="widefat">
                    <thead>
                        <tr>
                            <th><?php esc_html_e( 'Date', 'subscription-consulting-im' ); ?></th>
                            <th><?php esc_html_e( 'User', 'subscription-consulting-im' ); ?></th>
                            <th><?php esc_html_e( 'Consultant', 'subscription-consulting-im' ); ?></th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ( $upcoming_consulting_days as $day ) : 
                            // Get subscription
                            $subscription = $subscription_manager->get_subscription( $day['subscription_id'] );
                            $user = $subscription ? get_userdata( $subscription['user_id'] ) : null;
                            
                            // Get consultant
                            $consultant = $consultant_manager->get_consultant( $day['consultant_id'] );
                        ?>
                            <tr>
                                <td><?php echo esc_html( date_i18n( get_option( 'date_format' ), strtotime( $day['date'] ) ) ); ?></td>
                                <td><?php echo esc_html( $user ? $user->display_name : __( 'Unknown', 'subscription-consulting-im' ) ); ?></td>
                                <td><?php echo esc_html( $consultant ? $consultant['name'] : __( 'Unknown', 'subscription-consulting-im' ) ); ?></td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
                <p class="scim-dashboard-more">
                    <a href="<?php echo esc_url( admin_url( 'admin.php?page=scim-consulting-days' ) ); ?>" class="button"><?php esc_html_e( 'View All Consulting Days', 'subscription-consulting-im' ); ?></a>
                </p>
            <?php else : ?>
                <p><?php esc_html_e( 'No upcoming consulting days found.', 'subscription-consulting-im' ); ?></p>
            <?php endif; ?>
        </div>
    </div>
</div>

<style>
    .scim-dashboard-widgets {
        display: flex;
        flex-wrap: wrap;
        margin: 0 -10px;
    }
    
    .scim-dashboard-widget {
        flex: 1 1 calc(50% - 20px);
        margin: 10px;
        background-color: #fff;
        border: 1px solid #ccd0d4;
        box-shadow: 0 1px 1px rgba(0, 0, 0, 0.04);
        padding: 15px;
        box-sizing: border-box;
        min-width: 300px;
    }
    
    .scim-dashboard-widget h2 {
        margin-top: 0;
        padding-bottom: 10px;
        border-bottom: 1px solid #eee;
    }
    
    .scim-dashboard-stats {
        display: flex;
        justify-content: space-between;
        margin: 0 -10px;
    }
    
    .scim-dashboard-stat {
        flex: 1;
        margin: 10px;
        padding: 15px;
        background-color: #f9f9f9;
        border: 1px solid #eee;
        text-align: center;
    }
    
    .scim-dashboard-stat-number {
        display: block;
        font-size: 24px;
        font-weight: bold;
        margin-bottom: 5px;
    }
    
    .scim-dashboard-stat-label {
        display: block;
        font-size: 14px;
        color: #666;
    }
    
    .scim-dashboard-more {
        margin-top: 15px;
        text-align: right;
    }
    
    .scim-status {
        display: inline-block;
        padding: 3px 8px;
        border-radius: 3px;
        font-size: 12px;
        font-weight: bold;
    }
    
    .scim-status-active {
        background-color: #dff0d8;
        color: #3c763d;
    }
    
    .scim-status-expired,
    .scim-status-cancelled {
        background-color: #f2dede;
        color: #a94442;
    }
    
    @media screen and (max-width: 782px) {
        .scim-dashboard-widget {
            flex: 1 1 100%;
        }
        
        .scim-dashboard-stats {
            flex-direction: column;
        }
    }
</style> 