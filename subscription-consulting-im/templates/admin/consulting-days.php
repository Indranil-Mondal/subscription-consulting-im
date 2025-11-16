<?php
/**
 * Admin Consulting Days template.
 *
 * @package    Subscription_Consulting_IM
 * @subpackage Subscription_Consulting_IM/templates/admin
 */

// Exit if accessed directly.
if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

// Get managers
$consulting_days_manager = new Subscription_Consulting_IM_Consulting_Days_Manager();
$consultant_manager = new Subscription_Consulting_IM_Consultant_Manager();
$subscription_manager = new Subscription_Consulting_IM_Subscription_Manager();

// Process actions
$message = '';
if ( isset( $_GET['message'] ) ) {
    switch ( $_GET['message'] ) {
        case '1':
            $message = __( 'Consulting day added successfully.', 'subscription-consulting-im' );
            break;
        case '2':
            $message = __( 'Consulting day updated successfully.', 'subscription-consulting-im' );
            break;
        case '3':
            $message = __( 'Consulting day deleted successfully.', 'subscription-consulting-im' );
            break;
    }
}

// Get consulting days with pagination
$current_page = isset( $_GET['paged'] ) ? max( 1, intval( $_GET['paged'] ) ) : 1;
$per_page = 20;
$offset = ( $current_page - 1 ) * $per_page;

// Filter parameters
$status = isset( $_GET['status'] ) ? sanitize_text_field( $_GET['status'] ) : '';
$user_id = isset( $_GET['user_id'] ) ? intval( $_GET['user_id'] ) : 0;
$consultant_id = isset( $_GET['consultant_id'] ) ? intval( $_GET['consultant_id'] ) : 0;

// Build args
$args = array(
    'limit' => $per_page,
    'offset' => $offset,
    'orderby' => 'date',
    'order' => 'DESC',
);

if ( ! empty( $status ) ) {
    $args['status'] = $status;
}

if ( ! empty( $user_id ) ) {
    $args['user_id'] = $user_id;
}

if ( ! empty( $consultant_id ) ) {
    $args['consultant_id'] = $consultant_id;
}

// Get consulting days and total count
$consulting_days = $consulting_days_manager->get_consulting_days( $args );
$total_items = $consulting_days_manager->get_consulting_days_count( $args );

// Calculate pagination
$total_pages = ceil( $total_items / $per_page );

// Get consultants for filter
$consultants = $consultant_manager->get_consultants();
$consultants_by_id = array();
foreach ( $consultants as $consultant ) {
    $consultants_by_id[ $consultant['id'] ] = $consultant;
}

// Get users for filter
$users = get_users( array( 'fields' => array( 'ID', 'display_name' ) ) );
?>

