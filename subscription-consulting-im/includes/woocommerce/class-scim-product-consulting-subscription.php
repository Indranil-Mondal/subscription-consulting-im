<?php
/**
 * The WooCommerce product class for consulting subscription.
 *
 * @link       https://example.com
 * @since      1.0.0
 *
 * @package    Subscription_Consulting_IM
 * @subpackage Subscription_Consulting_IM/includes/woocommerce
 */

/**
 * The WooCommerce product class for consulting subscription.
 *
 * Defines the custom product type for consulting subscriptions.
 *
 * @package    Subscription_Consulting_IM
 * @subpackage Subscription_Consulting_IM/includes/woocommerce
 * @author     Your Name <email@example.com>
 */
class WC_Product_Consulting_Subscription extends WC_Product {

    /**
     * Initialize the product type.
     *
     * @since    1.0.0
     * @param    int|WC_Product    $product    Product ID or product object.
     */
    public function __construct( $product ) {
        parent::__construct( $product );
        // Set the product type
        $this->data['product_type'] = 'consulting_subscription';
    }

    /**
     * Get the product type.
     *
     * @since    1.0.0
     * @return   string    The product type.
     */
    public function get_type() {
        return 'consulting_subscription';
    }

    /**
     * Check if the product is virtual.
     *
     * @since    1.0.0
     * @return   bool    True if virtual, false otherwise.
     */
    public function is_virtual() {
        return true;
    }

    /**
     * Check if the product is downloadable.
     *
     * @since    1.0.0
     * @return   bool    True if downloadable, false otherwise.
     */
    public function is_downloadable() {
        return false;
    }

    /**
     * Check if the product needs shipping.
     *
     * @since    1.0.0
     * @return   bool    True if needs shipping, false otherwise.
     */
    public function needs_shipping() {
        return false;
    }

    /**
     * Check if the product is purchasable.
     *
     * @since    1.0.0
     * @return   bool    True if purchasable, false otherwise.
     */
    public function is_purchasable() {
        return true;
    }

    /**
     * Check if the product is sold individually.
     *
     * @since    1.0.0
     * @return   bool    True if sold individually, false otherwise.
     */
    public function is_sold_individually() {
        return true;
    }

    /**
     * Get the subscription plan ID.
     *
     * @since    1.0.0
     * @return   int    The subscription plan ID.
     */
    public function get_subscription_plan_id() {
        return $this->get_meta( '_subscription_plan_id', true );
    }

    /**
     * Set the subscription plan ID.
     *
     * @since    1.0.0
     * @param    int    $plan_id    The subscription plan ID.
     */
    public function set_subscription_plan_id( $plan_id ) {
        $this->update_meta_data( '_subscription_plan_id', $plan_id );
    }

    /**
     * Get the subscription period in months.
     *
     * @since    1.0.0
     * @return   int    The subscription period in months.
     */
    public function get_subscription_period_months() {
        return $this->get_meta( '_subscription_period_months', true );
    }

    /**
     * Set the subscription period in months.
     *
     * @since    1.0.0
     * @param    int    $months    The subscription period in months.
     */
    public function set_subscription_period_months( $months ) {
        $this->update_meta_data( '_subscription_period_months', $months );
    }
}

/**
 * Add product type class to WooCommerce.
 */
function scim_add_consulting_subscription_product_type() {
    // Register the product type
    class_exists( 'WC_Product_Consulting_Subscription' ) || include_once 'class-scim-product-consulting-subscription.php';
}
add_action( 'init', 'scim_add_consulting_subscription_product_type' );
// The following functions have been moved to the WooCommerce integration class
// to avoid duplication and ensure proper registration of the product type. 