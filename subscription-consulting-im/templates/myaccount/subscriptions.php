<?php
/**
 * My Account Subscriptions template.
 *
 * @package    Subscription_Consulting_IM
 * @subpackage Subscription_Consulting_IM/templates/myaccount
 */

// Exit if accessed directly.
if ( ! defined( 'ABSPATH' ) ) {
    exit;
}
?>

<div class="scim-subscriptions">
    <h2><?php esc_html_e( 'My Consulting Subscriptions', 'subscription-consulting-im' ); ?></h2>
    
    <?php if ( $subscription ) : ?>
        <div class="scim-subscription-details">
            <h3><?php esc_html_e( 'Active Subscription', 'subscription-consulting-im' ); ?></h3>
            
            <table class="woocommerce-table scim-subscription-table">
                <tbody>
                    <tr>
                        <th><?php esc_html_e( 'Plan', 'subscription-consulting-im' ); ?></th>
                        <td><?php echo esc_html( $subscription['plan_name'] ); ?></td>
                    </tr>
                    <tr>
                        <th><?php esc_html_e( 'Start Date', 'subscription-consulting-im' ); ?></th>
                        <td><?php echo esc_html( date_i18n( get_option( 'date_format' ), strtotime( $subscription['start_date'] ) ) ); ?></td>
                    </tr>
                    <tr>
                        <th><?php esc_html_e( 'End Date', 'subscription-consulting-im' ); ?></th>
                        <td><?php echo esc_html( date_i18n( get_option( 'date_format' ), strtotime( $subscription['end_date'] ) ) ); ?></td>
                    </tr>
                    <tr>
                        <th><?php esc_html_e( 'Status', 'subscription-consulting-im' ); ?></th>
                        <td><span class="scim-subscription-status scim-subscription-status-<?php echo esc_attr( $subscription['status'] ); ?>"><?php echo esc_html( ucfirst( $subscription['status'] ) ); ?></span></td>
                    </tr>
                    <tr>
                        <th><?php esc_html_e( 'Consulting Days per Month', 'subscription-consulting-im' ); ?></th>
                        <td><?php echo esc_html( $subscription['days_per_month'] ); ?></td>
                    </tr>
                    <tr>
                        <th><?php _e('Remaining Days This Month:', 'subscription-consulting-im'); ?></th>
                        <td id="scim-remaining-days"><?php echo esc_html($remaining_days); ?></td>
                    </tr>
                </tbody>
            </table>
            
            <div class="scim-consulting-days">
                <h3><?php esc_html_e( 'My Consulting Days', 'subscription-consulting-im' ); ?></h3>
                
                <?php if ( ! empty( $consulting_days ) ) : ?>
                    <table class="woocommerce-table scim-consulting-days-table">
                        <thead>
                            <tr>
                                <th><?php esc_html_e( 'Date', 'subscription-consulting-im' ); ?></th>
                                <th><?php esc_html_e( 'Consultant', 'subscription-consulting-im' ); ?></th>
                                <th><?php esc_html_e( 'Status', 'subscription-consulting-im' ); ?></th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ( $consulting_days as $day ) : ?>
                                <tr>
                                    <td><?php echo esc_html( date_i18n( get_option( 'date_format' ), strtotime( $day['date'] ) ) ); ?></td>
                                    <td>
                                        <?php 
                                        // Get consultant name
                                        global $wpdb;
                                        $consultant_table = $wpdb->prefix . 'scim_consultants';
                                        $consultant = $wpdb->get_row( $wpdb->prepare( "SELECT name FROM $consultant_table WHERE id = %d", $day['consultant_id'] ), ARRAY_A );
                                        echo esc_html( $consultant ? $consultant['name'] : __( 'Unknown', 'subscription-consulting-im' ) );
                                        ?>
                                    </td>
                                    <td><span class="scim-consulting-day-status scim-consulting-day-status-<?php echo esc_attr( $day['status'] ); ?>"><?php echo esc_html( ucfirst( $day['status'] ) ); ?></span></td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                <?php elseif ( ! empty( $bookings ) ) : ?>
                    <h3><?php esc_html_e( 'My Bookings', 'subscription-consulting-im' ); ?></h3>
                    <table class="woocommerce-table scim-bookings-table">
                        <thead>
                            <tr>
                                <th><?php esc_html_e( 'Date', 'subscription-consulting-im' ); ?></th>
                                <th><?php esc_html_e( 'Consultant', 'subscription-consulting-im' ); ?></th>
                                <th><?php esc_html_e( 'Status', 'subscription-consulting-im' ); ?></th>
                                <th><?php esc_html_e( 'Message', 'subscription-consulting-im' ); ?></th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ( $bookings as $booking ) : ?>
                                <tr>
                                    <td><?php echo esc_html( date_i18n( get_option( 'date_format' ), strtotime( $booking['booking_date'] ) ) ); ?></td>
                                    <td><?php echo esc_html( $booking['consultant_name'] ?? __( 'Unknown', 'subscription-consulting-im' ) ); ?></td>
                                    <td><span class="scim-booking-status scim-booking-status-<?php echo esc_attr( $booking['status'] ); ?>"><?php echo esc_html( ucfirst( $booking['status'] ) ); ?></span></td>
                                    <td><?php echo esc_html( $booking['message'] ? wp_trim_words( $booking['message'], 10, '...' ) : '-' ); ?></td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                <?php else : ?>
                    <p><?php esc_html_e( 'You have not booked any consulting days yet.', 'subscription-consulting-im' ); ?></p>
                <?php endif; ?>
                
                <div class="scim-book-consultant">
                    <a href="<?php echo esc_url( home_url( '/book-consultant/' ) ); ?>" class="button"><?php esc_html_e( 'Book a Consultant', 'subscription-consulting-im' ); ?></a>
                </div>
            </div>
        </div>
    <?php else : ?>
        <p><?php esc_html_e( 'You do not have any active consulting subscriptions.', 'subscription-consulting-im' ); ?></p>
        
        <div class="scim-subscribe">
            <a href="<?php echo esc_url( home_url( '/shop/' ) ); ?>" class="button"><?php esc_html_e( 'Browse Subscription Plans', 'subscription-consulting-im' ); ?></a>
        </div>
    <?php endif; ?>
