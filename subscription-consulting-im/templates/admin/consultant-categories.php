<?php
/**
 * Admin Consultant Categories template.
 *
 * @package    Subscription_Consulting_IM
 * @subpackage Subscription_Consulting_IM/templates/admin
 */

// Exit if accessed directly.
if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

// Get consultant manager
$consultant_manager = new Subscription_Consulting_IM_Consultant_Manager();

// Process actions
$message = '';
if ( isset( $_GET['message'] ) ) {
    switch ( $_GET['message'] ) {
        case '1':
            $message = __( 'Category added successfully.', 'subscription-consulting-im' );
            break;
        case '2':
            $message = __( 'Category updated successfully.', 'subscription-consulting-im' );
            break;
        case '3':
            $message = __( 'Category deleted successfully.', 'subscription-consulting-im' );
            break;
    }
}

// Process form submission for adding/updating categories
if ( isset( $_POST['scim_category_nonce'] ) && wp_verify_nonce( $_POST['scim_category_nonce'], 'scim_save_category' ) ) {
    $category_name = isset( $_POST['category_name'] ) ? sanitize_text_field( $_POST['category_name'] ) : '';
    $category_id = isset( $_POST['category_id'] ) ? intval( $_POST['category_id'] ) : 0;
    
    if ( ! empty( $category_name ) ) {
        if ( $category_id > 0 ) {
            // Update existing category
            $consultant_manager->update_consultant_category( $category_id, $category_name );
            $message = __( 'Category updated successfully.', 'subscription-consulting-im' );
        } else {
            // Add new category
            $consultant_manager->add_consultant_category( $category_name );
            $message = __( 'Category added successfully.', 'subscription-consulting-im' );
        }
    }
}

// Process category deletion
if ( isset( $_GET['action'] ) && $_GET['action'] === 'delete' && isset( $_GET['id'] ) ) {
    $category_id = intval( $_GET['id'] );
    
    if ( isset( $_GET['_wpnonce'] ) && wp_verify_nonce( $_GET['_wpnonce'], 'delete_category_' . $category_id ) ) {
        $consultant_manager->delete_consultant_category( $category_id );
        $message = __( 'Category deleted successfully.', 'subscription-consulting-im' );
    }
}

// Get all categories
$categories = $consultant_manager->get_all_consultant_categories();

// Get category for editing
$edit_category = array(
    'id' => 0,
    'name' => '',
);

if ( isset( $_GET['action'] ) && $_GET['action'] === 'edit' && isset( $_GET['id'] ) ) {
    $category_id = intval( $_GET['id'] );
    $category = $consultant_manager->get_consultant_category( $category_id );
    
    if ( $category ) {
        $edit_category = $category;
    }
}
?>

<div class="wrap">
    <h1 class="wp-heading-inline"><?php esc_html_e( 'Consultant Categories', 'subscription-consulting-im' ); ?></h1>
    <hr class="wp-header-end">
    
    <?php if ( ! empty( $message ) ) : ?>
        <div class="notice notice-success is-dismissible">
            <p><?php echo esc_html( $message ); ?></p>
        </div>
    <?php endif; ?>
    
    <div class="scim-admin-columns">
        <div class="scim-admin-column">
            <div class="postbox">
                <h2 class="hndle"><?php echo $edit_category['id'] > 0 ? esc_html__( 'Edit Category', 'subscription-consulting-im' ) : esc_html__( 'Add New Category', 'subscription-consulting-im' ); ?></h2>
                <div class="inside">
                    <form method="post" action="">
                        <?php wp_nonce_field( 'scim_save_category', 'scim_category_nonce' ); ?>
                        <input type="hidden" name="category_id" value="<?php echo esc_attr( $edit_category['id'] ); ?>">
                        
                        <table class="form-table">
                            <tr>
                                <th scope="row"><label for="category_name"><?php esc_html_e( 'Category Name', 'subscription-consulting-im' ); ?></label></th>
                                <td>
                                    <input type="text" name="category_name" id="category_name" class="regular-text" value="<?php echo esc_attr( $edit_category['name'] ); ?>" required>
                                </td>
                            </tr>
                        </table>
                        
                        <p class="submit">
                            <input type="submit" name="submit" id="submit" class="button button-primary" value="<?php echo $edit_category['id'] > 0 ? esc_attr__( 'Update Category', 'subscription-consulting-im' ) : esc_attr__( 'Add Category', 'subscription-consulting-im' ); ?>">
                            <?php if ( $edit_category['id'] > 0 ) : ?>
                                <a href="<?php echo esc_url( admin_url( 'admin.php?page=scim-consultant-categories' ) ); ?>" class="button"><?php esc_html_e( 'Cancel', 'subscription-consulting-im' ); ?></a>
                            <?php endif; ?>
                        </p>
                    </form>
                </div>
            </div>
        </div>
        
        <div class="scim-admin-column">
            <div class="postbox">
                <h2 class="hndle"><?php esc_html_e( 'Categories', 'subscription-consulting-im' ); ?></h2>
                <div class="inside">
                    <?php if ( ! empty( $categories ) ) : ?>
                        <table class="wp-list-table widefat fixed striped">
                            <thead>
                                <tr>
                                    <th scope="col"><?php esc_html_e( 'ID', 'subscription-consulting-im' ); ?></th>
                                    <th scope="col"><?php esc_html_e( 'Name', 'subscription-consulting-im' ); ?></th>
                                    <th scope="col"><?php esc_html_e( 'Consultants', 'subscription-consulting-im' ); ?></th>
                                    <th scope="col"><?php esc_html_e( 'Actions', 'subscription-consulting-im' ); ?></th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ( $categories as $category ) : ?>
                                    <tr>
                                        <td><?php echo esc_html( $category['id'] ); ?></td>
                                        <td><?php echo esc_html( $category['name'] ); ?></td>
                                        <td><?php echo esc_html( $category['count'] ); ?></td>
                                        <td>
                                            <a href="<?php echo esc_url( admin_url( 'admin.php?page=scim-consultant-categories&action=edit&id=' . $category['id'] ) ); ?>" class="button button-small"><?php esc_html_e( 'Edit', 'subscription-consulting-im' ); ?></a>
                                            <?php if ( $category['count'] == 0 ) : ?>
                                                <a href="<?php echo esc_url( wp_nonce_url( admin_url( 'admin.php?page=scim-consultant-categories&action=delete&id=' . $category['id'] ), 'delete_category_' . $category['id'] ) ); ?>" class="button button-small" onclick="return confirm('<?php esc_attr_e( 'Are you sure you want to delete this category?', 'subscription-consulting-im' ); ?>');"><?php esc_html_e( 'Delete', 'subscription-consulting-im' ); ?></a>
                                            <?php endif; ?>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    <?php else : ?>
                        <p><?php esc_html_e( 'No categories found.', 'subscription-consulting-im' ); ?></p>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>
</div>

<style>
    .scim-admin-columns {
        display: flex;
        flex-wrap: wrap;
        margin-left: -15px;
        margin-right: -15px;
    }
    
    .scim-admin-column {
        flex: 1;
        min-width: 300px;
        padding: 0 15px;
        box-sizing: border-box;
    }
</style> 