<?php
/**
 * Public User Dashboard template.
 *
 * @package    Subscription_Consulting_IM
 * @subpackage Subscription_Consulting_IM/templates/public
 */

// Exit if accessed directly.
if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

// Get current user
$user_id = get_current_user_id();

// Get manager classes
$subscription_manager = new Subscription_Consulting_IM_Subscription_Manager();
$consulting_days_manager = new Subscription_Consulting_IM_Consulting_Days_Manager();
$scim_public = new Subscription_Consulting_IM_Public('subscription-consulting-im', '1.0.0');

// Get user's active subscription
$subscription = $subscription_manager->get_user_active_subscription( $user_id );

// Get user's bookings
$bookings = $scim_public->get_user_bookings($user_id);

// Get remaining days
$remaining_days = 0;
if ($subscription) {
    $remaining_days = $subscription_manager->get_remaining_consulting_days( $user_id );
}
?>

<div class="scim-user-dashboard">
    <h2><?php esc_html_e('My Consulting Dashboard', 'subscription-consulting-im'); ?></h2>
    
    <div class="scim-dashboard-section">
        <h3><?php esc_html_e('Subscription Status', 'subscription-consulting-im'); ?></h3>
        
        <?php if ($subscription): ?>
            <div class="scim-subscription-info">
                <div class="scim-subscription-status scim-subscription-status-<?php echo esc_attr($subscription['status']); ?>">
                    <?php esc_html_e('Active Subscription', 'subscription-consulting-im'); ?>
                </div>
                
                <div class="scim-subscription-details">
                    <div class="scim-detail">
                        <span class="scim-label"><?php esc_html_e('Plan:', 'subscription-consulting-im'); ?></span>
                        <span class="scim-value"><?php echo esc_html($subscription['plan_name']); ?></span>
                    </div>
                    
                    <div class="scim-detail">
                        <span class="scim-label"><?php esc_html_e('Start Date:', 'subscription-consulting-im'); ?></span>
                        <span class="scim-value"><?php echo esc_html(date_i18n(get_option('date_format'), strtotime($subscription['start_date']))); ?></span>
                    </div>
                    
                    <div class="scim-detail">
                        <span class="scim-label"><?php esc_html_e('End Date:', 'subscription-consulting-im'); ?></span>
                        <span class="scim-value"><?php echo esc_html(date_i18n(get_option('date_format'), strtotime($subscription['end_date']))); ?></span>
                    </div>
                    
                    <div class="scim-detail">
                        <span class="scim-label"><?php esc_html_e('Consulting Days Left:', 'subscription-consulting-im'); ?></span>
                        <span class="scim-value"><?php echo esc_html($remaining_days); ?></span>
                    </div>
                </div>
            </div>
        <?php else: ?>
            <div class="scim-no-subscription">
                <p><?php esc_html_e('You do not have an active subscription.', 'subscription-consulting-im'); ?></p>
                <a href="<?php echo esc_url(home_url('/subscription-plans/')); ?>" class="scim-button"><?php esc_html_e('View Subscription Plans', 'subscription-consulting-im'); ?></a>
            </div>
        <?php endif; ?>
    </div>
    
    <div class="scim-dashboard-section">
        <h3><?php esc_html_e('My Bookings', 'subscription-consulting-im'); ?></h3>
        
        <?php if (!empty($bookings)): ?>
            <div class="scim-bookings-list">
                <table class="scim-bookings-table">
                    <thead>
                        <tr>
                            <th><?php esc_html_e('Date', 'subscription-consulting-im'); ?></th>
                            <th><?php esc_html_e('Consultant', 'subscription-consulting-im'); ?></th>
                            <th><?php esc_html_e('Status', 'subscription-consulting-im'); ?></th>
                            <th><?php esc_html_e('Message', 'subscription-consulting-im'); ?></th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($bookings as $booking): ?>
                            <tr>
                                <td><?php echo esc_html(date_i18n(get_option('date_format'), strtotime($booking['booking_date']))); ?></td>
                                <td><?php echo esc_html($booking['consultant_name'] ?? __('Unknown', 'subscription-consulting-im')); ?></td>
                                <td>
                                    <span class="scim-booking-status scim-booking-status-<?php echo esc_attr($booking['status']); ?>">
                                        <?php echo esc_html(ucfirst($booking['status'])); ?>
                                    </span>
                                </td>
                                <td><?php echo esc_html($booking['message'] ? wp_trim_words($booking['message'], 10, '...') : '—'); ?></td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        <?php else: ?>
            <div class="scim-no-bookings">
                <p><?php esc_html_e('You have not made any bookings yet.', 'subscription-consulting-im'); ?></p>
                <?php if ($subscription && $remaining_days > 0): ?>
                    <a href="<?php echo esc_url(home_url('/consultants/')); ?>" class="scim-button"><?php esc_html_e('Book a Consultation', 'subscription-consulting-im'); ?></a>
                <?php endif; ?>
            </div>
        <?php endif; ?>
    </div>
