<?php
/**
 * Admin Reports template.
 *
 * @package    Subscription_Consulting_IM
 * @subpackage Subscription_Consulting_IM/templates/admin
 */

// Exit if accessed directly.
if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

// Get managers
$subscription_manager = new Subscription_Consulting_IM_Subscription_Manager();
$consultant_manager = new Subscription_Consulting_IM_Consultant_Manager();
$consulting_days_manager = new Subscription_Consulting_IM_Consulting_Days_Manager();

// Get current date and time
$current_date = current_time('Y-m-d');
$current_month = date('m', strtotime($current_date));
$current_year = date('Y', strtotime($current_date));

// Get start and end dates for filtering
$start_date = isset($_GET['start_date']) ? sanitize_text_field($_GET['start_date']) : date('Y-m-01', strtotime($current_date));
$end_date = isset($_GET['end_date']) ? sanitize_text_field($_GET['end_date']) : date('Y-m-t', strtotime($current_date));

// Get data for reports
global $wpdb;
$subscriptions_table = $wpdb->prefix . 'scim_subscriptions';
$subscription_plans_table = $wpdb->prefix . 'scim_subscription_plans';
$consultants_table = $wpdb->prefix . 'scim_consultants';
$consulting_days_table = $wpdb->prefix . 'scim_consulting_days';

// Subscription statistics
$active_subscriptions_count = $wpdb->get_var("SELECT COUNT(*) FROM $subscriptions_table WHERE status = 'active'");
$expired_subscriptions_count = $wpdb->get_var("SELECT COUNT(*) FROM $subscriptions_table WHERE status = 'expired'");
$cancelled_subscriptions_count = $wpdb->get_var("SELECT COUNT(*) FROM $subscriptions_table WHERE status = 'cancelled'");
$total_subscriptions_count = $active_subscriptions_count + $expired_subscriptions_count + $cancelled_subscriptions_count;

// Consulting days statistics
$scheduled_days_count = $wpdb->get_var("SELECT COUNT(*) FROM $consulting_days_table WHERE status = 'scheduled' AND date BETWEEN '$start_date' AND '$end_date'");
$completed_days_count = $wpdb->get_var("SELECT COUNT(*) FROM $consulting_days_table WHERE status = 'completed' AND date BETWEEN '$start_date' AND '$end_date'");
$cancelled_days_count = $wpdb->get_var("SELECT COUNT(*) FROM $consulting_days_table WHERE status = 'cancelled' AND date BETWEEN '$start_date' AND '$end_date'");
$total_days_count = $scheduled_days_count + $completed_days_count + $cancelled_days_count;

// Bookings statistics
$bookings_table = $wpdb->prefix . 'scim_bookings';
$bookings_table_exists = $wpdb->get_var("SHOW TABLES LIKE '$bookings_table'") === $bookings_table;

