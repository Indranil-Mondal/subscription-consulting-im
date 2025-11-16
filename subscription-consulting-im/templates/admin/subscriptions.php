<?php
/**
 * Admin Subscriptions template.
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
            $message = __( 'Subscription added successfully.', 'subscription-consulting-im' );
            break;
        case '2':
            $message = __( 'Subscription updated successfully.', 'subscription-consulting-im' );
            break;
        case '3':
            $message = __( 'Subscription deleted successfully.', 'subscription-consulting-im' );
            break;
    }
}

// Get subscriptions
$subscriptions = $subscription_manager->get_subscriptions();

// Get subscription plans
$plans = $subscription_manager->get_subscription_plans();
$plans_by_id = array();
foreach ( $plans as $plan ) {
    $plans_by_id[ $plan['id'] ] = $plan;
}
?>

<div class="wrap">
    <h1 class="wp-heading-inline"><?php esc_html_e( 'Subscriptions', 'subscription-consulting-im' ); ?></h1>
    <a href="<?php echo esc_url( admin_url( 'admin.php?page=scim-subscriptions&action=add' ) ); ?>" class="page-title-action"><?php esc_html_e( 'Add New', 'subscription-consulting-im' ); ?></a>
    <hr class="wp-header-end">
    
    <?php if ( ! empty( $message ) ) : ?>
        <div class="notice notice-success is-dismissible">
            <p><?php echo esc_html( $message ); ?></p>
        </div>
    <?php endif; ?>
    
    <?php if ( isset( $_GET['action'] ) && ( $_GET['action'] === 'add' || $_GET['action'] === 'edit' ) ) : 
        // Add/Edit form
        $subscription = array(
            'id' => 0,
            'user_id' => '',
            'plan_id' => '',
            'start_date' => date( 'Y-m-d' ),
            'end_date' => date( 'Y-m-d', strtotime( '+1 month' ) ),
            'status' => 'active',
        );
        
        if ( $_GET['action'] === 'edit' && isset( $_GET['id'] ) ) {
            $subscription_id = intval( $_GET['id'] );
            $loaded_subscription = $subscription_manager->get_subscription( $subscription_id );
            if ( $loaded_subscription ) {
                $subscription = $loaded_subscription;
            }
        }
        
        // Get users
        $users = get_users( array( 'fields' => array( 'ID', 'display_name' ) ) );
    ?>
        <h2><?php echo $_GET['action'] === 'add' ? esc_html__( 'Add Subscription', 'subscription-consulting-im' ) : esc_html__( 'Edit Subscription', 'subscription-consulting-im' ); ?></h2>
        
        <form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
            <?php wp_nonce_field( $_GET['action'] === 'add' ? 'scim_add_subscription' : 'scim_update_subscription', 'scim_nonce' ); ?>
            <input type="hidden" name="action" value="<?php echo $_GET['action'] === 'add' ? 'scim_add_subscription' : 'scim_update_subscription'; ?>">
            <?php if ( $_GET['action'] === 'edit' ) : ?>
                <input type="hidden" name="subscription_id" value="<?php echo esc_attr( $subscription['id'] ); ?>">
            <?php endif; ?>
            
            <table class="form-table">
                <tr>
                    <th scope="row"><label for="user_id"><?php esc_html_e( 'User', 'subscription-consulting-im' ); ?></label></th>
                    <td>
                        <select name="user_id" id="user_id" class="regular-text" required>
                            <option value=""><?php esc_html_e( 'Select a user', 'subscription-consulting-im' ); ?></option>
                            <?php foreach ( $users as $user ) : ?>
                                <option value="<?php echo esc_attr( $user->ID ); ?>" <?php selected( $subscription['user_id'], $user->ID ); ?>><?php echo esc_html( $user->display_name ); ?> (ID: <?php echo esc_html( $user->ID ); ?>)</option>
                            <?php endforeach; ?>
                        </select>
                    </td>
                </tr>
                <tr>
                    <th scope="row"><label for="plan_id"><?php esc_html_e( 'Subscription Plan', 'subscription-consulting-im' ); ?></label></th>
                    <td>
                        <select name="plan_id" id="plan_id" class="regular-text" required>
                            <option value=""><?php esc_html_e( 'Select a plan', 'subscription-consulting-im' ); ?></option>
                            <?php foreach ( $plans as $plan ) : ?>
                                <option value="<?php echo esc_attr( $plan['id'] ); ?>" <?php selected( $subscription['plan_id'], $plan['id'] ); ?>><?php echo esc_html( $plan['name'] ); ?> (<?php echo esc_html( $plan['days_per_month'] ); ?> <?php esc_html_e( 'days/month', 'subscription-consulting-im' ); ?>)</option>
                            <?php endforeach; ?>
                        </select>
                    </td>
                </tr>
                <tr>
                    <th scope="row"><label for="start_date"><?php esc_html_e( 'Start Date', 'subscription-consulting-im' ); ?></label></th>
                    <td>
                        <input type="date" name="start_date" id="start_date" class="regular-text" value="<?php echo esc_attr( $subscription['start_date'] ); ?>" required>
                    </td>
                </tr>
                <tr>
                    <th scope="row"><label for="end_date"><?php esc_html_e( 'End Date', 'subscription-consulting-im' ); ?></label></th>
                    <td>
                        <input type="date" name="end_date" id="end_date" class="regular-text" value="<?php echo esc_attr( $subscription['end_date'] ); ?>" required>
                    </td>
                </tr>
                <tr>
                    <th scope="row"><label for="status"><?php esc_html_e( 'Status', 'subscription-consulting-im' ); ?></label></th>
                    <td>
                        <select name="status" id="status" class="regular-text" required>
                            <option value="active" <?php selected( $subscription['status'], 'active' ); ?>><?php esc_html_e( 'Active', 'subscription-consulting-im' ); ?></option>
                            <option value="expired" <?php selected( $subscription['status'], 'expired' ); ?>><?php esc_html_e( 'Expired', 'subscription-consulting-im' ); ?></option>
                            <option value="cancelled" <?php selected( $subscription['status'], 'cancelled' ); ?>><?php esc_html_e( 'Cancelled', 'subscription-consulting-im' ); ?></option>
                        </select>
                    </td>
                </tr>
            </table>
            
            <p class="submit">
                <input type="submit" name="submit" id="submit" class="button button-primary" value="<?php echo $_GET['action'] === 'add' ? esc_attr__( 'Add Subscription', 'subscription-consulting-im' ) : esc_attr__( 'Update Subscription', 'subscription-consulting-im' ); ?>">
                <a href="<?php echo esc_url( admin_url( 'admin.php?page=scim-subscriptions' ) ); ?>" class="button"><?php esc_html_e( 'Cancel', 'subscription-consulting-im' ); ?></a>
            </p>
        </form>
    <?php else : ?>
        <!-- Subscriptions list -->
        <form method="get">
            <input type="hidden" name="page" value="scim-subscriptions">
            
            <div class="tablenav top">
                <div class="alignleft actions">
                    <label for="filter-by-status" class="screen-reader-text"><?php esc_html_e( 'Filter by status', 'subscription-consulting-im' ); ?></label>
                    <select name="status" id="filter-by-status">
                        <option value=""><?php esc_html_e( 'All statuses', 'subscription-consulting-im' ); ?></option>
                        <option value="active" <?php selected( isset( $_GET['status'] ) ? $_GET['status'] : '', 'active' ); ?>><?php esc_html_e( 'Active', 'subscription-consulting-im' ); ?></option>
                        <option value="expired" <?php selected( isset( $_GET['status'] ) ? $_GET['status'] : '', 'expired' ); ?>><?php esc_html_e( 'Expired', 'subscription-consulting-im' ); ?></option>
                        <option value="cancelled" <?php selected( isset( $_GET['status'] ) ? $_GET['status'] : '', 'cancelled' ); ?>><?php esc_html_e( 'Cancelled', 'subscription-consulting-im' ); ?></option>
                    </select>
                    
                    <input type="submit" name="filter_action" id="post-query-submit" class="button" value="<?php esc_attr_e( 'Filter', 'subscription-consulting-im' ); ?>">
                </div>
                <br class="clear">
            </div>
        </form>
        
        <table class="wp-list-table widefat fixed striped">
            <thead>
                <tr>
                    <th scope="col" class="manage-column column-id"><?php esc_html_e( 'ID', 'subscription-consulting-im' ); ?></th>
                    <th scope="col" class="manage-column column-user"><?php esc_html_e( 'User', 'subscription-consulting-im' ); ?></th>
                    <th scope="col" class="manage-column column-plan"><?php esc_html_e( 'Plan', 'subscription-consulting-im' ); ?></th>
                    <th scope="col" class="manage-column column-start-date"><?php esc_html_e( 'Start Date', 'subscription-consulting-im' ); ?></th>
                    <th scope="col" class="manage-column column-end-date"><?php esc_html_e( 'End Date', 'subscription-consulting-im' ); ?></th>
                    <th scope="col" class="manage-column column-status"><?php esc_html_e( 'Status', 'subscription-consulting-im' ); ?></th>
                    <th scope="col" class="manage-column column-actions"><?php esc_html_e( 'Actions', 'subscription-consulting-im' ); ?></th>
                </tr>
            </thead>
            <tbody>
                <?php if ( ! empty( $subscriptions ) ) : ?>
                    <?php foreach ( $subscriptions as $subscription ) : 
                        $user = get_userdata( $subscription['user_id'] );
                        $plan = isset( $plans_by_id[ $subscription['plan_id'] ] ) ? $plans_by_id[ $subscription['plan_id'] ] : null;
                    ?>
                        <tr>
                            <td><?php echo esc_html( $subscription['id'] ); ?></td>
                            <td><?php echo $user ? esc_html( $user->display_name ) : esc_html__( 'Unknown', 'subscription-consulting-im' ); ?></td>
                            <td><?php echo $plan ? esc_html( $plan['name'] ) : esc_html__( 'Unknown', 'subscription-consulting-im' ); ?></td>
                            <td><?php echo esc_html( date_i18n( get_option( 'date_format' ), strtotime( $subscription['start_date'] ) ) ); ?></td>
                            <td><?php echo esc_html( date_i18n( get_option( 'date_format' ), strtotime( $subscription['end_date'] ) ) ); ?></td>
                            <td><span class="scim-status scim-status-<?php echo esc_attr( $subscription['status'] ); ?>"><?php echo esc_html( ucfirst( $subscription['status'] ) ); ?></span></td>
                            <td>
                                <a href="<?php echo esc_url( admin_url( 'admin.php?page=scim-subscriptions&action=edit&id=' . $subscription['id'] ) ); ?>" class="button button-small"><?php esc_html_e( 'Edit', 'subscription-consulting-im' ); ?></a>
                                <a href="<?php echo esc_url( wp_nonce_url( admin_url( 'admin-post.php?action=scim_delete_subscription&subscription_id=' . $subscription['id'] ), 'scim_delete_subscription', 'scim_nonce' ) ); ?>" class="button button-small" onclick="return confirm('<?php esc_attr_e( 'Are you sure you want to delete this subscription?', 'subscription-consulting-im' ); ?>');"><?php esc_html_e( 'Delete', 'subscription-consulting-im' ); ?></a>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                <?php else : ?>
                    <tr>
                        <td colspan="7"><?php esc_html_e( 'No subscriptions found.', 'subscription-consulting-im' ); ?></td>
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
</style> 