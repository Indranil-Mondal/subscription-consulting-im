<?php
/**
 * The WooCommerce integration functionality of the plugin.
 *
 * @link       https://example.com
 * @since      1.0.0
 *
 * @package    Subscription_Consulting_IM
 * @subpackage Subscription_Consulting_IM/includes/woocommerce
 */

/**
 * The WooCommerce integration functionality of the plugin.
 *
 * Handles all WooCommerce-related functionality, including product types,
 * checkout process, and account integration.
 *
 * @package    Subscription_Consulting_IM
 * @subpackage Subscription_Consulting_IM/includes/woocommerce
 * @author     Your Name <email@example.com>
 */
class Subscription_Consulting_IM_WooCommerce {

    /**
     * The ID of this plugin.
     *
     * @since    1.0.0
     * @access   private
     * @var      string    $plugin_name    The ID of this plugin.
     */
    private $plugin_name;

    /**
     * The version of this plugin.
     *
     * @since    1.0.0
     * @access   private
     * @var      string    $version    The current version of this plugin.
     */
    private $version;

    /**
     * Initialize the class and set its properties.
     *
     * @since    1.0.0
     * @param    string    $plugin_name       The name of this plugin.
     * @param    string    $version           The version of this plugin.
     */
    public function __construct( $plugin_name, $version ) {
        $this->plugin_name = $plugin_name;
        $this->version = $version;
        
        // Add AJAX handlers
        add_action( 'wp_ajax_get_subscription_plan_price', array( $this, 'ajax_get_subscription_plan_price' ) );
    }

    /**
     * Register the consulting subscription product type.
     *
     * @since    1.0.0
     */
    public function register_subscription_product_type() {
        // Include the product type class
        require_once plugin_dir_path( dirname( __FILE__ ) ) . 'woocommerce/class-scim-product-consulting-subscription.php';
        
        // Add product type to product type selector
        add_filter( 'product_type_selector', array( $this, 'add_subscription_product_type' ) );
        
        // Add product data tab
        add_filter( 'woocommerce_product_data_tabs', array( $this, 'add_subscription_product_data_tab' ) );
        
        // Add product data panel
        add_action( 'woocommerce_product_data_panels', array( $this, 'add_subscription_product_data_panel' ) );
        
        // Save product data
        add_action( 'woocommerce_process_product_meta_consulting_subscription', array( $this, 'save_subscription_product_data' ) );
        
        // Hide unnecessary product fields
        add_action( 'admin_footer', array( $this, 'hide_subscription_product_fields' ) );
    }

    /**
     * Register the consulting subscription product template.
     *
     * @since    1.0.0
     */
    public function register_subscription_product_template() {
        // Add template for the consulting subscription product type
        add_action( 'woocommerce_consulting_subscription_add_to_cart', array( $this, 'load_consulting_subscription_template' ) );
    }

    /**
     * Load the consulting subscription template.
     *
     * @since    1.0.0
     */
    public function load_consulting_subscription_template() {
        wc_get_template( 'single-product/add-to-cart/consulting-subscription.php', array(), '', SCIM_PLUGIN_DIR . 'templates/woocommerce/' );
    }

    /**
     * Add the consulting subscription product type to the product type dropdown.
     *
     * @since    1.0.0
     * @param    array    $product_types    The product types.
     * @return   array                     The modified product types.
     */
    public function add_subscription_product_type( $product_types ) {
        $product_types['consulting_subscription'] = __( 'Consulting Subscription', 'subscription-consulting-im' );
        return $product_types;
    }

    /**
     * Add product type to product data tabs.
     *
     * @param    array    $tabs    Product data tabs.
     * @return   array             Modified product data tabs.
     */
    public function add_subscription_product_data_tab( $tabs ) {
        $tabs['consulting_subscription'] = array(
            'label'    => __( 'Consulting Subscription', 'subscription-consulting-im' ),
            'target'   => 'consulting_subscription_product_data',
            'class'    => array( 'show_if_consulting_subscription' ),
            'priority' => 21,
        );
        
        return $tabs;
    }