if ($bookings_table_exists) {
    $pending_bookings_count = $wpdb->get_var("SELECT COUNT(*) FROM $bookings_table WHERE status = 'pending' AND booking_date BETWEEN '$start_date' AND '$end_date'");
    $confirmed_bookings_count = $wpdb->get_var("SELECT COUNT(*) FROM $bookings_table WHERE status = 'confirmed' AND booking_date BETWEEN '$start_date' AND '$end_date'");
    $cancelled_bookings_count = $wpdb->get_var("SELECT COUNT(*) FROM $bookings_table WHERE status = 'cancelled' AND booking_date BETWEEN '$start_date' AND '$end_date'");
    $total_bookings_count = $pending_bookings_count + $confirmed_bookings_count + $cancelled_bookings_count;
    
    // Most active consultants based on bookings
    $most_active_consultants = $wpdb->get_results("
        SELECT c.name, COUNT(b.id) as count
        FROM $bookings_table b
        JOIN $consultants_table c ON b.consultant_id = c.id
        WHERE b.booking_date BETWEEN '$start_date' AND '$end_date'
        GROUP BY c.name
        ORDER BY count DESC
        LIMIT 5
    ", ARRAY_A);
    
    // Recent bookings
    $recent_bookings = $wpdb->get_results("
        SELECT b.*, c.name as consultant_name, u.display_name as user_name 
        FROM $bookings_table b
        LEFT JOIN $consultants_table c ON b.consultant_id = c.id
        LEFT JOIN {$wpdb->users} u ON b.user_id = u.ID
        ORDER BY b.created_at DESC
        LIMIT 10
    ", ARRAY_A);
} else {
    $pending_bookings_count = 0;
    $confirmed_bookings_count = 0;
    $cancelled_bookings_count = 0;
    $total_bookings_count = 0;
    $most_active_consultants = array();
    $recent_bookings = array();
}

// Subscription plans distribution
$subscription_plans_distribution = $wpdb->get_results("
    SELECT sp.name, COUNT(s.id) as count
    FROM $subscriptions_table s
    JOIN $subscription_plans_table sp ON s.plan_id = sp.id
    WHERE s.status = 'active'
    GROUP BY sp.name
    ORDER BY count DESC
", ARRAY_A);

// Consultant utilization
$consultant_utilization = $wpdb->get_results("
    SELECT c.name, COUNT(cd.id) as count
    FROM $consulting_days_table cd
    JOIN $consultants_table c ON cd.consultant_id = c.id
    WHERE cd.date BETWEEN '$start_date' AND '$end_date'
    GROUP BY c.name
    ORDER BY count DESC
", ARRAY_A);

// Monthly subscription trend (last 6 months)
$monthly_subscription_trend = array();
for ($i = 5; $i >= 0; $i--) {
    $month = date('m', strtotime("-$i months", strtotime($current_date)));
    $year = date('Y', strtotime("-$i months", strtotime($current_date)));
    $month_start = "$year-$month-01";
    $month_end = date('Y-m-t', strtotime($month_start));
    
    $count = $wpdb->get_var("
        SELECT COUNT(*) 
        FROM $subscriptions_table 
        WHERE start_date BETWEEN '$month_start' AND '$month_end'
    ");
    
    $monthly_subscription_trend[] = array(
        'month' => date('M Y', strtotime($month_start)),
        'count' => $count
    );
}

// Monthly consulting days trend (last 6 months)
$monthly_consulting_days_trend = array();
for ($i = 5; $i >= 0; $i--) {
    $month = date('m', strtotime("-$i months", strtotime($current_date)));
    $year = date('Y', strtotime("-$i months", strtotime($current_date)));
    $month_start = "$year-$month-01";
    $month_end = date('Y-m-t', strtotime($month_start));
    
    $count = $wpdb->get_var("
        SELECT COUNT(*) 
        FROM $consulting_days_table 
        WHERE date BETWEEN '$month_start' AND '$month_end'
    ");
    
    $monthly_consulting_days_trend[] = array(
        'month' => date('M Y', strtotime($month_start)),
        'count' => $count
    );
}
?>

<div class="wrap">
    <h1><?php esc_html_e('Subscription Consulting Reports', 'subscription-consulting-im'); ?></h1>
    
    <!-- Date Range Filter -->
    <div class="scim-filter-box">
        <form method="get">
            <input type="hidden" name="page" value="scim-reports">
            <div class="scim-date-range">
                <label for="start_date"><?php esc_html_e('Start Date:', 'subscription-consulting-im'); ?></label>
                <input type="date" id="start_date" name="start_date" value="<?php echo esc_attr($start_date); ?>">
                
                <label for="end_date"><?php esc_html_e('End Date:', 'subscription-consulting-im'); ?></label>
                <input type="date" id="end_date" name="end_date" value="<?php echo esc_attr($end_date); ?>">
                
                <input type="submit" class="button" value="<?php esc_attr_e('Filter', 'subscription-consulting-im'); ?>">
            </div>
        </form>
    </div>
    
    <div class="scim-reports-container">
        <!-- Subscription Overview -->
        <div class="scim-report-box">
            <h2><?php esc_html_e('Subscription Overview', 'subscription-consulting-im'); ?></h2>
            <div class="scim-stats-container">
                <div class="scim-stat-box">
                    <span class="scim-stat-number"><?php echo esc_html($active_subscriptions_count); ?></span>
                    <span class="scim-stat-label"><?php esc_html_e('Active', 'subscription-consulting-im'); ?></span>
                </div>
                <div class="scim-stat-box">
                    <span class="scim-stat-number"><?php echo esc_html($expired_subscriptions_count); ?></span>
                    <span class="scim-stat-label"><?php esc_html_e('Expired', 'subscription-consulting-im'); ?></span>
                </div>
                <div class="scim-stat-box">
                    <span class="scim-stat-number"><?php echo esc_html($cancelled_subscriptions_count); ?></span>
                    <span class="scim-stat-label"><?php esc_html_e('Cancelled', 'subscription-consulting-im'); ?></span>
                </div>
                <div class="scim-stat-box">
                    <span class="scim-stat-number"><?php echo esc_html($total_subscriptions_count); ?></span>
                    <span class="scim-stat-label"><?php esc_html_e('Total', 'subscription-consulting-im'); ?></span>
                </div>
            </div>
            
            <h3><?php esc_html_e('Subscription Plans Distribution', 'subscription-consulting-im'); ?></h3>
            <table class="widefat">
                <thead>
                    <tr>
                        <th><?php esc_html_e('Plan', 'subscription-consulting-im'); ?></th>
                        <th><?php esc_html_e('Active Subscriptions', 'subscription-consulting-im'); ?></th>
                        <th><?php esc_html_e('Percentage', 'subscription-consulting-im'); ?></th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (!empty($subscription_plans_distribution)) : ?>
                        <?php foreach ($subscription_plans_distribution as $plan) : 
                            $percentage = ($active_subscriptions_count > 0) ? round(($plan['count'] / $active_subscriptions_count) * 100, 2) : 0;
                        ?>
                            <tr>
                                <td><?php echo esc_html($plan['name']); ?></td>
                                <td><?php echo esc_html($plan['count']); ?></td>
                                <td>
                                    <div class="scim-progress-bar">
                                        <div class="scim-progress" style="width: <?php echo esc_attr($percentage); ?>%;"></div>
                                    </div>
                                    <?php echo esc_html($percentage); ?>%
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    <?php else : ?>
                        <tr>
                            <td colspan="3"><?php esc_html_e('No active subscriptions found.', 'subscription-consulting-im'); ?></td>
                        </tr>
                    <?php endif; ?>
                </tbody>
            </table>
            
            <h3><?php esc_html_e('Monthly Subscription Trend', 'subscription-consulting-im'); ?></h3>
            <div class="scim-chart-container">
                <canvas id="subscriptionTrendChart"></canvas>
            </div>
        </div>
        
        <!-- Consulting Days Overview -->
        <div class="scim-report-box">
            <h2><?php esc_html_e('Consulting Days Overview', 'subscription-consulting-im'); ?></h2>
            <div class="scim-stats-container">
                <div class="scim-stat-box">
                    <span class="scim-stat-number"><?php echo esc_html($scheduled_days_count); ?></span>
                    <span class="scim-stat-label"><?php esc_html_e('Scheduled', 'subscription-consulting-im'); ?></span>
                </div>
                <div class="scim-stat-box">
                    <span class="scim-stat-number"><?php echo esc_html($completed_days_count); ?></span>
                    <span class="scim-stat-label"><?php esc_html_e('Completed', 'subscription-consulting-im'); ?></span>
                </div>
                <div class="scim-stat-box">
                    <span class="scim-stat-number"><?php echo esc_html($cancelled_days_count); ?></span>
                    <span class="scim-stat-label"><?php esc_html_e('Cancelled', 'subscription-consulting-im'); ?></span>
                </div>
                <div class="scim-stat-box">
                    <span class="scim-stat-number"><?php echo esc_html($total_days_count); ?></span>
                    <span class="scim-stat-label"><?php esc_html_e('Total', 'subscription-consulting-im'); ?></span>
                </div>
            </div>
            
            <h3><?php esc_html_e('Consultant Utilization', 'subscription-consulting-im'); ?></h3>
            <table class="widefat">
                <thead>
                    <tr>
                        <th><?php esc_html_e('Consultant', 'subscription-consulting-im'); ?></th>
                        <th><?php esc_html_e('Consulting Days', 'subscription-consulting-im'); ?></th>
                        <th><?php esc_html_e('Percentage', 'subscription-consulting-im'); ?></th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (!empty($consultant_utilization)) : ?>
                        <?php foreach ($consultant_utilization as $consultant) : 
                            $percentage = ($total_days_count > 0) ? round(($consultant['count'] / $total_days_count) * 100, 2) : 0;
                        ?>
                            <tr>
                                <td><?php echo esc_html($consultant['name']); ?></td>
                                <td><?php echo esc_html($consultant['count']); ?></td>
                                <td>
                                    <div class="scim-progress-bar">
                                        <div class="scim-progress" style="width: <?php echo esc_attr($percentage); ?>%;"></div>
                                    </div>
                                    <?php echo esc_html($percentage); ?>%
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    <?php else : ?>
                        <tr>
                            <td colspan="3"><?php esc_html_e('No consulting days found in the selected date range.', 'subscription-consulting-im'); ?></td>
                        </tr>
                    <?php endif; ?>
                </tbody>
            </table>
            
            <h3><?php esc_html_e('Monthly Consulting Days Trend', 'subscription-consulting-im'); ?></h3>
            <div class="scim-chart-container">
                <canvas id="consultingDaysTrendChart"></canvas>
            </div>
        </div>
        
        <!-- Bookings Overview -->
        <div class="scim-report-box">
            <h2><?php esc_html_e('Bookings Overview', 'subscription-consulting-im'); ?></h2>
            <?php if ($bookings_table_exists): ?>
                <div class="scim-stats-container">
                    <div class="scim-stat-box">
                        <span class="scim-stat-number"><?php echo esc_html($pending_bookings_count); ?></span>
                        <span class="scim-stat-label"><?php esc_html_e('Pending', 'subscription-consulting-im'); ?></span>
                    </div>
                    <div class="scim-stat-box">
                        <span class="scim-stat-number"><?php echo esc_html($confirmed_bookings_count); ?></span>
                        <span class="scim-stat-label"><?php esc_html_e('Confirmed', 'subscription-consulting-im'); ?></span>
                    </div>
                    <div class="scim-stat-box">
                        <span class="scim-stat-number"><?php echo esc_html($cancelled_bookings_count); ?></span>
                        <span class="scim-stat-label"><?php esc_html_e('Cancelled', 'subscription-consulting-im'); ?></span>
                    </div>
                    <div class="scim-stat-box">
                        <span class="scim-stat-number"><?php echo esc_html($total_bookings_count); ?></span>
                        <span class="scim-stat-label"><?php esc_html_e('Total', 'subscription-consulting-im'); ?></span>
                    </div>
                </div>
                
                <h3><?php esc_html_e('Most Active Consultants', 'subscription-consulting-im'); ?></h3>
                <?php if (!empty($most_active_consultants)): ?>
                    <table class="widefat">
                        <thead>
                            <tr>
                                <th><?php esc_html_e('Consultant', 'subscription-consulting-im'); ?></th>
                                <th><?php esc_html_e('Bookings', 'subscription-consulting-im'); ?></th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($most_active_consultants as $consultant): ?>
                                <tr>
                                    <td><?php echo esc_html($consultant['name']); ?></td>
                                    <td><?php echo esc_html($consultant['count']); ?></td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                <?php else: ?>
                    <p><?php esc_html_e('No consultant activity data available.', 'subscription-consulting-im'); ?></p>
                <?php endif; ?>
                
                <h3><?php esc_html_e('Recent Bookings', 'subscription-consulting-im'); ?></h3>
                <?php if (!empty($recent_bookings)): ?>
                    <table class="widefat">
                        <thead>
                            <tr>
                                <th><?php esc_html_e('Date', 'subscription-consulting-im'); ?></th>
                                <th><?php esc_html_e('User', 'subscription-consulting-im'); ?></th>
                                <th><?php esc_html_e('Consultant', 'subscription-consulting-im'); ?></th>
                                <th><?php esc_html_e('Status', 'subscription-consulting-im'); ?></th>
                                <th><?php esc_html_e('Created', 'subscription-consulting-im'); ?></th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($recent_bookings as $booking): ?>
                                <tr>
                                    <td><?php echo esc_html(date_i18n(get_option('date_format'), strtotime($booking['booking_date']))); ?></td>
                                    <td><?php echo esc_html($booking['user_name'] ?? __('Unknown', 'subscription-consulting-im')); ?></td>
                                    <td><?php echo esc_html($booking['consultant_name'] ?? __('Unknown', 'subscription-consulting-im')); ?></td>
                                    <td><span class="scim-status scim-status-<?php echo esc_attr($booking['status']); ?>"><?php echo esc_html(ucfirst($booking['status'])); ?></span></td>
                                    <td><?php echo esc_html(date_i18n(get_option('date_format') . ' ' . get_option('time_format'), strtotime($booking['created_at']))); ?></td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                <?php else: ?>
                    <p><?php esc_html_e('No recent bookings available.', 'subscription-consulting-im'); ?></p>
                <?php endif; ?>
            <?php else: ?>
                <div class="notice notice-info">
                    <p><?php esc_html_e('Bookings table does not exist yet. It will be created when the first booking is made.', 'subscription-consulting-im'); ?></p>
                </div>
            <?php endif; ?>
        </div>
    </div>
</div>

<style>
    .scim-filter-box {
        background-color: #fff;
        border: 1px solid #ccd0d4;
        box-shadow: 0 1px 1px rgba(0, 0, 0, 0.04);
        padding: 15px;
        margin-bottom: 20px;
    }
    
    .scim-date-range {
        display: flex;
        align-items: center;
        gap: 10px;
    }
    
    .scim-reports-container {
        display: flex;
        flex-wrap: wrap;
        gap: 20px;
    }
    
    .scim-report-box {
        flex: 1 1 calc(50% - 20px);
        min-width: 300px;
        background-color: #fff;
        border: 1px solid #ccd0d4;
        box-shadow: 0 1px 1px rgba(0, 0, 0, 0.04);
        padding: 15px;
        margin-bottom: 20px;
    }
    
    .scim-stats-container {
        display: flex;
        flex-wrap: wrap;
        gap: 15px;
        margin-bottom: 20px;
    }
    
    .scim-stat-box {
        flex: 1 1 calc(25% - 15px);
        min-width: 100px;
        background-color: #f9f9f9;
        border: 1px solid #eee;
        padding: 15px;
        text-align: center;
    }
    
    .scim-stat-number {
        display: block;
        font-size: 24px;
        font-weight: bold;
        margin-bottom: 5px;
    }
    
    .scim-stat-label {
        display: block;
        font-size: 14px;
        color: #666;
    }
    
    .scim-progress-bar {
        width: 100%;
        height: 10px;
        background-color: #f1f1f1;
        border-radius: 5px;
        margin-bottom: 5px;
    }
    
    .scim-progress {
        height: 100%;
        background-color: #0073aa;
        border-radius: 5px;
    }
    
    .scim-chart-container {
        height: 300px;
        margin-top: 20px;
    }
    
    @media screen and (max-width: 782px) {
        .scim-date-range {
            flex-direction: column;
            align-items: flex-start;
        }
        
        .scim-report-box {
            flex: 1 1 100%;
        }
        
        .scim-stat-box {
            flex: 1 1 calc(50% - 15px);
        }
    }
</style>

<script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
<script>
    jQuery(document).ready(function($) {
        // Subscription Trend Chart
        var subscriptionCtx = document.getElementById('subscriptionTrendChart').getContext('2d');
        var subscriptionTrendChart = new Chart(subscriptionCtx, {
            type: 'line',
            data: {
                labels: [
                    <?php foreach ($monthly_subscription_trend as $item) : ?>
                        '<?php echo esc_js($item['month']); ?>',
                    <?php endforeach; ?>
                ],
                datasets: [{
                    label: '<?php esc_html_e('New Subscriptions', 'subscription-consulting-im'); ?>',
                    data: [
                        <?php foreach ($monthly_subscription_trend as $item) : ?>
                            <?php echo esc_js($item['count']); ?>,
                        <?php endforeach; ?>
                    ],
                    backgroundColor: 'rgba(0, 115, 170, 0.2)',
                    borderColor: 'rgba(0, 115, 170, 1)',
                    borderWidth: 2,
                    tension: 0.1
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                scales: {
                    y: {
                        beginAtZero: true,
                        ticks: {
                            precision: 0
                        }
                    }
                }
            }
        });
        
        // Consulting Days Trend Chart
        var consultingDaysCtx = document.getElementById('consultingDaysTrendChart').getContext('2d');
        var consultingDaysTrendChart = new Chart(consultingDaysCtx, {
            type: 'line',
            data: {
                labels: [
                    <?php foreach ($monthly_consulting_days_trend as $item) : ?>
                        '<?php echo esc_js($item['month']); ?>',
                    <?php endforeach; ?>
                ],
                datasets: [{
                    label: '<?php esc_html_e('Consulting Days', 'subscription-consulting-im'); ?>',
                    data: [
                        <?php foreach ($monthly_consulting_days_trend as $item) : ?>
                            <?php echo esc_js($item['count']); ?>,
                        <?php endforeach; ?>
                    ],
                    backgroundColor: 'rgba(60, 118, 61, 0.2)',
                    borderColor: 'rgba(60, 118, 61, 1)',
                    borderWidth: 2,
                    tension: 0.1
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                scales: {
                    y: {
                        beginAtZero: true,
                        ticks: {
                            precision: 0
                        }
                    }
                }
            }
        });
    });
</script> 