</div>

<style>
    .scim-user-dashboard {
        max-width: 1200px;
        margin: 0 auto;
        padding: 2em 0;
        font-family: -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, Oxygen-Sans, Ubuntu, Cantarell, "Helvetica Neue", sans-serif;
    }
    
    .scim-dashboard-section {
        margin-bottom: 3em;
        padding: 2em;
        background-color: #fff;
        border-radius: 10px;
        box-shadow: 0 5px 15px rgba(0,0,0,0.05);
    }
    
    .scim-dashboard-section h3 {
        margin-top: 0;
        margin-bottom: 1.5em;
        color: var(--scim-primary-color, #2c3e50);
        border-bottom: 2px solid #f0f0f0;
        padding-bottom: 0.5em;
    }
    
    .scim-subscription-info {
        display: flex;
        flex-direction: column;
        gap: 1.5em;
    }
    
    .scim-subscription-status {
        display: inline-block;
        padding: 0.5em 1em;
        border-radius: 30px;
        font-weight: 600;
        font-size: 0.9em;
        text-align: center;
        background-color: #dff0d8;
        color: #3c763d;
    }
    
    .scim-subscription-details {
        display: grid;
        grid-template-columns: repeat(auto-fill, minmax(250px, 1fr));
        gap: 1em;
    }
    
    .scim-detail {
        background-color: #f9f9f9;
        padding: 1em;
        border-radius: 6px;
    }
    
    .scim-label {
        display: block;
        font-weight: 600;
        margin-bottom: 0.3em;
        color: #555;
        font-size: 0.9em;
    }
    
    .scim-value {
        font-size: 1.1em;
        color: #333;
    }
    
    .scim-no-subscription,
    .scim-no-bookings {
        text-align: center;
        padding: 2em;
        background-color: #f8f9fa;
        border-radius: 6px;
    }
    
    .scim-button {
        display: inline-block;
        padding: 0.6em 1.2em;
        margin-top: 1em;
        background-color: var(--scim-accent-color, #1abc9c);
        color: white !important;
        text-decoration: none;
        border-radius: 4px;
        font-weight: 600;
        transition: all 0.3s ease;
    }
    
    .scim-button:hover {
        background-color: var(--scim-primary-color, #2c3e50);
        transform: translateY(-2px);
    }
    
    /* Bookings table */
    .scim-bookings-table {
        width: 100%;
        border-collapse: collapse;
        margin-top: 1em;
    }
    
    .scim-bookings-table th,
    .scim-bookings-table td {
        padding: 1em;
        text-align: left;
        border-bottom: 1px solid #eee;
    }
    
    .scim-bookings-table th {
        background-color: #f5f5f5;
        font-weight: 600;
        color: #555;
    }
    
    .scim-booking-status {
        display: inline-block;
        padding: 0.3em 0.8em;
        border-radius: 20px;
        font-size: 0.85em;
        font-weight: 600;
    }
    
    .scim-booking-status-confirmed {
        background-color: #dff0d8;
        color: #3c763d;
    }
    
    .scim-booking-status-pending {
        background-color: #d9edf7;
        color: #31708f;
    }
    
    .scim-booking-status-cancelled {
        background-color: #f2dede;
        color: #a94442;
    }
    
    /* Responsive */
    @media (max-width: 768px) {
        .scim-subscription-details {
            grid-template-columns: 1fr;
        }
        
        .scim-bookings-table thead {
            display: none;
        }
        
        .scim-bookings-table tbody tr {
            display: block;
            margin-bottom: 1.5em;
            border: 1px solid #ddd;
            border-radius: 6px;
            overflow: hidden;
        }
        
        .scim-bookings-table tbody td {
            display: block;
            padding: 0.8em 1em;
            text-align: right;
            border-bottom: 1px solid #eee;
        }
        
        .scim-bookings-table tbody td:before {
            content: attr(data-label);
            float: left;
            font-weight: 600;
            color: #555;
        }
    }
</style> 