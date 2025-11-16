<?php
/**
 * Admin License Page Template.
 *
 * @package    Subscription_Consulting_IM
 * @subpackage Subscription_Consulting_IM/templates/admin
 * @since      NEXT_VERSION
 */

// Exit if accessed directly.
if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

// Get license manager instance (should be passed or accessible globally/statically if needed)
// For simplicity, assume it's instantiated and available somehow for now
// In a real scenario, this would likely be passed via the add_submenu_page callback function.
$license_manager = new Subscription_Consulting_IM_License_Manager(); // Temporary instantiation

$status = $license_manager->get_status();
$display_key = $license_manager->get_display_key();
$message = isset($_GET['message']) ? sanitize_text_field($_GET['message']) : '';
$error = isset($_GET['error']) ? sanitize_text_field($_GET['error']) : '';

?>
<div class="wrap scim-admin-page">
    <h1><?php esc_html_e( 'Plugin License Activation', 'subscription-consulting-im' ); ?></h1>

    <?php if ( $message === 'activated' ) : ?>
        <div class="notice notice-success is-dismissible">
            <p><?php esc_html_e( 'License activated successfully.', 'subscription-consulting-im' ); ?></p>
        </div>
    <?php elseif ( $message === 'deactivated' ) : ?>
        <div class="notice notice-warning is-dismissible">
            <p><?php esc_html_e( 'License deactivated.', 'subscription-consulting-im' ); ?></p>
        </div>
    <?php elseif ( $error === 'invalid_key' ) : ?>
        <div class="notice notice-error is-dismissible">
            <p><?php esc_html_e( 'Invalid license key provided.', 'subscription-consulting-im' ); ?></p>
        </div>
     <?php elseif ( $error === 'failed' ) : ?>
        <div class="notice notice-error is-dismissible">
            <p><?php esc_html_e( 'Failed to activate license.', 'subscription-consulting-im' ); ?></p>
        </div>
    <?php endif; ?>

    <div class="scim-license-status scim-status-box scim-status-<?php echo esc_attr($status); ?>">
        <h2><?php esc_html_e( 'License Status', 'subscription-consulting-im' ); ?></h2>
        <p>
            <?php if ($status === 'active') : ?>
                <strong><?php esc_html_e( 'Status:', 'subscription-consulting-im' ); ?></strong> <span class="dashicons dashicons-yes-alt"></span> <?php esc_html_e( 'Active', 'subscription-consulting-im' ); ?><br>
                <strong><?php esc_html_e( 'Your Key:', 'subscription-consulting-im' ); ?></strong> <code><?php echo esc_html($display_key); ?></code>
            <?php else : ?>
                 <strong><?php esc_html_e( 'Status:', 'subscription-consulting-im' ); ?></strong> <span class="dashicons dashicons-warning"></span> <?php esc_html_e( 'Inactive', 'subscription-consulting-im' ); ?><br>
                 <?php esc_html_e( 'Please enter your license key to activate the plugin.', 'subscription-consulting-im' ); ?>
            <?php endif; ?>
        </p>
    </div>

    <?php if ($status === 'active') : ?>
        <form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
            <input type="hidden" name="action" value="scim_deactivate_license">
            <?php wp_nonce_field( 'scim_deactivate_license_nonce', 'scim_license_nonce' ); ?>
            <p class="submit">
                <?php submit_button( __( 'Deactivate License', 'subscription-consulting-im' ), 'delete scim-button-warning', 'submit', false ); ?>
            </p>
        </form>
    <?php else : ?>
        <form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
            <input type="hidden" name="action" value="scim_activate_license">
            <?php wp_nonce_field( 'scim_activate_license_nonce', 'scim_license_nonce' ); ?>
            
            <table class="form-table">
                <tr>
                    <th scope="row">
                        <label for="scim_license_key_input"><?php esc_html_e( 'License Key', 'subscription-consulting-im' ); ?></label>
                    </th>
                    <td>
                        <input type="text" id="scim_license_key_input" name="scim_license_key_input" class="regular-text" value="" required>
                        <p class="description"><?php esc_html_e( 'Enter your lifetime license key.', 'subscription-consulting-im' ); ?></p>
                    </td>
                </tr>
            </table>
            <p class="submit">
                <?php submit_button( __( 'Activate License', 'subscription-consulting-im' ), 'primary', 'submit', false ); ?>
            </p>
        </form>
    <?php endif; ?>

</div> 