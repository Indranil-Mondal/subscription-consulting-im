<?php
/**
 * Public Consultants template.
 *
 * @package    Subscription_Consulting_IM
 * @subpackage Subscription_Consulting_IM/templates/public
 */

// Exit if accessed directly.
if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

// Get consultant manager
$consultant_manager = new Subscription_Consulting_IM_Consultant_Manager();

// Get selected categories from URL, ensuring it's an array and sanitizing
$selected_categories = [];
if (isset($_GET['filter_category']) && is_array($_GET['filter_category'])) {
    $selected_categories = array_map('sanitize_text_field', $_GET['filter_category']);
}

// Prepare args for getting consultants from custom table
$args = array(
    'limit' => intval( $atts['limit'] ),
    'orderby' => $atts['orderby'],
    'order' => $atts['order'],
    'category' => $selected_categories // Pass the array of selected categories
);

// Debug output
error_log('Custom Table Query Args: ' . print_r($args, true));

// Get consultants from custom table
$consultants = $consultant_manager->get_consultants( $args );

// Get all available categories for the filter dropdown
$all_categories = $consultant_manager->get_consultant_categories(); // Assuming this returns unique category names

// Get user subscription info for the top table
$user_id = get_current_user_id();
$user_subscription_info = null;
$subscription_manager = null;
$days_left = 0; // Initialize days_left
if ($user_id) {
    $subscription_manager = new Subscription_Consulting_IM_Subscription_Manager();
    $user_subscription_info = $subscription_manager->get_user_active_subscription($user_id);
    // Calculate remaining days if manager and subscription exist
    if ($subscription_manager && $user_subscription_info) {
        $days_left = $subscription_manager->get_remaining_consulting_days($user_id);
    }
}
?>