</div>

<style>
    .scim-subscription-table,
    .scim-consulting-days-table,
    .scim-bookings-table {
        width: 100%;
        border-collapse: collapse;
        margin-bottom: 20px;
    }
    
    .scim-subscription-table th,
    .scim-subscription-table td,
    .scim-consulting-days-table th,
    .scim-consulting-days-table td,
    .scim-bookings-table th,
    .scim-bookings-table td {
        padding: 10px;
        border: 1px solid #ddd;
    }
    
    .scim-subscription-table th,
    .scim-consulting-days-table th,
    .scim-bookings-table th {
        background-color: #f5f5f5;
        text-align: left;
    }
    
    .scim-subscription-status,
    .scim-consulting-day-status,
    .scim-booking-status {
        display: inline-block;
        padding: 3px 8px;
        border-radius: 3px;
        font-size: 12px;
        font-weight: bold;
    }
    
    .scim-subscription-status-active,
    .scim-consulting-day-status-completed,
    .scim-booking-status-confirmed {
        background-color: #dff0d8;
        color: #3c763d;
    }
    
    .scim-subscription-status-expired,
    .scim-subscription-status-cancelled,
    .scim-consulting-day-status-cancelled,
    .scim-booking-status-cancelled {
        background-color: #f2dede;
        color: #a94442;
    }
    
    .scim-consulting-day-status-scheduled,
    .scim-booking-status-pending {
        background-color: #d9edf7;
        color: #31708f;
    }
    
    .scim-book-consultant,
    .scim-subscribe {
        margin-top: 20px;
    }
</style> 