    /**
     * Add product data panel.
     */
    public function add_subscription_product_data_panel() {
        global $post;
        
        // Get subscription plans
        $subscription_manager = new Subscription_Consulting_IM_Subscription_Manager();
        $plans = $subscription_manager->get_subscription_plans();
        
        // Get current values
        $plan_id = get_post_meta( $post->ID, '_subscription_plan_id', true );
        $period_months = get_post_meta( $post->ID, '_subscription_period_months', true );
        
        ?>
        <div id="consulting_subscription_product_data" class="panel woocommerce_options_panel">
            <div class="options_group">
                <p class="form-field">
                    <label for="_subscription_plan_id"><?php _e( 'Subscription Plan', 'subscription-consulting-im' ); ?></label>
                    <select id="_subscription_plan_id" name="_subscription_plan_id" class="select short">
                        <option value=""><?php _e( 'Select a plan', 'subscription-consulting-im' ); ?></option>
                        <?php foreach ( $plans as $plan ) : ?>
                            <option value="<?php echo esc_attr( $plan['id'] ); ?>" <?php selected( $plan_id, $plan['id'] ); ?>><?php echo esc_html( $plan['name'] ); ?> (<?php echo esc_html( $plan['days_per_month'] ); ?> <?php _e( 'days/month', 'subscription-consulting-im' ); ?>)</option>
                        <?php endforeach; ?>
                    </select>
                    <?php echo wc_help_tip( __( 'Select the subscription plan for this product.', 'subscription-consulting-im' ) ); ?>
                </p>
                
                <p class="form-field">
                    <label for="_subscription_period_months"><?php _e( 'Subscription Period (months)', 'subscription-consulting-im' ); ?></label>
                    <input type="number" id="_subscription_period_months" name="_subscription_period_months" value="<?php echo esc_attr( $period_months ); ?>" step="1" min="1" class="short">
                    <?php echo wc_help_tip( __( 'Enter the subscription period in months.', 'subscription-consulting-im' ) ); ?>
                </p>
            </div>
        </div>
        <?php
    }

    /**
     * Save product data.
     *
     * @param    int    $post_id    Post ID.
     */
    public function save_subscription_product_data( $post_id ) {
        // Save subscription plan ID
        if ( isset( $_POST['_subscription_plan_id'] ) ) {
            $plan_id = sanitize_text_field( $_POST['_subscription_plan_id'] );
            update_post_meta( $post_id, '_subscription_plan_id', $plan_id );
            
            // Get subscription plan price
            $subscription_manager = new Subscription_Consulting_IM_Subscription_Manager();
            $plan = $subscription_manager->get_subscription_plan( $plan_id );
            
            if ( $plan ) {
                // Get period months
                $period_months = isset( $_POST['_subscription_period_months'] ) ? absint( $_POST['_subscription_period_months'] ) : 1;
                
                // Calculate price based on period
                $price = $plan['price'];
                if ( $period_months >= 24 ) {
                    $price = $price * 0.8 * 24; // 20% discount for 24 months
                } elseif ( $period_months >= 12 ) {
                    $price = $price * 0.85 * 12; // 15% discount for 12 months
                } elseif ( $period_months >= 6 ) {
                    $price = $price * 0.9 * 6; // 10% discount for 6 months
                } else {
                    $price = $price * $period_months;
                }
                
                // Update product price
                update_post_meta( $post_id, '_regular_price', $price );
                update_post_meta( $post_id, '_price', $price );
            }
        }
        
        // Save subscription period
        if ( isset( $_POST['_subscription_period_months'] ) ) {
            update_post_meta( $post_id, '_subscription_period_months', absint( $_POST['_subscription_period_months'] ) );
        }
    }

