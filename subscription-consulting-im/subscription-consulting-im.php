<?php
/**
 * Plugin Name:       Subscription Consulting IM
 * Plugin URI:        https://wa.me/+917003812278
 * Description:       Manage consulting services based on user subscriptions.
 * Version:           1.0.2
 * Author:            Indranil Mondal
 * Author URI:        https://github.com/Indranil-Mondal
 * License:           GPL-2.0+
 * License URI:       http://www.gnu.org/licenses/gpl-2.0.txt
 * Text Domain:       subscription-consulting-im
 * Domain Path:       /languages
 * Donate link:       https://buymeacoffee.com/indranil_devstudio
 * WC requires at least: 3.0.0
 * WC tested up to: 8.0.0
 * Requires at least: 5.0
 * Requires PHP: 7.4
 *
 * @package Subscription_Consulting_IM
 */

// If this file is called directly, abort.
if ( ! defined( 'WPINC' ) ) {
    die;
}

// Define plugin constants
define( 'SCIM_VERSION', '1.0.0' );
define( 'SCIM_PLUGIN_DIR', plugin_dir_path( __FILE__ ) );
define( 'SCIM_PLUGIN_URL', plugin_dir_url( __FILE__ ) );
define( 'SCIM_PLUGIN_BASENAME', plugin_basename( __FILE__ ) );
define( 'SCIM_DB_VERSION', '1.0.0' );

/**
 * The code that runs during plugin activation.
 */
function activate_subscription_consulting_im() {
    require_once SCIM_PLUGIN_DIR . 'includes/class-scim-activator.php';
    Subscription_Consulting_IM_Activator::activate();
}

/**
 * The code that runs during plugin deactivation.
 */
function deactivate_subscription_consulting_im() {
    require_once SCIM_PLUGIN_DIR . 'includes/class-scim-deactivator.php';
    Subscription_Consulting_IM_Deactivator::deactivate();
}

register_activation_hook( __FILE__, 'activate_subscription_consulting_im' );
register_deactivation_hook( __FILE__, 'deactivate_subscription_consulting_im' );

/**
 * Update database schema if needed.
 */
function scim_update_db_check() {
    // Check plugin version for general updates
    if ( get_option( 'scim_plugin_version' ) !== SCIM_VERSION ) {
         // Potentially run general update routines here
         update_option( 'scim_plugin_version', SCIM_VERSION );
    }
    
    // Check database version for schema updates
    if ( get_option( 'scim_db_version' ) !== SCIM_DB_VERSION ) {
        error_log('SCIM: Updating database schema...');
        require_once SCIM_PLUGIN_DIR . 'includes/class-scim-activator.php';
        Subscription_Consulting_IM_Activator::activate(); // Re-run activator to apply dbDelta changes
        update_option( 'scim_db_version', SCIM_DB_VERSION );
        error_log('SCIM: Database schema update attempted.');
    }
    
    // === Add wc_subscription_id column check ===
    global $wpdb;
    $table_name = $wpdb->prefix . 'scim_subscriptions';
    $column_name = 'wc_subscription_id';

    // Check if table exists first (it should, but good practice)
    if($wpdb->get_var("SHOW TABLES LIKE '$table_name'") == $table_name) {
        // Check if column exists
        $column_exists = $wpdb->get_results($wpdb->prepare(
            "SELECT COLUMN_NAME FROM INFORMATION_SCHEMA.COLUMNS WHERE TABLE_SCHEMA = %s AND TABLE_NAME = %s AND COLUMN_NAME = %s",
            DB_NAME, $table_name, $column_name
        ));

        if(empty($column_exists)){
            error_log("SCIM: Adding column '$column_name' to table '$table_name'.");
            $wpdb->query("ALTER TABLE {$table_name} ADD COLUMN {$column_name} BIGINT(20) UNSIGNED NULL DEFAULT NULL AFTER plan_id");
            // Optionally add an index
            $wpdb->query("ALTER TABLE {$table_name} ADD INDEX {$column_name} ({$column_name})");
             error_log("SCIM: Column '$column_name' added.");
        }
    }
    // === End column check ===
}
add_action( 'plugins_loaded', 'scim_update_db_check' );

/**
 * The core plugin class that is used to define internationalization,
 * admin-specific hooks, and public-facing site hooks.
 */
require_once SCIM_PLUGIN_DIR . 'includes/class-subscription-consulting-im.php';

/**
 * Begins execution of the plugin.
 *
 * @since 1.0.0
 */
function run_subscription_consulting_im() {
    $plugin = new Subscription_Consulting_IM();
    $plugin->run();
}

// Check if WooCommerce is active
if ( in_array( 'woocommerce/woocommerce.php', apply_filters( 'active_plugins', get_option( 'active_plugins' ) ) ) ) {
    // WooCommerce is active, so we can run our plugin
    run_subscription_consulting_im();
} else {
    // WooCommerce is not active, so we need to display an admin notice
    function scim_woocommerce_notice() {
        ?>
        <div class="error">
            <p><?php _e( 'Subscription Consulting IM requires WooCommerce to be installed and active.', 'subscription-consulting-im' ); ?></p>
        </div>
        <?php
    }
    add_action( 'admin_notices', 'scim_woocommerce_notice' );
} 