<div class="scim-consultants-page <?php echo esc_attr( $atts['layout'] ); ?>">
    <div class="scim-consultants-header">
        <h2><?php esc_html_e( 'Find Your Consultant', 'subscription-consulting-im' ); ?></h2>

        <?php if ($user_id && $user_subscription_info): ?>
            <div class="scim-subscription-info">
                <h4><?php esc_html_e('Your Subscription', 'subscription-consulting-im'); ?></h4>
                <table class="scim-subscription-info-table">
                    <tr>
                        <td><?php esc_html_e('Plan', 'subscription-consulting-im'); ?>:</td>
                        <td><?php echo esc_html($user_subscription_info['plan_name'] ?? 'N/A'); ?></td>
                    </tr>
                    <tr>
                        <td><?php esc_html_e('Status', 'subscription-consulting-im'); ?>:</td>
                        <td><span class="scim-status scim-status-<?php echo esc_attr($user_subscription_info['status']); ?>"><?php echo esc_html(ucfirst($user_subscription_info['status'])); ?></span></td>
                    </tr>
                    <tr>
                        <td><?php esc_html_e('Consulting Days', 'subscription-consulting-im'); ?>:</td>
                        <td><?php printf( esc_html__( '%d / %s available this period', 'subscription-consulting-im' ), intval($days_left), esc_html($user_subscription_info['days_per_month'] ?? 'N/A') ); ?></td>
                    </tr>
                </table>
                <a href="<?php echo esc_url(wc_get_endpoint_url('subscriptions', '', wc_get_page_permalink('myaccount'))); ?>" class="scim-manage-link"><?php esc_html_e('Manage Subscription', 'subscription-consulting-im'); ?></a>
            </div>
        <?php elseif ($user_id): ?>
             <div class="scim-user-subscription-info no-subscription">
                 <p><?php esc_html_e('You need an active subscription to book consultants.', 'subscription-consulting-im'); ?></p>
                 <a href="<?php echo esc_url( get_permalink( wc_get_page_id( 'shop' ) ) ); /* Adjust link if needed */ ?>" class="button scim-view-plans-button"><?php esc_html_e('View Plans', 'subscription-consulting-im'); ?></a>
             </div>
        <?php else: ?>
            <div class="scim-user-subscription-info no-subscription">
                 <p><?php esc_html_e('Log in to view your subscription status and book consultants.', 'subscription-consulting-im'); ?></p>
                 <a href="<?php echo esc_url(wp_login_url(get_permalink())); ?>" class="button scim-login-button"><?php esc_html_e('Log In / Register', 'subscription-consulting-im'); ?></a>
             </div>
        <?php endif; ?>

        <!-- Filters -->
        <form method="get" id="scim-filter-form" class="scim-filters-container">
            <div class="scim-filter-group">
                <label><?php esc_html_e( 'Category', 'subscription-consulting-im' ); ?>:</label>
                <div class="scim-checkbox-group">
                <?php 
                    // Fetch distinct categories
                    global $wpdb;
                    $table_name = $wpdb->prefix . 'scim_consultants';
                    $categories = $wpdb->get_col("SELECT DISTINCT category FROM {$table_name} WHERE category IS NOT NULL AND category != '' ORDER BY category ASC");
                    $selected_categories = isset($_GET['filter_category']) && is_array($_GET['filter_category']) ? $_GET['filter_category'] : [];

                    if (!empty($categories)) {
                        foreach ($categories as $category) {
                            $cat_slug = sanitize_title($category); // Use a slug for value if needed, or keep the name
                            $checked = in_array($category, $selected_categories) ? 'checked' : '';
                            echo '<label><input type="checkbox" name="filter_category[]" value="' . esc_attr($category) . '" ' . $checked . '> ' . esc_html($category) . '</label>';
                        }
                    } else {
                        echo '<p>' . esc_html__('No categories available.', 'subscription-consulting-im') . '</p>';
                    }
                ?>
                </div>
            </div>
            <!-- Availability Filter Removed -->
            <!-- 
            <div class="scim-filter-group">
                <label for="filter_availability"><?php esc_html_e( 'Availability', 'subscription-consulting-im' ); ?>:</label>
                <div class="scim-availability-placeholder">(Coming Soon)</div>
            </div>
            -->
            <button type="submit" class="button scim-button-secondary"><?php esc_html_e( 'Apply Filters', 'subscription-consulting-im' ); ?></button>
            <a href="<?php echo esc_url( get_permalink() ); ?>" class="button scim-button-link"><?php esc_html_e( 'Clear Filters', 'subscription-consulting-im' ); ?></a>
        </form>
    </div>

    <?php if ( ! empty( $consultants ) ) : ?>
        <div class="scim-consultants-grid">
            <?php foreach ( $consultants as $consultant ) : 
                $availability = !empty($consultant['availability']) ? json_decode($consultant['availability'], true) : array();
                // Generate the detail page URL
                $detail_url = home_url( '/consultant/' . $consultant['id'] . '/' . sanitize_title( $consultant['name'] ) . '/' );
            ?>
                <div class="scim-consultant-card">
                    <div class="scim-card-content">
                        <div class="scim-card-header-info">
                            <?php if (!empty($consultant['profile_picture_url'])): ?>
                                <img src="<?php echo esc_url($consultant['profile_picture_url']); ?>" alt="<?php echo esc_attr($consultant['name']); ?>" class="scim-card-profile-pic">
                            <?php else: ?>
                                <div class="scim-card-profile-pic-placeholder"></div> <!-- Placeholder for alignment -->
                            <?php endif; ?>
                            <div class="scim-card-name-cat">
                                <a href="<?php echo esc_url( home_url( '/consultant/' . $consultant['id'] . '/' . sanitize_title( $consultant['name'] ) . '/' ) ); ?>" class="scim-card-title-link">
                                   <h3><?php echo esc_html( $consultant['name'] ); ?></h3>
                                </a>
                                 <?php if ( ! empty( $consultant['category'] ) ) : ?>
                                    <span class="scim-category-tag"><?php echo esc_html( $consultant['category'] ); ?></span>
                                <?php endif; ?>
                            </div>
                         </div>
                         
                         <?php if ( ! empty( $consultant['experience'] ) ) : ?>
                             <p class="scim-consultant-experience">
                                 <strong><?php esc_html_e('Experience:', 'subscription-consulting-im'); ?></strong> <?php echo wp_trim_words( wp_kses_post( $consultant['experience'] ), 15, '...' ); ?>
                             </p>
                         <?php endif; ?>
                         <?php if ( ! empty( $consultant['bio'] ) ) : ?>
                            <p class="scim-consultant-description">
                                <?php echo wp_trim_words( wp_kses_post( $consultant['bio'] ), 20, '...' ); ?>
                            </p>
                        <?php endif; ?>
                    </div>
                    <div class="scim-card-footer">
                        <a href="<?php echo esc_url( home_url( '/consultant/' . $consultant['id'] . '/' . sanitize_title( $consultant['name'] ) . '/' ) ); ?>" class="button scim-button-primary scim-view-details-btn"> <!-- Changed style to primary -->
                            <?php esc_html_e( 'View Details', 'subscription-consulting-im' ); ?>
                        </a>
                        <!-- Removed Book Now button -->
                    </div>
                </div>
            <?php endforeach; ?>
        </div>

        <!-- Booking Modal -->
        <div id="scim-booking-modal" style="display: none;">
            <div class="scim-modal-content">
                <span class="scim-close-modal">&times;</span>
                <h2><?php esc_html_e( 'Book Consultation with ', 'subscription-consulting-im' ); ?><span id="scim-booking-consultant-name"></span></h2>
                
                <div id="scim-booking-message" class="scim-message"></div>
                
                <form id="scim-booking-form" method="post">
                    <input type="hidden" name="consultant_id" id="scim-booking-consultant-id" value="">
                    
                    <div class="scim-form-group">
                        <label for="scim-booking-date"><?php esc_html_e( 'Select Date', 'subscription-consulting-im' ); ?></label>
                        <select name="booking_date" id="scim-booking-date" required>
                            <option value=""><?php esc_html_e( 'Select a date', 'subscription-consulting-im' ); ?></option>
                            <!-- Available dates will be populated via JavaScript -->
                        </select>
                    </div>
                    
                    <div class="scim-form-group">
                        <label for="scim-booking-notes"><?php esc_html_e( 'Message (Optional)', 'subscription-consulting-im' ); ?></label>
                        <textarea name="booking_message" id="scim-booking-notes" rows="4"></textarea>
                    </div>
                    
                    <div class="scim-form-group">
                        <button type="submit" id="scim-booking-submit"><?php esc_html_e( 'Book Consultation', 'subscription-consulting-im' ); ?></button>
                    </div>
                </form>
            </div>
        </div>
    <?php else : ?>
        <p class="scim-no-consultants-found"><?php esc_html_e( 'No consultants found matching your criteria.', 'subscription-consulting-im' ); ?></p>
        <?php 
        // Debug output
        error_log('No consultants found in custom table query.');
        ?>
    <?php endif; ?>