<div class="wrap">
    <h1 class="wp-heading-inline"><?php esc_html_e( 'Consulting Days', 'subscription-consulting-im' ); ?></h1>
    <a href="<?php echo esc_url( admin_url( 'admin.php?page=scim-consulting-days&action=add' ) ); ?>" class="page-title-action"><?php esc_html_e( 'Add New', 'subscription-consulting-im' ); ?></a>
    <hr class="wp-header-end">
    
    <?php if ( ! empty( $message ) ) : ?>
        <div class="notice notice-success is-dismissible">
            <p><?php echo esc_html( $message ); ?></p>
        </div>
    <?php endif; ?>
    
    <?php if ( isset( $_GET['action'] ) && ( $_GET['action'] === 'add' || $_GET['action'] === 'edit' ) ) : 
        // Add/Edit form
        $consulting_day = array(
            'id' => 0,
            'user_id' => 0,
            'consultant_id' => 0,
            'date' => date( 'Y-m-d' ),
            'status' => 'scheduled',
            'notes' => '',
        );
        
        if ( $_GET['action'] === 'edit' && isset( $_GET['id'] ) ) {
            $consulting_day_id = intval( $_GET['id'] );
            $loaded_consulting_day = $consulting_days_manager->get_consulting_day( $consulting_day_id );
            if ( $loaded_consulting_day ) {
                $consulting_day = $loaded_consulting_day;
            }
        }
    ?>
        <h2><?php echo $_GET['action'] === 'add' ? esc_html__( 'Add Consulting Day', 'subscription-consulting-im' ) : esc_html__( 'Edit Consulting Day', 'subscription-consulting-im' ); ?></h2>
        
        <form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
            <?php wp_nonce_field( $_GET['action'] === 'add' ? 'scim_add_consulting_day' : 'scim_update_consulting_day', 'scim_nonce' ); ?>
            <input type="hidden" name="action" value="<?php echo $_GET['action'] === 'add' ? 'scim_add_consulting_day' : 'scim_update_consulting_day'; ?>">
            <?php if ( $_GET['action'] === 'edit' ) : ?>
                <input type="hidden" name="consulting_day_id" value="<?php echo esc_attr( $consulting_day['id'] ); ?>">
                <input type="hidden" name="subscription_id" value="<?php echo esc_attr( $consulting_day['subscription_id'] ); ?>">
            <?php endif; ?>
            
            <table class="form-table">
                <tr>
                    <th scope="row"><label for="user_id"><?php esc_html_e( 'User', 'subscription-consulting-im' ); ?></label></th>
                    <td>
                        <select name="user_id" id="user_id" class="regular-text" required>
                            <option value=""><?php esc_html_e( 'Select a user', 'subscription-consulting-im' ); ?></option>
                            <?php foreach ( $users as $user ) : ?>
                                <option value="<?php echo esc_attr( $user->ID ); ?>" <?php selected( $consulting_day['user_id'], $user->ID ); ?>><?php echo esc_html( $user->display_name . ' (' . $user->ID . ')' ); ?></option>
                            <?php endforeach; ?>
                        </select>
                        <p class="description" id="subscription-status"></p>
                    </td>
                </tr>
                <tr>
                    <th scope="row"><label for="consultant_id"><?php esc_html_e( 'Consultant', 'subscription-consulting-im' ); ?></label></th>
                    <td>
                        <select name="consultant_id" id="consultant_id" class="regular-text" required>
                            <option value=""><?php esc_html_e( 'Select a consultant', 'subscription-consulting-im' ); ?></option>
                            <?php foreach ( $consultants as $consultant ) : ?>
                                <option value="<?php echo esc_attr( $consultant['id'] ); ?>" <?php selected( $consulting_day['consultant_id'], $consultant['id'] ); ?>><?php echo esc_html( $consultant['name'] . ' (' . $consultant['category'] . ')' ); ?></option>
                            <?php endforeach; ?>
                        </select>
                    </td>
                </tr>
                <tr>
                    <th scope="row"><label for="date"><?php esc_html_e( 'Date', 'subscription-consulting-im' ); ?></label></th>
                    <td>
                        <input type="date" name="date" id="date" class="regular-text" value="<?php echo esc_attr( $consulting_day['date'] ); ?>" required>
                    </td>
                </tr>
                <tr>
                    <th scope="row"><label for="status"><?php esc_html_e( 'Status', 'subscription-consulting-im' ); ?></label></th>
                    <td>
                        <select name="status" id="status" class="regular-text" required>
                            <option value="scheduled" <?php selected( $consulting_day['status'], 'scheduled' ); ?>><?php esc_html_e( 'Scheduled', 'subscription-consulting-im' ); ?></option>
                            <option value="completed" <?php selected( $consulting_day['status'], 'completed' ); ?>><?php esc_html_e( 'Completed', 'subscription-consulting-im' ); ?></option>
                            <option value="cancelled" <?php selected( $consulting_day['status'], 'cancelled' ); ?>><?php esc_html_e( 'Cancelled', 'subscription-consulting-im' ); ?></option>
                        </select>
                    </td>
                </tr>
                <tr>
                    <th scope="row"><label for="notes"><?php esc_html_e( 'Notes', 'subscription-consulting-im' ); ?></label></th>
                    <td>
                        <textarea name="notes" id="notes" class="large-text" rows="5"><?php echo esc_textarea( $consulting_day['notes'] ); ?></textarea>
                    </td>
                </tr>
            </table>
            
            <p class="submit">
                <input type="submit" name="submit" id="submit" class="button button-primary" value="<?php echo $_GET['action'] === 'add' ? esc_attr__( 'Add Consulting Day', 'subscription-consulting-im' ) : esc_attr__( 'Update Consulting Day', 'subscription-consulting-im' ); ?>">
                <a href="<?php echo esc_url( admin_url( 'admin.php?page=scim-consulting-days' ) ); ?>" class="button"><?php esc_html_e( 'Cancel', 'subscription-consulting-im' ); ?></a>
            </p>
        </form>
        
        <script>
            jQuery(document).ready(function($) {
                // Check user subscription status
                $('#user_id').change(function() {
                    var userId = $(this).val();
                    if (userId) {
                        $.ajax({
                            url: ajaxurl,
                            type: 'POST',
                            data: {
                                action: 'scim_check_user_subscription',
                                user_id: userId,
                                nonce: '<?php echo wp_create_nonce( 'scim_check_user_subscription' ); ?>'
                            },
                            success: function(response) {
                                if (response.success) {
                                    if (response.data.has_active_subscription) {
                                        $('#subscription-status').html('<?php esc_html_e( 'User has an active subscription.', 'subscription-consulting-im' ); ?>').css('color', 'green');
                                    } else {
                                        $('#subscription-status').html('<?php esc_html_e( 'Warning: User does not have an active subscription.', 'subscription-consulting-im' ); ?>').css('color', 'red');
                                    }
                                }
                            }
                        });
                    } else {
                        $('#subscription-status').html('');
                    }
                });
                
                // Trigger on load if user is selected
                if ($('#user_id').val()) {
                    $('#user_id').trigger('change');
                }
            });
        </script>
    <?php else : ?>
        <!-- Filter form -->
        <form method="get" id="consulting-days-filter">
            <input type="hidden" name="page" value="scim-consulting-days">
            
            <div class="tablenav top">
                <div class="alignleft actions">
                    <select name="status" id="filter-by-status">
                        <option value=""><?php esc_html_e( 'All statuses', 'subscription-consulting-im' ); ?></option>
                        <option value="scheduled" <?php selected( $status, 'scheduled' ); ?>><?php esc_html_e( 'Scheduled', 'subscription-consulting-im' ); ?></option>
                        <option value="completed" <?php selected( $status, 'completed' ); ?>><?php esc_html_e( 'Completed', 'subscription-consulting-im' ); ?></option>
                        <option value="cancelled" <?php selected( $status, 'cancelled' ); ?>><?php esc_html_e( 'Cancelled', 'subscription-consulting-im' ); ?></option>
                    </select>
                    
                    <select name="user_id" id="filter-by-user">
                        <option value=""><?php esc_html_e( 'All users', 'subscription-consulting-im' ); ?></option>
                        <?php foreach ( $users as $user ) : ?>
                            <option value="<?php echo esc_attr( $user->ID ); ?>" <?php selected( $user_id, $user->ID ); ?>><?php echo esc_html( $user->display_name ); ?></option>
                        <?php endforeach; ?>
                    </select>
                    
                    <select name="consultant_id" id="filter-by-consultant">
                        <option value=""><?php esc_html_e( 'All consultants', 'subscription-consulting-im' ); ?></option>
                        <?php foreach ( $consultants as $consultant ) : ?>
                            <option value="<?php echo esc_attr( $consultant['id'] ); ?>" <?php selected( $consultant_id, $consultant['id'] ); ?>><?php echo esc_html( $consultant['name'] ); ?></option>
                        <?php endforeach; ?>
                    </select>
                    
                    <input type="submit" name="filter_action" id="post-query-submit" class="button" value="<?php esc_attr_e( 'Filter', 'subscription-consulting-im' ); ?>">
                </div>
                <br class="clear">
            </div>
        </form>
        
        <!-- Consulting days list -->
        <table class="wp-list-table widefat fixed striped">
            <thead>
                <tr>
                    <th scope="col" class="manage-column column-id"><?php esc_html_e( 'ID', 'subscription-consulting-im' ); ?></th>
                    <th scope="col" class="manage-column column-user"><?php esc_html_e( 'User', 'subscription-consulting-im' ); ?></th>
                    <th scope="col" class="manage-column column-consultant"><?php esc_html_e( 'Consultant', 'subscription-consulting-im' ); ?></th>
                    <th scope="col" class="manage-column column-date"><?php esc_html_e( 'Date', 'subscription-consulting-im' ); ?></th>
                    <th scope="col" class="manage-column column-status"><?php esc_html_e( 'Status', 'subscription-consulting-im' ); ?></th>
                    <th scope="col" class="manage-column column-notes"><?php esc_html_e( 'Notes', 'subscription-consulting-im' ); ?></th>
                    <th scope="col" class="manage-column column-actions"><?php esc_html_e( 'Actions', 'subscription-consulting-im' ); ?></th>
                </tr>
            </thead>
            <tbody>
                <?php if ( ! empty( $consulting_days ) ) : ?>
                    <?php foreach ( $consulting_days as $consulting_day ) : ?>
                        <tr>
                            <td><?php echo esc_html( $consulting_day['id'] ); ?></td>
                            <td>
                                <?php 
                                $user = get_user_by( 'id', $consulting_day['user_id'] );
                                echo $user ? esc_html( $user->display_name ) : esc_html__( 'Unknown', 'subscription-consulting-im' );
                                ?>
                            </td>
                            <td>
                                <?php
                                $consultant_name = isset( $consultants_by_id[ $consulting_day['consultant_id'] ] ) ? $consultants_by_id[ $consulting_day['consultant_id'] ]['name'] : __( 'Unknown', 'subscription-consulting-im' );
                                echo esc_html( $consultant_name );
                                ?>
                            </td>
                            <td><?php echo esc_html( date_i18n( get_option( 'date_format' ), strtotime( $consulting_day['date'] ) ) ); ?></td>
                            <td><span class="scim-status scim-status-<?php echo esc_attr( $consulting_day['status'] ); ?>"><?php echo esc_html( ucfirst( $consulting_day['status'] ) ); ?></span></td>
                            <td><?php echo esc_html( wp_trim_words( $consulting_day['notes'], 10, '...' ) ); ?></td>
                            <td class="actions">
                                <a href="<?php echo esc_url( admin_url( 'admin.php?page=scim-consulting-days&action=edit&id=' . $consulting_day['id'] ) ); ?>" class="button button-small"><?php esc_html_e( 'Edit', 'subscription-consulting-im' ); ?></a>

                                <?php if ($consulting_day['status'] === 'scheduled'): ?>
                                    <form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" style="display:inline; margin-left: 5px;">
                                        <?php wp_nonce_field( 'scim_update_consulting_day', 'scim_nonce' ); ?>
                                        <input type="hidden" name="action" value="scim_update_consulting_day">
                                        <input type="hidden" name="consulting_day_id" value="<?php echo esc_attr( $consulting_day['id'] ); ?>">
                                        <input type="hidden" name="subscription_id" value="<?php echo esc_attr( $consulting_day['subscription_id'] ); ?>">
                                        <input type="hidden" name="user_id" value="<?php echo esc_attr( $consulting_day['user_id'] ); ?>">
                                        <input type="hidden" name="consultant_id" value="<?php echo esc_attr( $consulting_day['consultant_id'] ); ?>">
                                        <input type="hidden" name="date" value="<?php echo esc_attr( $consulting_day['date'] ); ?>">
                                        <input type="hidden" name="status" value="completed">
                                        <button type="submit" class="button button-small"><?php esc_html_e( 'Mark Completed', 'subscription-consulting-im' ); ?></button>
                                    </form>
                                <?php endif; ?>

                                <?php if ($consulting_day['status'] !== 'cancelled'): ?>
                                    <form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" style="display:inline; margin-left: 5px;">
                                        <?php wp_nonce_field( 'scim_update_consulting_day', 'scim_nonce' ); ?>
                                        <input type="hidden" name="action" value="scim_update_consulting_day">
                                        <input type="hidden" name="consulting_day_id" value="<?php echo esc_attr( $consulting_day['id'] ); ?>">
                                        <input type="hidden" name="subscription_id" value="<?php echo esc_attr( $consulting_day['subscription_id'] ); ?>">
                                        <input type="hidden" name="user_id" value="<?php echo esc_attr( $consulting_day['user_id'] ); ?>">
                                        <input type="hidden" name="consultant_id" value="<?php echo esc_attr( $consulting_day['consultant_id'] ); ?>">
                                        <input type="hidden" name="date" value="<?php echo esc_attr( $consulting_day['date'] ); ?>">
                                        <input type="hidden" name="status" value="cancelled">
                                        <button type="submit" class="button button-small" onclick="return confirm('<?php esc_attr_e( 'Are you sure you want to cancel this consulting day?', 'subscription-consulting-im' ); ?>');"><?php esc_html_e( 'Cancel', 'subscription-consulting-im' ); ?></button>
                                    </form>
                                <?php endif; ?>

                                <a href="<?php echo esc_url( wp_nonce_url( admin_url( 'admin-post.php?action=scim_delete_consulting_day&id=' . $consulting_day['id'] ), 'scim_delete_consulting_day', 'scim_nonce' ) ); ?>" class="button button-small" onclick="return confirm('<?php esc_attr_e( 'Are you sure you want to delete this consulting day record permanently?', 'subscription-consulting-im' ); ?>');"><?php esc_html_e( 'Delete', 'subscription-consulting-im' ); ?></a>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                <?php else : ?>
                    <tr>
                        <td colspan="7"><?php esc_html_e( 'No consulting days found.', 'subscription-consulting-im' ); ?></td>
                    </tr>
                <?php endif; ?>
            </tbody>
        </table>
        
        <?php
        // Pagination
        if ( $total_pages > 1 ) {
            echo '<div class="tablenav bottom">';
            echo '<div class="tablenav-pages">';
            echo '<span class="displaying-num">' . sprintf( _n( '%s item', '%s items', $total_items, 'subscription-consulting-im' ), number_format_i18n( $total_items ) ) . '</span>';
            echo '<span class="pagination-links">';
            
            if ( $current_page > 1 ) {
                echo '<a class="first-page button" href="' . esc_url( add_query_arg( 'paged', 1 ) ) . '"><span class="screen-reader-text">' . __( 'First page', 'subscription-consulting-im' ) . '</span><span aria-hidden="true">&laquo;</span></a>';
                echo '<a class="prev-page button" href="' . esc_url( add_query_arg( 'paged', max( 1, $current_page - 1 ) ) ) . '"><span class="screen-reader-text">' . __( 'Previous page', 'subscription-consulting-im' ) . '</span><span aria-hidden="true">&lsaquo;</span></a>';
            }
            
            echo '<span class="paging-input">' . sprintf( _x( '%1$s of %2$s', 'paging', 'subscription-consulting-im' ), $current_page, $total_pages ) . '</span>';
            
            if ( $current_page < $total_pages ) {
                echo '<a class="next-page button" href="' . esc_url( add_query_arg( 'paged', min( $total_pages, $current_page + 1 ) ) ) . '"><span class="screen-reader-text">' . __( 'Next page', 'subscription-consulting-im' ) . '</span><span aria-hidden="true">&rsaquo;</span></a>';
                echo '<a class="last-page button" href="' . esc_url( add_query_arg( 'paged', $total_pages ) ) . '"><span class="screen-reader-text">' . __( 'Last page', 'subscription-consulting-im' ) . '</span><span aria-hidden="true">&raquo;</span></a>';
            }
            
            echo '</span>';
            echo '</div>';
            echo '</div>';
        }
        ?>
    <?php endif; ?>
</div>

<!-- Bookings section will be added by include_bookings_in_consulting_days() method -->

<style>
    .scim-status {
        display: inline-block;
        padding: 3px 8px;
        border-radius: 3px;
        font-size: 12px;
        font-weight: bold;
    }
    
    .scim-status-scheduled {
        background-color: #d9edf7;
        color: #31708f;
    }
    
    .scim-status-completed {
        background-color: #dff0d8;
        color: #3c763d;
    }
    
    .scim-status-cancelled {
        background-color: #f2dede;
        color: #a94442;
    }
    
    .actions .button {
        margin-right: 5px;
    }
    
    .scim-subscription-status {
        margin-top: 5px;
        padding: 3px 8px;
        display: inline-block;
        border-radius: 3px;
    }
    
    .scim-subscription-status.active {
        background-color: #dff0d8;
        color: #3c763d;
    }
    
    .scim-subscription-status.inactive {
        background-color: #f2dede;
        color: #a94442;
    }
</style> 