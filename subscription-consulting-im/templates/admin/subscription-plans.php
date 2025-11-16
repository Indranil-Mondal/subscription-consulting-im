<?php
/**
 * Admin Subscription Plans template.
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

// Process actions
$message = '';
if ( isset( $_GET['message'] ) ) {
    switch ( $_GET['message'] ) {
        case '1':
            $message = __( 'Subscription plan added successfully.', 'subscription-consulting-im' );
            break;
        case '2':
            $message = __( 'Subscription plan updated successfully.', 'subscription-consulting-im' );
            break;
        case '3':
            $message = __( 'Subscription plan deleted successfully.', 'subscription-consulting-im' );
            break;
    }
}

// Get subscription plans
$subscription_plans = $subscription_manager->get_subscription_plans();
?>

<div class="wrap">
    <h1 class="wp-heading-inline"><?php esc_html_e( 'Subscription Plans', 'subscription-consulting-im' ); ?></h1>
    <a href="<?php echo esc_url( admin_url( 'admin.php?page=scim-subscription-plans&action=add' ) ); ?>" class="page-title-action"><?php esc_html_e( 'Add New', 'subscription-consulting-im' ); ?></a>
    <hr class="wp-header-end">
    
    <?php if ( ! empty( $message ) ) : ?>
        <div class="notice notice-success is-dismissible">
            <p><?php echo esc_html( $message ); ?></p>
        </div>
    <?php endif; ?>
    
    <?php if ( isset( $_GET['action'] ) && ( $_GET['action'] === 'add' || $_GET['action'] === 'edit' ) ) : 
        // Add/Edit form
        $subscription_plan = array(
            'id' => 0,
            'name' => '',
            'description' => '',
            'price' => '',
            'period_months' => 1,
            'days_per_month' => 1,
            'status' => 'active',
        );
        
        if ( $_GET['action'] === 'edit' && isset( $_GET['id'] ) ) {
            $plan_id = intval( $_GET['id'] );
            $loaded_plan = $subscription_manager->get_subscription_plan( $plan_id );
            if ( $loaded_plan ) {
                $subscription_plan = $loaded_plan;
            }
        }
    ?>
        <h2><?php echo $_GET['action'] === 'add' ? esc_html__( 'Add Subscription Plan', 'subscription-consulting-im' ) : esc_html__( 'Edit Subscription Plan', 'subscription-consulting-im' ); ?></h2>
        
        <form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
            <?php wp_nonce_field( $_GET['action'] === 'add' ? 'scim_add_subscription_plan' : 'scim_update_subscription_plan', 'scim_nonce' ); ?>
            <input type="hidden" name="action" value="<?php echo $_GET['action'] === 'add' ? 'scim_add_subscription_plan' : 'scim_update_subscription_plan'; ?>">
            <?php if ( $_GET['action'] === 'edit' ) : ?>
                <input type="hidden" name="plan_id" value="<?php echo esc_attr( $subscription_plan['id'] ); ?>">
            <?php endif; ?>
            
            <table class="form-table">
                <tr>
                    <th scope="row"><label for="name"><?php esc_html_e( 'Name', 'subscription-consulting-im' ); ?></label></th>
                    <td>
                        <input type="text" name="name" id="name" class="regular-text" value="<?php echo esc_attr( $subscription_plan['name'] ); ?>" required>
                    </td>
                </tr>
                <tr>
                    <th scope="row"><label for="description"><?php esc_html_e( 'Description', 'subscription-consulting-im' ); ?></label></th>
                    <td>
                        <textarea name="description" id="description" class="large-text" rows="5"><?php echo esc_textarea( $subscription_plan['description'] ); ?></textarea>
                    </td>
                </tr>
                <tr>
                    <th scope="row"><label for="price"><?php esc_html_e( 'Price', 'subscription-consulting-im' ); ?></label></th>
                    <td>
                        <input type="number" name="price" id="price" class="regular-text" value="<?php echo esc_attr( $subscription_plan['price'] ); ?>" step="0.01" min="0" required>
                        <p class="description"><?php esc_html_e( 'Price in your store currency.', 'subscription-consulting-im' ); ?></p>
                    </td>
                </tr>
                <tr>
                    <th scope="row"><label for="period_months"><?php esc_html_e( 'Period (Months)', 'subscription-consulting-im' ); ?></label></th>
                    <td>
                        <input type="number" name="period_months" id="period_months" class="small-text" value="<?php echo esc_attr( $subscription_plan['period_months'] ); ?>" min="1" required>
                        <p class="description"><?php esc_html_e( 'Subscription duration in months.', 'subscription-consulting-im' ); ?></p>
                    </td>
                </tr>
                <tr>
                    <th scope="row"><label for="days_per_month"><?php esc_html_e( 'Consulting Days Per Month', 'subscription-consulting-im' ); ?></label></th>
                    <td>
                        <input type="number" name="days_per_month" id="days_per_month" class="small-text" value="<?php echo esc_attr( $subscription_plan['days_per_month'] ); ?>" min="1" required>
                        <p class="description"><?php esc_html_e( 'Number of consulting days the user gets each month.', 'subscription-consulting-im' ); ?></p>
                    </td>
                </tr>
                <tr>
                    <th scope="row"><label for="status"><?php esc_html_e( 'Status', 'subscription-consulting-im' ); ?></label></th>
                    <td>
                        <select name="status" id="status" class="regular-text">
                            <option value="active" <?php selected( $subscription_plan['status'], 'active' ); ?>><?php esc_html_e( 'Active', 'subscription-consulting-im' ); ?></option>
                            <option value="inactive" <?php selected( $subscription_plan['status'], 'inactive' ); ?>><?php esc_html_e( 'Inactive', 'subscription-consulting-im' ); ?></option>
                        </select>
                        <p class="description"><?php esc_html_e( 'Inactive plans will not be available for purchase.', 'subscription-consulting-im' ); ?></p>
                    </td>
                </tr>
            </table>
            
            <p class="submit">
                <input type="submit" name="submit" id="submit" class="button button-primary" value="<?php echo $_GET['action'] === 'add' ? esc_attr__( 'Add Subscription Plan', 'subscription-consulting-im' ) : esc_attr__( 'Update Subscription Plan', 'subscription-consulting-im' ); ?>">
                <a href="<?php echo esc_url( admin_url( 'admin.php?page=scim-subscription-plans' ) ); ?>" class="button"><?php esc_html_e( 'Cancel', 'subscription-consulting-im' ); ?></a>
            </p>
        </form>
    <?php else : ?>
        <!-- Subscription plans list -->
        <table class="wp-list-table widefat fixed striped">
            <thead>
                <tr>
                    <th scope="col" class="manage-column column-id"><?php esc_html_e( 'ID', 'subscription-consulting-im' ); ?></th>
                    <th scope="col" class="manage-column column-name"><?php esc_html_e( 'Name', 'subscription-consulting-im' ); ?></th>
                    <th scope="col" class="manage-column column-price"><?php esc_html_e( 'Price', 'subscription-consulting-im' ); ?></th>
                    <th scope="col" class="manage-column column-period"><?php esc_html_e( 'Period (Months)', 'subscription-consulting-im' ); ?></th>
                    <th scope="col" class="manage-column column-consulting-days"><?php esc_html_e( 'Consulting Days/Month', 'subscription-consulting-im' ); ?></th>
                    <th scope="col" class="manage-column column-status"><?php esc_html_e( 'Status', 'subscription-consulting-im' ); ?></th>
                    <th scope="col" class="manage-column column-actions"><?php esc_html_e( 'Actions', 'subscription-consulting-im' ); ?></th>
                </tr>
            </thead>
            <tbody>
                <?php if ( ! empty( $subscription_plans ) ) : ?>
                    <?php foreach ( $subscription_plans as $plan ) : ?>
                        <tr>
                            <td><?php echo esc_html( $plan['id'] ); ?></td>
                            <td>
                                <strong><?php echo esc_html( $plan['name'] ); ?></strong>
                                <?php if ( ! empty( $plan['description'] ) ) : ?>
                                    <div class="row-actions">
                                        <span class="description"><?php echo wp_trim_words( $plan['description'], 10, '...' ); ?></span>
                                    </div>
                                <?php endif; ?>
                            </td>
                            <td><?php echo esc_html( number_format( $plan['price'], 2 ) . ' ' . get_woocommerce_currency_symbol() ); ?></td>
                            <td><?php echo esc_html( $plan['period_months'] ); ?></td>
                            <td><?php echo esc_html( $plan['days_per_month'] ); ?></td>
                            <td>
                                <span class="scim-status scim-status-<?php echo esc_attr( $plan['status'] ); ?>">
                                    <?php echo $plan['status'] === 'active' ? esc_html__( 'Active', 'subscription-consulting-im' ) : esc_html__( 'Inactive', 'subscription-consulting-im' ); ?>
                                </span>
                            </td>
                            <td>
                                <a href="<?php echo esc_url( admin_url( 'admin.php?page=scim-subscription-plans&action=edit&id=' . $plan['id'] ) ); ?>" class="button button-small"><?php esc_html_e( 'Edit', 'subscription-consulting-im' ); ?></a>
                                <a href="<?php echo esc_url( wp_nonce_url( admin_url( 'admin-post.php?action=scim_delete_subscription_plan&plan_id=' . $plan['id'] ), 'scim_delete_subscription_plan', 'scim_nonce' ) ); ?>" class="button button-small" onclick="return confirm('<?php esc_attr_e( 'Are you sure you want to delete this subscription plan?', 'subscription-consulting-im' ); ?>');"><?php esc_html_e( 'Delete', 'subscription-consulting-im' ); ?></a>
                                
                                <?php if ( class_exists( 'WooCommerce' ) ) : ?>
                                    <a href="<?php echo esc_url( admin_url( 'post-new.php?post_type=product&subscription_plan_id=' . $plan['id'] ) ); ?>" class="button button-small"><?php esc_html_e( 'Create Product', 'subscription-consulting-im' ); ?></a>
                                <?php endif; ?>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                <?php else : ?>
                    <tr>
                        <td colspan="7"><?php esc_html_e( 'No subscription plans found.', 'subscription-consulting-im' ); ?></td>
                    </tr>
                <?php endif; ?>
            </tbody>
        </table>
    <?php endif; ?>
</div>

<style>
    .scim-status {
        display: inline-block;
        padding: 3px 8px;
        border-radius: 3px;
        font-weight: bold;
    }
    
    .scim-status-active {
        background-color: #dff0d8;
        color: #3c763d;
    }
    
    .scim-status-inactive {
        background-color: #f2dede;
        color: #a94442;
    }
</style> 