</div>

<style>
.scim-consultants {
    margin: 2em 0;
    font-family: -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, Oxygen-Sans, Ubuntu, Cantarell, "Helvetica Neue", sans-serif;
}

.scim-header {
    text-align: center;
    margin-bottom: 2em;
}

.scim-header h2 {
    font-size: 2.5em;
    color: var(--scim-primary-color, #2c3e50);
    margin-bottom: 0.5em;
}

.scim-subscription-notice, 
.scim-subscription-status {
    max-width: 800px;
    margin: 0 auto 1.5em;
    padding: 1em;
    border-radius: 6px;
    background-color: #f8f9fa;
}

.scim-subscription-status.active {
    background-color: #d4edda;
    color: #155724;
    border: 1px solid #c3e6cb;
}

.scim-subscription-status.inactive {
    background-color: #f8d7da;
    color: #721c24;
    border: 1px solid #f5c6cb;
}

.scim-login-button,
.scim-subscribe-button {
    display: inline-block;
    padding: 0.5em 1em;
    margin-top: 0.5em;
    border-radius: 4px;
    background: var(--scim-primary-color, #2c3e50);
    color: #fff !important;
    text-decoration: none;
    font-weight: 600;
    transition: all 0.3s ease;
}

.scim-login-button:hover,
.scim-subscribe-button:hover {
    background: var(--scim-accent-color, #1abc9c);
    transform: translateY(-2px);
}

.scim-consultants-grid {
    display: grid;
    grid-template-columns: repeat(auto-fill, minmax(300px, 1fr));
    gap: 2em;
    padding: 1em;
}

.scim-consultant-card {
    display: flex;
    flex-direction: column;
    background: #fff;
    border-radius: 10px;
    box-shadow: 0 5px 15px rgba(0,0,0,0.05);
    overflow: hidden;
    transition: all 0.3s ease;
    height: 100%;
}

.scim-consultant-card:hover {
    transform: translateY(-5px);
    box-shadow: 0 10px 25px rgba(0,0,0,0.1);
}

.scim-consultant-header {
    padding: 1.5em;
    background: var(--scim-primary-color, #2c3e50);
    color: white;
}

.scim-consultant-header h3 {
    margin: 0 0 0.5em;
    font-size: 1.3em;
    color: white;
}

.scim-category-tag {
    display: inline-block;
    padding: 0.3em 0.8em;
    background: rgba(255,255,255,0.2);
    border-radius: 20px;
    font-size: 0.85em;
    color: white;
}

.scim-consultant-content {
    padding: 1.5em;
    flex-grow: 1;
}

.scim-consultant-description {
    font-size: 0.95em;
    line-height: 1.6;
    color: #333;
}

.scim-consultant-footer {
    padding: 1.5em;
    text-align: center;
    border-top: 1px solid #eee;
}

.scim-book-consultation-btn {
    display: inline-block;
    padding: 0.75em 1.5em;
    background: var(--scim-accent-color, #1abc9c);
    color: #fff !important;
    text-decoration: none;
    border-radius: 6px;
    font-weight: 600;
    transition: all 0.3s ease;
    border: none;
    cursor: pointer;
}

.scim-book-consultation-btn:hover {
    background: var(--scim-primary-color, #2c3e50);
    transform: translateY(-2px);
}

@media (max-width: 768px) {
    .scim-consultants-grid {
        grid-template-columns: 1fr;
    }
}

/* Modal Styles */
#scim-booking-modal {
    position: fixed;
    z-index: 9999;
    left: 0;
    top: 0;
    width: 100%;
    height: 100%;
    overflow: auto;
    background-color: rgba(0,0,0,0.6);
}

.scim-modal-content {
    background-color: #fff;
    margin: 7% auto;
    padding: 2em;
    border-radius: 10px;
    width: 90%;
    max-width: 500px;
    box-shadow: 0 5px 20px rgba(0,0,0,0.2);
    animation: scimModalFadeIn 0.3s;
}

@keyframes scimModalFadeIn {
    from {opacity: 0; transform: translateY(-20px);}
    to {opacity: 1; transform: translateY(0);}
}

.scim-close-modal {
    color: #aaa;
    float: right;
    font-size: 28px;
    font-weight: bold;
    cursor: pointer;
    line-height: 1;
}

.scim-close-modal:hover {
    color: #333;
}

.scim-form-group {
    margin-bottom: 1.5em;
    position: relative;
}

.scim-form-group label {
    display: block;
    margin-bottom: 0.5em;
    font-weight: 600;
    color: #444;
}

.scim-form-group select,
.scim-form-group textarea {
    width: 100%;
    padding: 0.8em;
    border: 1px solid #ddd;
    border-radius: 6px;
    font-size: 1em;
    transition: border-color 0.3s;
    box-sizing: border-box;
    max-width: 100%;
    white-space: normal;
    word-wrap: break-word;
    height: auto;
}

/* Fix for date dropdown */
#scim-booking-date {
    text-overflow: ellipsis;
}

#scim-booking-date option {
    white-space: normal;
    overflow: hidden;
    text-overflow: ellipsis;
}

.scim-form-group select:focus,
.scim-form-group textarea:focus {
    border-color: var(--scim-primary-color, #2c3e50);
    outline: none;
}

.scim-loading-spinner {
    display: flex;
    align-items: center;
    margin-top: 0.5em;
    color: #666;
    font-size: 0.9em;
}

.scim-loading-spinner .spinner {
    width: 15px;
    height: 15px;
    border: 2px solid #f3f3f3;
    border-top: 2px solid var(--scim-accent-color, #1abc9c);
    border-radius: 50%;
    margin-right: 8px;
    animation: spin 1s linear infinite;
}

@keyframes spin {
    0% { transform: rotate(0deg); }
    100% { transform: rotate(360deg); }
}

.scim-form-group button {
    padding: 0.8em 2em;
    background-color: var(--scim-accent-color, #1abc9c);
    color: white;
    border: none;
    border-radius: 6px;
    cursor: pointer;
    font-weight: 600;
    font-size: 1em;
    transition: all 0.3s ease;
}

.scim-form-group button:hover {
    background-color: var(--scim-primary-color, #2c3e50);
    transform: translateY(-2px);
}

.scim-form-group button:disabled {
    background-color: #ccc;
    cursor: not-allowed;
    transform: none;
}

.scim-message {
    padding: 0.8em 1em;
    margin-bottom: 1.5em;
    border-radius: 4px;
    font-weight: 600;
}

.scim-message-error {
    background-color: #f8d7da;
    color: #721c24;
    border: 1px solid #f5c6cb;
}

.scim-message-success {
    background-color: #d4edda;
    color: #155724;
    border: 1px solid #c3e6cb;
}
</style>

<?php
// Ensure we're loading the correct JS and CSS files
if (!function_exists('is_plugin_script_loaded')) {
    function is_plugin_script_loaded($handle) {
        global $wp_scripts;
        if (!$wp_scripts) return false;
        return isset($wp_scripts->registered[$handle]);
    }
}

// Enqueue required scripts and styles if not already loaded
if (!is_plugin_script_loaded('subscription-consulting-im')) {
    wp_enqueue_style('subscription-consulting-im', plugin_dir_url(dirname(dirname(__FILE__))) . 'assets/css/scim-public.css', array(), '1.0.0');
    wp_enqueue_script('subscription-consulting-im', plugin_dir_url(dirname(dirname(__FILE__))) . 'assets/js/scim-public.js', array('jquery'), '1.0.0', true);
    wp_localize_script('subscription-consulting-im', 'scim_data', array(
        'ajax_url' => admin_url('admin-ajax.php'),
        'nonce' => wp_create_nonce('scim_public_nonce'),
        'days_left' => isset($days_left) ? $days_left : 0,
        'is_logged_in' => is_user_logged_in()
    ));
}
?> 