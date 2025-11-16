<?php
/**
 * Admin Settings template.
 *
 * @package    Subscription_Consulting_IM
 * @subpackage Subscription_Consulting_IM/templates/admin
 */

// Exit if accessed directly.
if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

// Get saved options
$notification_days = get_option( 'scim_expiration_notification_days', 7 );
$notification_email_subject = get_option( 'scim_notification_email_subject', __( 'Your subscription is expiring soon', 'subscription-consulting-im' ) );
$notification_email_content = get_option( 'scim_notification_email_content', __( "Hello {user_name},\n\nYour subscription {subscription_name} is expiring on {expiration_date}.\n\nPlease renew your subscription to continue enjoying our consulting services.\n\nThank you,\n{site_name}", 'subscription-consulting-im' ) );
$booking_confirmation_subject = get_option( 'scim_booking_confirmation_subject', __( 'Your consulting day has been booked', 'subscription-consulting-im' ) );
$booking_confirmation_content = get_option( 'scim_booking_confirmation_content', __( "Hello {user_name},\n\nYour consulting day has been successfully booked for {booking_date} with {consultant_name}.\n\nThank you,\n{site_name}", 'subscription-consulting-im' ) );
$enable_woocommerce_integration = get_option( 'scim_enable_woocommerce_integration', 'yes' );
$subscription_page_id = get_option( 'scim_subscription_page_id', 0 );
$booking_page_id = get_option( 'scim_booking_page_id', 0 );

// Process form submission
$message = '';
if ( isset( $_POST['scim_settings_nonce'] ) && wp_verify_nonce( $_POST['scim_settings_nonce'], 'scim_save_settings' ) ) {
    // Validate and save notification days
    $notification_days = isset( $_POST['notification_days'] ) ? intval( $_POST['notification_days'] ) : 7;
    update_option( 'scim_expiration_notification_days', $notification_days );
    
    // Validate and save email subjects and contents
    $notification_email_subject = isset( $_POST['notification_email_subject'] ) ? sanitize_text_field( $_POST['notification_email_subject'] ) : '';
    update_option( 'scim_notification_email_subject', $notification_email_subject );
    
    $notification_email_content = isset( $_POST['notification_email_content'] ) ? wp_kses_post( $_POST['notification_email_content'] ) : '';
    update_option( 'scim_notification_email_content', $notification_email_content );
    
    $booking_confirmation_subject = isset( $_POST['booking_confirmation_subject'] ) ? sanitize_text_field( $_POST['booking_confirmation_subject'] ) : '';
    update_option( 'scim_booking_confirmation_subject', $booking_confirmation_subject );
    
    $booking_confirmation_content = isset( $_POST['booking_confirmation_content'] ) ? wp_kses_post( $_POST['booking_confirmation_content'] ) : '';
    update_option( 'scim_booking_confirmation_content', $booking_confirmation_content );
    
    // WooCommerce integration
    $enable_woocommerce_integration = isset( $_POST['enable_woocommerce_integration'] ) ? 'yes' : 'no';
    update_option( 'scim_enable_woocommerce_integration', $enable_woocommerce_integration );
    
    // Page settings - Subscription page removal
    // $subscription_page_id = isset( $_POST['subscription_page_id'] ) ? intval( $_POST['subscription_page_id'] ) : 0;
    // update_option( 'scim_subscription_page_id', $subscription_page_id );
    delete_option( 'scim_subscription_page_id' ); // Clean up old option
    
    // Booking page handling
    $booking_page_id = isset( $_POST['booking_page_id'] ) ? intval( $_POST['booking_page_id'] ) : 0;
    update_option( 'scim_booking_page_id', $booking_page_id );
    
    // Add shortcode to booking page if selected and shortcode doesn't exist
    if ( $booking_page_id > 0 ) {
        $booking_page = get_post( $booking_page_id );
        $shortcode = '[scim_consultants]'; // Make sure this is the correct shortcode
        
        if ( $booking_page && strpos( $booking_page->post_content, $shortcode ) === false ) {
            $new_content = $booking_page->post_content . "\n\n" . $shortcode;
            $update_post_args = array(
                'ID'           => $booking_page_id,
                'post_content' => $new_content,
            );
            wp_update_post( $update_post_args );
            error_log("SCIM Settings: Added shortcode {$shortcode} to page ID {$booking_page_id}");
        }
    }
    
    // Data deletion setting
    $delete_data_on_uninstall = isset( $_POST['delete_data_on_uninstall'] ) ? 'yes' : 'no';
    update_option( 'scim_delete_data_on_uninstall', $delete_data_on_uninstall );
    
    $message = __( 'Settings saved successfully.', 'subscription-consulting-im' );
} elseif ( isset( $_GET['message'] ) && $_GET['message'] === 'db_updated' ) {
    $message = __( 'Database schema updated successfully.', 'subscription-consulting-im' );
}

