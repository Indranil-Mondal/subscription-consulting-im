<?php
/**
 * Consulting Subscription Product Add to Cart
 *
 * @package    Subscription_Consulting_IM
 * @subpackage Subscription_Consulting_IM/templates/woocommerce
 */

defined( 'ABSPATH' ) || exit;

global $product;

// Ensure the product is a consulting subscription
if ( ! $product->is_type( 'consulting_subscription' ) ) {
    return;
}

// Get subscription plan details
$plan_id = $product->get_meta( '_subscription_plan_id', true );
$subscription_manager = new Subscription_Consulting_IM_Subscription_Manager();
$plan = $subscription_manager->get_subscription_plan( $plan_id );

// Check if user already has an active subscription
$user_id = get_current_user_id();
$has_active_subscription = false;

if ( $user_id ) {
    $active_subscription = $subscription_manager->get_user_active_subscription( $user_id );
    $has_active_subscription = ! empty( $active_subscription );
}

do_action( 'woocommerce_before_add_to_cart_form' );
?>

<form class="cart" action="<?php echo esc_url( apply_filters( 'woocommerce_add_to_cart_form_action', $product->get_permalink() ) ); ?>" method="post" enctype='multipart/form-data'>
    <?php do_action( 'woocommerce_before_add_to_cart_button' ); ?>

    <?php if ( $plan ) : ?>
        <div class="scim-subscription-details">
            <h3><?php esc_html_e( 'Subscription Details', 'subscription-consulting-im' ); ?></h3>
            <ul>
                <li><strong><?php esc_html_e( 'Plan:', 'subscription-consulting-im' ); ?></strong> <?php echo esc_html( $plan['name'] ); ?></li>
                <li><strong><?php esc_html_e( 'Duration:', 'subscription-consulting-im' ); ?></strong> <?php echo esc_html( $product->get_meta( '_subscription_period_months', true ) ); ?> <?php esc_html_e( 'months', 'subscription-consulting-im' ); ?></li>
                <li><strong><?php esc_html_e( 'Consulting Days:', 'subscription-consulting-im' ); ?></strong> <?php echo esc_html( $plan['days_per_month'] ); ?> <?php esc_html_e( 'days per month', 'subscription-consulting-im' ); ?></li>
            </ul>
        </div>
    <?php endif; ?>

    <?php if ( $has_active_subscription ) : ?>
        <div class="scim-active-subscription-notice">
            <p><?php esc_html_e( 'You already have an active subscription. Purchasing a new subscription will replace your current one.', 'subscription-consulting-im' ); ?></p>
        </div>
    <?php endif; ?>

    <button type="submit" name="add-to-cart" value="<?php echo esc_attr( $product->get_id() ); ?>" class="single_add_to_cart_button button alt"><?php echo esc_html( $product->single_add_to_cart_text() ); ?></button>

    <?php do_action( 'woocommerce_after_add_to_cart_button' ); ?>
</form>

<?php do_action( 'woocommerce_after_add_to_cart_form' ); ?>

<style>
    .scim-subscription-details {
        margin-bottom: 20px;
        padding: 15px;
        background-color: #f8f8f8;
        border-radius: 4px;
    }
    
    .scim-subscription-details h3 {
        margin-top: 0;
        margin-bottom: 10px;
    }
    
    .scim-subscription-details ul {
        margin: 0;
        padding: 0;
        list-style: none;
    }
    
    .scim-subscription-details li {
        margin-bottom: 5px;
    }
    
    .scim-active-subscription-notice {
        margin-bottom: 20px;
        padding: 10px 15px;
        background-color: #fff8e5;
        border-left: 4px solid #ffb900;
    }
</style> 