    /**
     * Hide unnecessary product fields.
     */
    public function hide_subscription_product_fields() {
        ?>
        <style type="text/css">
            .show_if_consulting_subscription {
                display: none;
            }
            .product-type-consulting_subscription .show_if_consulting_subscription {
                display: block !important;
            }
            .product-type-consulting_subscription .general_options_panel,
            .product-type-consulting_subscription .pricing {
                display: block !important;
            }
            .product-type-consulting_subscription .show_if_simple,
            .product-type-consulting_subscription .show_if_variable,
            .product-type-consulting_subscription .show_if_grouped,
            .product-type-consulting_subscription .show_if_external {
                display: none !important;
            }
            .product-type-consulting_subscription #general_product_data .pricing {
                display: block !important;
            }
            .product-type-consulting_subscription .options_group.pricing {
                display: block !important;
            }
        </style>
        <script type="text/javascript">
            jQuery(document).ready(function($) {
                // Show/hide fields based on product type
                $('select#product-type').change(function() {
                    if ($(this).val() === 'consulting_subscription') {
                        $('.show_if_consulting_subscription').show();
                        $('#consulting_subscription_product_data').show();
                        $('.general_tab').addClass('active').show();
                        $('#general_product_data').show();
                        $('.pricing').show();
                        $('._regular_price_field').show();
                        
                        // Update subscription price based on plan selection
                        $('#_subscription_plan_id').change(function() {
                            var planId = $(this).val();
                            if (planId) {
                                // Make AJAX call to get plan price
                                $.post(ajaxurl, {
                                    action: 'get_subscription_plan_price',
                                    plan_id: planId,
                                    period: $('#_subscription_period_months').val(),
                                    security: '<?php echo wp_create_nonce("get_subscription_plan_price"); ?>'
                                }, function(response) {
                                    if (response.success) {
                                        $('#_regular_price').val(response.data.price);
                                    }
                                });
                            }
                        });
                    } else {
                        $('.show_if_consulting_subscription').hide();
                        $('#consulting_subscription_product_data').hide();
                    }
                }).change();
            });
        </script>
        <?php
    }

    /**
     * Process subscription orders.
     *
     * @since    1.0.0
     * @param    int       $order_id       The order ID.
     * @param    array     $posted_data    The posted data.
     * @param    WC_Order  $order          The order object.
     */
    public function process_subscription_order( $order_id, $posted_data, $order ) {
        // Check if order contains subscription products
        $has_subscription = false;
        
        foreach ( $order->get_items() as $item ) {
            // Get product ID safely
            $product_id = 0;
            // @phpcs:ignore WordPress.NamingConventions.ValidVariableName.UsedPropertyNotSnakeCase
            if ( isset( $item['product_id'] ) ) {
                $product_id = $item['product_id'];
            }
            
            $product = wc_get_product( $product_id );
            
            if ( $product && $product->get_type() === 'consulting_subscription' ) {
                $has_subscription = true;
                break;
            }
        }
        
        if ( ! $has_subscription ) {
            return;
        }
        
        // Store subscription information in order meta
        update_post_meta( $order_id, '_scim_has_subscription', 'yes' );
    }

    /**
     * Add subscription menu item to My Account.
     *
     * @since    1.0.0
     * @param    array    $items    The menu items.
     * @return   array             The modified menu items.
     */
    public function add_subscription_account_menu_item( $items ) {
        // error_log('[SCIM Debug] add_subscription_account_menu_item filter CALLED.'); // Removed debug log

        // Add the subscriptions item after the orders item
        $new_items = array();
        
        foreach ( $items as $key => $value ) {
            $new_items[ $key ] = $value;
            
            if ( $key === 'orders' ) {
                // Use a unique key and label to avoid conflict with WC Subscriptions
                $new_items['consulting-details'] = __( 'Consulting Details', 'subscription-consulting-im' ); 
            }
        }
        
        // Remove the default WC Subscriptions item if it exists and we have our own
        // Note: This might remove WC Subscriptions features if the user *only* has a WC Sub. 
        // Consider leaving both if necessary, or conditionally removing. For now, remove if ours exists.
        // if (isset($new_items['consulting-details']) && isset($new_items['subscriptions'])) {
        //     unset($new_items['subscriptions']);
        // }

        return $new_items;
    }

    /**
     * Add subscription endpoint for My Account.
     *
     * @since    1.0.0
     */
    public function add_subscription_endpoint() {
        // Use a unique endpoint name
        add_rewrite_endpoint( 'consulting-details', EP_ROOT | EP_PAGES ); 
        
        // Flush rewrite rules if needed - manage this carefully
        // We might need to re-trigger this after the change.
        // update_option( 'scim_flush_rewrite_rules_needed', 'yes' ); 
    }

    /**
     * Display subscription content in My Account.
     *
     * @since    1.0.0
     */
    public function subscription_account_content() {
        // Get current user
        $user_id = get_current_user_id();
        
        // Get subscription manager
        $subscription_manager = new Subscription_Consulting_IM_Subscription_Manager();
        
        // Get user's active subscription
        $subscription = $subscription_manager->get_user_active_subscription( $user_id );
        
        // Get consulting days manager
        $consulting_days_manager = new Subscription_Consulting_IM_Consulting_Days_Manager();
        
        // Get public class to access booking data
        $scim_public = new Subscription_Consulting_IM_Public('subscription-consulting-im', '1.0.0');
        
        // Get user's consulting days
        $consulting_days = array();
        
        if ( $subscription ) {
            $consulting_days = $consulting_days_manager->get_user_consulting_days( $user_id );
            $remaining_days = $scim_public->get_user_consultation_days_left( $user_id );
            
            // Get user's bookings
            $bookings = $scim_public->get_user_bookings($user_id);
        }
        
        // Load template
        wc_get_template(
            'myaccount/subscriptions.php',
            array(
                'subscription' => $subscription,
                'consulting_days' => $consulting_days,
                'remaining_days' => isset( $remaining_days ) ? $remaining_days : 0,
                'bookings' => isset( $bookings ) ? $bookings : array(),
            ),
            '',
            SCIM_PLUGIN_DIR . 'templates/'
        );
    }

    /**
     * Activate subscription when order is completed.
     *
     * @param int $order_id Order ID.
     */
    public function activate_subscription_on_order_complete( $order_id ) {
        $order = wc_get_order( $order_id );
        
        // Check if order contains subscription products
        $has_subscription = false;
        $subscription_product = null;
        $plan_id = null;
        
        foreach ( $order->get_items() as $item ) {
            $product = wc_get_product( $item['product_id'] );
            if ( $product && $product->get_type() === 'consulting_subscription' ) {
                $has_subscription = true;
                $subscription_product = $product;
                $plan_id = $product->get_meta( '_subscription_plan_id', true );
                break;
            }
        }
        
        if ( ! $has_subscription || ! $plan_id ) {
            return;
        }
        
        // Get subscription manager
        $subscription_manager = new Subscription_Consulting_IM_Subscription_Manager();
        
        // Get user ID
        $user_id = $order->get_user_id();
        
        // Get subscription period
        $period_months = $subscription_product->get_meta( '_subscription_period_months', true );
        if ( ! $period_months ) {
            $period_months = 1; // Default to 1 month
        }
        
        // Calculate dates
        $start_date = date( 'Y-m-d' );
        $end_date = date( 'Y-m-d', strtotime( "+{$period_months} months" ) );
        
        // Insert subscription
        global $wpdb;
        $table_name = $wpdb->prefix . 'scim_subscriptions';
        
        $wpdb->insert(
            $table_name,
            array(
                'user_id' => $user_id,
                'plan_id' => $plan_id,
                'start_date' => $start_date,
                'end_date' => $end_date,
                'status' => 'active',
                'payment_id' => $order_id,
            ),
            array( '%d', '%d', '%s', '%s', '%s', '%d' )
        );
        
        // Add order note
        $order->add_order_note( __( 'Consulting subscription activated.', 'subscription-consulting-im' ) );
    }

    /**
     * Cancel subscription when order is cancelled.
     *
     * @since    1.0.0
     * @param    int    $order_id    The order ID.
     */
    public function cancel_subscription_on_order_cancel( $order_id ) {
        $this->cancel_subscription( $order_id );
    }

    /**
     * Cancel subscription when order is refunded.
     *
     * @since    1.0.0
     * @param    int    $order_id    The order ID.
     */
    public function cancel_subscription_on_order_refund( $order_id ) {
        $this->cancel_subscription( $order_id );
    }

    /**
     * Cancel subscription.
     *
     * @since    1.0.0
     * @param    int    $order_id    The order ID.
     */
    private function cancel_subscription( $order_id ) {
        // Check if order has subscription
        $has_subscription = get_post_meta( $order_id, '_scim_has_subscription', true );
        
        if ( $has_subscription !== 'yes' ) {
            return;
        }
        
        // Get subscription by payment ID
        global $wpdb;
        
        $table_name = $wpdb->prefix . 'scim_subscriptions';
        
        $subscription = $wpdb->get_row( $wpdb->prepare( "SELECT * FROM $table_name WHERE payment_id = %d AND status = 'active'", $order_id ), ARRAY_A );
        
        if ( ! $subscription ) {
            return;
        }
        
        // Update subscription status to cancelled
        $wpdb->update(
            $table_name,
            array( 'status' => 'cancelled' ),
            array( 'id' => $subscription['id'] ),
            array( '%s' ),
            array( '%d' )
        );
    }

    /**
     * AJAX handler for getting subscription plan price
     */
    public function ajax_get_subscription_plan_price() {
        check_ajax_referer( 'get_subscription_plan_price', 'security' );
        
        $plan_id = isset( $_POST['plan_id'] ) ? absint( $_POST['plan_id'] ) : 0;
        $period = isset( $_POST['period'] ) ? absint( $_POST['period'] ) : 1;
        
        if ( ! $plan_id ) {
            wp_send_json_error();
        }
        
        $subscription_manager = new Subscription_Consulting_IM_Subscription_Manager();
        $plan = $subscription_manager->get_subscription_plan( $plan_id );
        
        if ( ! $plan ) {
            wp_send_json_error();
        }
        
        // Calculate price based on period
        $price = $plan['price'];
        if ( $period >= 24 ) {
            $price = $price * 0.8 * 24; // 20% discount for 24 months
        } elseif ( $period >= 12 ) {
            $price = $price * 0.85 * 12; // 15% discount for 12 months
        } elseif ( $period >= 6 ) {
            $price = $price * 0.9 * 6; // 10% discount for 6 months
        } else {
            $price = $price * $period;
        }
        
        wp_send_json_success( array( 'price' => $price ) );
    }

    // ---- Custom Field for Linking SCIM Plan ID to WC Product ----

    /**
     * Add custom field to product data general settings.
     *
     * @since 1.0.1
     */
    public function add_scim_plan_id_product_field() {
        global $post, $thepostid, $product_object;
        
        $post_id = $thepostid ?? $post->ID;
        if (!$post_id) return;
        
        // Get product type
        $_product = wc_get_product($post_id);
        $product_type = $_product ? $_product->get_type() : null;

        // Only show for subscription product types
        if ($product_type !== 'subscription' && $product_type !== 'variable-subscription') {
            // return; // Temporarily allow on simple for testing, restrict later
        }
        
        echo '<div class="options_group scim_plan_id_field show_if_simple show_if_subscription show_if_variable-subscription">'; // Adjust classes as needed

        $subscription_manager = new Subscription_Consulting_IM_Subscription_Manager();
        $plans = $subscription_manager->get_subscription_plans();
        $options = ['' => __('-- Select SCIM Plan --', 'subscription-consulting-im')];
        if ($plans) {
            foreach ($plans as $plan) {
                $options[esc_attr($plan['id'])] = esc_html($plan['name']);
            }
        }

        woocommerce_wp_select(
            array(
                'id'          => '_scim_plan_id',
                'label'       => __( 'Consulting Plan (SCIM)', 'subscription-consulting-im' ),
                'description' => __( 'Link this product to a Subscription Consulting plan to grant consultation days.', 'subscription-consulting-im' ),
                'desc_tip'    => true,
                'options'     => $options,
            )
        );

        echo '</div>';
    }

    /**
     * Save custom field data.
     *
     * @since 1.0.1
     * @param int $post_id Product ID.
     */
    public function save_scim_plan_id_product_field( $post_id ) {
        $scim_plan_id = isset( $_POST['_scim_plan_id'] ) ? sanitize_text_field( $_POST['_scim_plan_id'] ) : '';
        $product = wc_get_product( $post_id );
        $product->update_meta_data( '_scim_plan_id', $scim_plan_id );
        $product->save();
    }
    
     /**
     * Save custom field data for variations.
     *
     * @since 1.0.1
     * @param int $variation_id Variation ID.
     * @param int $i Loop index.
     */
     public function save_scim_plan_id_variation_field( $variation_id, $i ) {
         $scim_plan_id = isset( $_POST['_scim_plan_id_variation'][$i] ) ? sanitize_text_field( $_POST['_scim_plan_id_variation'][$i] ) : '';
         update_post_meta( $variation_id, '_scim_plan_id', $scim_plan_id );
     }

     /**
     * Add custom field to variation data.
     *
     * @since 1.0.1
     * @param array $loop
     * @param array $variation_data
     * @param WP_Post $variation
     */
    public function add_scim_plan_id_variation_field( $loop, $variation_data, $variation ) {
        $subscription_manager = new Subscription_Consulting_IM_Subscription_Manager();
        $plans = $subscription_manager->get_subscription_plans();
        $options = ['' => __('-- Select SCIM Plan --', 'subscription-consulting-im')];
        if ($plans) {
            foreach ($plans as $plan) {
                $options[esc_attr($plan['id'])] = esc_html($plan['name']);
            }
        }

        woocommerce_wp_select(
            array(
                'id'            => '_scim_plan_id_variation[' . $loop . ']',
                'label'         => __( 'Consulting Plan (SCIM)', 'subscription-consulting-im' ),
                'description'   => __( 'Link this variation to a SCIM plan.', 'subscription-consulting-im' ),
                'desc_tip'      => true,
                'wrapper_class' => 'form-row form-row-full',
                'value'         => get_post_meta( $variation->ID, '_scim_plan_id', true ),
                'options'       => $options
            )
        );
    }

    /**
     * Synchronize data between a WC_Subscription object and the scim_subscriptions table.
     * Creates or updates the corresponding entry in scim_subscriptions.
     *
     * @since 1.0.1
     * @param WC_Subscription|int $subscription A WC_Subscription object or Subscription ID.
     */
    public function sync_scim_subscription_with_wc( $subscription ) {
        // Ensure we have a WC_Subscription object
        if ( is_numeric( $subscription ) ) {
            $subscription = wcs_get_subscription( $subscription );
        }

        // Check if WC Subscriptions is active and we have a valid object
        if ( ! function_exists('wcs_get_subscription') || ! $subscription instanceof WC_Subscription ) {
            error_log('SCIM Error: sync_scim_subscription_with_wc called with invalid $subscription argument or WC Subscriptions inactive.');
            return;
        }

        global $wpdb;
        $scim_table = $wpdb->prefix . 'scim_subscriptions';
        $wc_subscription_id = $subscription->get_id();
        $user_id = $subscription->get_user_id();
        $wc_status = $subscription->get_status();

        // error_log("SCIM Sync: Starting sync for WC Subscription ID: {$wc_subscription_id}, Status: {$wc_status}, User ID: {$user_id}"); // Removed debug log

        // --- Map WC Subscription status to SCIM status ---
        $scim_status = 'pending'; // Default
        switch ( $wc_status ) {
            case 'active':
                $scim_status = 'active';
                break;
            case 'on-hold':
                $scim_status = 'on-hold'; // Consider adding 'on-hold' handling if needed
                break;
            case 'pending-cancel':
                $scim_status = 'active'; // Still active until end of period
                break;
            case 'cancelled':
                $scim_status = 'cancelled';
                break;
            case 'expired':
                $scim_status = 'expired'; // Consider adding 'expired' handling
                break;
            case 'pending':
            default:
                $scim_status = 'pending'; // Keep as pending until active
                break;
        }
        // error_log("SCIM Sync: Mapped WC Status '{$wc_status}' to SCIM Status '{$scim_status}'"); // Removed debug log

        // --- Get Linked SCIM Plan ID ---
        $scim_plan_id = null;
        $items = $subscription->get_items();
        if (!empty($items)) {
            // Typically, a subscription has only one main item
            $item = reset($items); // Get the first item (which should be a WC_Order_Item_Product)
            
            // Ensure $item is the correct type before calling methods
            if ($item instanceof WC_Order_Item_Product) { 
                $product_id = $item->get_product_id();
                $variation_id = $item->get_variation_id();
                $linked_id = $variation_id ?: $product_id; // Use variation ID if available

                if ($linked_id) {
                    $scim_plan_id = get_post_meta($linked_id, '_scim_plan_id', true);
                    // error_log("SCIM Sync: Found linked Product/Variation ID: {$linked_id}. Retrieved SCIM Plan ID: {$scim_plan_id}"); // Removed debug log
                } else {
                    error_log("SCIM Sync Error: Could not find product/variation ID in subscription item for WC Subscription ID: {$wc_subscription_id}"); // Keep error log
                }
            } else {
                 error_log("SCIM Sync Error: Subscription item is not a WC_Order_Item_Product for WC Subscription ID: {$wc_subscription_id}"); // Keep error log
            }
        } else {
             error_log("SCIM Sync Error: No items found in WC Subscription ID: {$wc_subscription_id}"); // Keep error log
        }
        
        if (empty($scim_plan_id)) {
             error_log("SCIM Sync Error: No SCIM Plan ID linked to the product/variation for WC Subscription ID: {$wc_subscription_id}. Aborting sync."); // Keep error log
             // Optionally, you might want to set the scim_subscription to cancelled or pending here
             // depending on desired behaviour if the link is missing.
             return; // Cannot proceed without a plan ID
        }
        $scim_plan_id = intval($scim_plan_id);

        // --- Get Dates ---
        // Use WC Subscription dates directly
        $start_date_raw = $subscription->get_date('start_date');
        $end_date_raw = $subscription->get_date('end_date'); 

        $start_date_obj = null;
        if ($start_date_raw && function_exists('wc_string_to_datetime')) {
             $start_date_obj = wc_string_to_datetime($start_date_raw);
        } elseif ($start_date_raw && class_exists('WC_DateTime')) { // Fallback if wc_string_to_datetime missing
             try { $start_date_obj = new WC_DateTime($start_date_raw); } catch (Exception $e) { error_log('SCIM Date Error: ' . $e->getMessage()); } // Keep error log
        }
       
        $end_date_obj = null;
        if ($end_date_raw && function_exists('wc_string_to_datetime')) {
             $end_date_obj = wc_string_to_datetime($end_date_raw);
        } elseif ($end_date_raw && class_exists('WC_DateTime')) { // Fallback
             try { $end_date_obj = new WC_DateTime($end_date_raw); } catch (Exception $e) { error_log('SCIM Date Error: ' . $e->getMessage()); } // Keep error log
        }

        // Format if we have a valid WC_DateTime object
        $start_date_str = ($start_date_obj instanceof WC_DateTime) ? $start_date_obj->format('Y-m-d H:i:s') : null;
        $end_date_str = ($end_date_obj instanceof WC_DateTime) ? $end_date_obj->format('Y-m-d H:i:s') : null; 

        // Ensure start_date is not null - use current time as fallback if missing after formatting
        if (is_null($start_date_str)) {
             $start_date_str = current_time('mysql', 1); // GMT
             error_log("SCIM Sync Warning: Start date was null after formatting, using current time."); // Keep warning
        }
        
        // Ensure end_date is not null for DB - use far-future date if missing/perpetual
        if (is_null($end_date_str)) {
             $end_date_str = '9999-12-31 23:59:59';
             // error_log("SCIM Sync Info: End date was null (perpetual subscription?), using far-future date for DB."); // Removed info log
        }

        // error_log("SCIM Sync: Using Dates - Start: {$start_date_str}, End: {$end_date_str}"); // Removed debug log

        // --- Prepare Data for DB ---
        $data = array(
            'user_id' => $user_id,
            'plan_id' => $scim_plan_id,
            'wc_subscription_id' => $wc_subscription_id,
            'start_date' => $start_date_str,
            'end_date' => $end_date_str,
            'status' => $scim_status,
            // 'payment_id' could be $subscription->get_parent_id() (original order) if needed
        );
        $formats = array(
            '%d', // user_id
            '%d', // plan_id
            '%d', // wc_subscription_id
            '%s', // start_date
            '%s', // end_date
            '%s', // status
        );

        // --- Check if SCIM entry exists ---
        $existing_scim_sub = $wpdb->get_row($wpdb->prepare(
            "SELECT * FROM {$scim_table} WHERE wc_subscription_id = %d",
            $wc_subscription_id
        ), ARRAY_A);

        if ($existing_scim_sub) {
            // --- Update Existing SCIM Subscription ---
            // error_log("SCIM Sync: Found existing SCIM subscription ID: {$existing_scim_sub['id']}. Updating..."); // Removed debug log
            $where = array('id' => $existing_scim_sub['id']);
            $where_formats = array('%d');
            
            // Prepare formats for update - exclude created_at
            $update_formats = $formats;
            // Ensure created_at is not in the data for update
            // Add updated_at
            $data['updated_at'] = current_time('mysql', 1); // GMT
            $update_formats[] = '%s'; // updated_at format

            $result = $wpdb->update($scim_table, $data, $where, $update_formats, $where_formats);

            if ($result === false) {
                error_log("SCIM Sync Error: Failed to update SCIM subscription ID {$existing_scim_sub['id']}. DB Error: " . $wpdb->last_error); // Keep error log
            } else {
                // error_log("SCIM Sync: Successfully updated SCIM subscription ID {$existing_scim_sub['id']}. Rows affected: {$result}"); // Removed info log
            }

        } else {
            // --- Create New SCIM Subscription ---
             // error_log("SCIM Sync: No existing SCIM subscription found for WC Subscription ID {$wc_subscription_id}. Creating new entry..."); // Removed debug log
             
             // Add created_at and updated_at for new entries
             $data['created_at'] = current_time('mysql', 1); // GMT
             $data['updated_at'] = current_time('mysql', 1); // GMT
             $formats[] = '%s'; // created_at format
             $formats[] = '%s'; // updated_at format

             $result = $wpdb->insert($scim_table, $data, $formats);

             if ($result === false) {
                 error_log("SCIM Sync Error: Failed to insert new SCIM subscription for WC Subscription ID {$wc_subscription_id}. DB Error: " . $wpdb->last_error); // Keep error log
             } else {
                 // error_log("SCIM Sync: Successfully created new SCIM subscription ID {$wpdb->insert_id} for WC Subscription ID {$wc_subscription_id}."); // Removed info log
             }
        }
    }

    // ---- WC Subscription Hooks Handlers ----

    /**
     * Handles the creation of a WC Subscription during checkout.
     * Calls the sync function to update/create the SCIM subscription.
     *
     * @since NEXT_VERSION
     * @param WC_Subscription $subscription The WC_Subscription object.
     * @param WC_Order $order The related order object.
     * @param WC_Cart $cart The cart object used to create the subscription.
     */
    public function handle_wc_subscription_created( $subscription, $order, $cart ) {
        // error_log("[SCIM Debug] handle_wc_subscription_created hook CALLED for WC Sub ID: " . $subscription->get_id()); // Removed debug log
        $this->sync_scim_subscription_with_wc( $subscription );
    }

    /**
     * Handles WC Subscription status changes.
     * Calls the sync function to update the SCIM subscription status.
     *
     * @since NEXT_VERSION
     * @param WC_Subscription $subscription The WC_Subscription object.
     * @param string $new_status The new status.
     * @param string $old_status The old status.
     */
    public function handle_woocommerce_subscription_status_change( $subscription, $new_status, $old_status ) {
         // error_log("[SCIM Debug] handle_woocommerce_subscription_status_change hook CALLED for WC Sub ID: " . $subscription->get_id() . " | New Status: {$new_status} | Old Status: {$old_status}"); // Removed debug log
         $this->sync_scim_subscription_with_wc( $subscription );
    }

} 