// Retrieve the setting value
$delete_data_on_uninstall = get_option( 'scim_delete_data_on_uninstall', 'no' );

?>

<div class="wrap">
    <h1><?php esc_html_e( 'Subscription Consulting Settings', 'subscription-consulting-im' ); ?></h1>
    
    <?php if ( ! empty( $message ) ) : ?>
        <div class="notice notice-success is-dismissible">
            <p><?php echo esc_html( $message ); ?></p>
        </div>
    <?php endif; ?>
    
    <form method="post" action="">
        <?php wp_nonce_field( 'scim_save_settings', 'scim_settings_nonce' ); ?>
        
        <h2 class="nav-tab-wrapper">
            <a href="#general-settings" class="nav-tab nav-tab-active"><?php esc_html_e( 'General', 'subscription-consulting-im' ); ?></a>
            <a href="#email-settings" class="nav-tab"><?php esc_html_e( 'Email Templates', 'subscription-consulting-im' ); ?></a>
            <a href="#integration-settings" class="nav-tab"><?php esc_html_e( 'Integrations', 'subscription-consulting-im' ); ?></a>
            <a href="#uninstall-settings" class="nav-tab"><?php esc_html_e( 'Uninstall', 'subscription-consulting-im' ); ?></a>
        </h2>
        
        <div id="general-settings" class="tab-content">
            <table class="form-table">
                <tr>
                    <th scope="row"><label for="notification_days"><?php esc_html_e( 'Expiration Notification Days', 'subscription-consulting-im' ); ?></label></th>
                    <td>
                        <input type="number" name="notification_days" id="notification_days" class="small-text" value="<?php echo esc_attr( $notification_days ); ?>" min="1">
                        <p class="description"><?php esc_html_e( 'Number of days before subscription expiration to send notification.', 'subscription-consulting-im' ); ?></p>
                    </td>
                </tr>
                <!-- Remove Subscription Page Setting -->
                <?php /*
                <tr>
                    <th scope="row"><label for="subscription_page_id"><?php esc_html_e( 'Subscription Page', 'subscription-consulting-im' ); ?></label></th>
                    <td>
                        <?php
                        wp_dropdown_pages( array(
                            'name'              => 'subscription_page_id',
                            'id'                => 'subscription_page_id',
                            'selected'          => $subscription_page_id,
                            'show_option_none'  => __( 'Select a page', 'subscription-consulting-im' ),
                        ) );
                        ?>
                        <p class="description"><?php esc_html_e( 'Page where users can view and manage their subscriptions.', 'subscription-consulting-im' ); ?></p>
                    </td>
                </tr>
                */ ?>
                <tr>
                    <th scope="row"><label for="booking_page_id"><?php esc_html_e( 'Booking Page', 'subscription-consulting-im' ); ?></label></th>
                    <td>
                        <?php
                        wp_dropdown_pages( array(
                            'name'              => 'booking_page_id',
                            'id'                => 'booking_page_id',
                            'selected'          => $booking_page_id,
                            'show_option_none'  => __( 'Select a page', 'subscription-consulting-im' ),
                        ) );
                        ?>
                        <p class="description"><?php esc_html_e( 'Page where users can book consulting days.', 'subscription-consulting-im' ); ?></p>
                    </td>
                </tr>
            </table>
        </div>
        
        <div id="email-settings" class="tab-content" style="display: none;">
            <h3><?php esc_html_e( 'Subscription Expiration Notification', 'subscription-consulting-im' ); ?></h3>
            <table class="form-table">
                <tr>
                    <th scope="row"><label for="notification_email_subject"><?php esc_html_e( 'Email Subject', 'subscription-consulting-im' ); ?></label></th>
                    <td>
                        <input type="text" name="notification_email_subject" id="notification_email_subject" class="regular-text" value="<?php echo esc_attr( $notification_email_subject ); ?>">
                    </td>
                </tr>
                <tr>
                    <th scope="row"><label for="notification_email_content"><?php esc_html_e( 'Email Content', 'subscription-consulting-im' ); ?></label></th>
                    <td>
                        <textarea name="notification_email_content" id="notification_email_content" class="large-text" rows="10"><?php echo esc_textarea( $notification_email_content ); ?></textarea>
                        <p class="description">
                            <?php esc_html_e( 'Available placeholders:', 'subscription-consulting-im' ); ?><br>
                            <code>{user_name}</code> - <?php esc_html_e( 'User\'s display name', 'subscription-consulting-im' ); ?><br>
                            <code>{subscription_name}</code> - <?php esc_html_e( 'Subscription plan name', 'subscription-consulting-im' ); ?><br>
                            <code>{expiration_date}</code> - <?php esc_html_e( 'Subscription expiration date', 'subscription-consulting-im' ); ?><br>
                            <code>{site_name}</code> - <?php esc_html_e( 'Website name', 'subscription-consulting-im' ); ?>
                        </p>
                    </td>
                </tr>
            </table>
            
            <h3><?php esc_html_e( 'Booking Confirmation', 'subscription-consulting-im' ); ?></h3>
            <table class="form-table">
                <tr>
                    <th scope="row"><label for="booking_confirmation_subject"><?php esc_html_e( 'Email Subject', 'subscription-consulting-im' ); ?></label></th>
                    <td>
                        <input type="text" name="booking_confirmation_subject" id="booking_confirmation_subject" class="regular-text" value="<?php echo esc_attr( $booking_confirmation_subject ); ?>">
                    </td>
                </tr>
                <tr>
                    <th scope="row"><label for="booking_confirmation_content"><?php esc_html_e( 'Email Content', 'subscription-consulting-im' ); ?></label></th>
                    <td>
                        <textarea name="booking_confirmation_content" id="booking_confirmation_content" class="large-text" rows="10"><?php echo esc_textarea( $booking_confirmation_content ); ?></textarea>
                        <p class="description">
                            <?php esc_html_e( 'Available placeholders:', 'subscription-consulting-im' ); ?><br>
                            <code>{user_name}</code> - <?php esc_html_e( 'User\'s display name', 'subscription-consulting-im' ); ?><br>
                            <code>{booking_date}</code> - <?php esc_html_e( 'Consulting day date', 'subscription-consulting-im' ); ?><br>
                            <code>{consultant_name}</code> - <?php esc_html_e( 'Consultant\'s name', 'subscription-consulting-im' ); ?><br>
                            <code>{site_name}</code> - <?php esc_html_e( 'Website name', 'subscription-consulting-im' ); ?>
                        </p>
                    </td>
                </tr>
            </table>
        </div>
        
        <div id="integration-settings" class="tab-content" style="display: none;">
            <h3><?php esc_html_e( 'WooCommerce Integration', 'subscription-consulting-im' ); ?></h3>
            <table class="form-table">
                <tr>
                    <th scope="row"><?php esc_html_e( 'Enable WooCommerce Integration', 'subscription-consulting-im' ); ?></th>
                    <td>
                        <label for="enable_woocommerce_integration">
                            <input type="checkbox" name="enable_woocommerce_integration" id="enable_woocommerce_integration" value="yes" <?php checked( $enable_woocommerce_integration, 'yes' ); ?>>
                            <?php esc_html_e( 'Enable integration with WooCommerce', 'subscription-consulting-im' ); ?>
                        </label>
                        <p class="description"><?php esc_html_e( 'Allow selling subscription plans through WooCommerce.', 'subscription-consulting-im' ); ?></p>
                    </td>
                </tr>
            </table>
        </div>
        
        <div id="uninstall-settings" class="tab-content" style="display: none;">
            <h3><?php esc_html_e( 'Uninstall Settings', 'subscription-consulting-im' ); ?></h3>
            <p><?php esc_html_e( 'Control what happens when the plugin is deleted from WordPress.', 'subscription-consulting-im' ); ?></p>
            
            <table class="form-table">
                <tr>
                    <th scope="row"><?php esc_html_e( 'Data Deletion on Uninstall', 'subscription-consulting-im' ); ?></th>
                    <td>
                        <label for="delete_data_on_uninstall">
                            <input type="checkbox" name="delete_data_on_uninstall" id="delete_data_on_uninstall" value="yes" <?php checked( $delete_data_on_uninstall, 'yes' ); ?>>
                            <?php esc_html_e( 'Delete all plugin data (tables, options) when the plugin is deleted.', 'subscription-consulting-im' ); ?>
                        </label>
                        <p class="description"><strong><?php esc_html_e( 'Warning:', 'subscription-consulting-im' ); ?></strong> <?php esc_html_e( 'This action is irreversible. Use with caution.', 'subscription-consulting-im' ); ?></p>
                    </td>
                </tr>
            </table>
        </div>
        
        <p class="submit">
            <input type="submit" name="submit" id="submit" class="button button-primary" value="<?php esc_attr_e( 'Save Settings', 'subscription-consulting-im' ); ?>">
        </p>
    </form>
</div>

<script>
    jQuery(document).ready(function($) {
        // Tab navigation
        $('.nav-tab').click(function(e) {
            e.preventDefault();
            
            // Hide all tab content
            $('.tab-content').hide();
            
            // Remove active class from all tabs
            $('.nav-tab').removeClass('nav-tab-active');
            
            // Show the selected tab content
            $($(this).attr('href')).show();
            
            // Add active class to the clicked tab
            $(this).addClass('nav-tab-active');
        });
    });
</script> 