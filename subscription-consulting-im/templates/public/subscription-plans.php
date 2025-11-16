<?php
/**
 * Public Subscription Plans template.
 *
 * @package    Subscription_Consulting_IM
 * @subpackage Subscription_Consulting_IM/templates/public
 */

// Exit if accessed directly.
if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

// Get subscription manager
$subscription_manager = new Subscription_Consulting_IM_Subscription_Manager();
$plans = $subscription_manager->get_subscription_plans();

// Get settings
$settings = Subscription_Consulting_IM_Settings::get_settings();
?>

<div class="scim-subscription-plans <?php echo esc_attr( $atts['layout'] ); ?>">
    <?php if ( ! empty( $plans ) ) : ?>
        <div class="scim-plans-grid">
            <?php foreach ( $plans as $plan ) : 
                if ( $plan['status'] !== 'active' ) {
                    continue;
                }
                
                // Get or create WooCommerce product for this plan
                $products = get_posts( array(
                    'post_type' => 'product',
                    'meta_key' => '_subscription_plan_id',
                    'meta_value' => $plan['id'],
                    'posts_per_page' => 1
                ) );
                
                $product = ! empty( $products ) ? $products[0] : null;
            ?>
                <div class="scim-plan-card">
                    <div class="scim-plan-header">
                        <h3><?php echo esc_html( $plan['name'] ); ?></h3>
                        <?php if ( $atts['show_prices'] === 'true' ) : ?>
                            <div class="scim-plan-price">
                                <span class="amount"><?php echo esc_html( number_format( $plan['price'], 2 ) ); ?></span>
                                <span class="currency"><?php echo esc_html( get_woocommerce_currency_symbol() ); ?></span>
                            </div>
                        <?php endif; ?>
                    </div>
                    
                    <?php if ( $atts['show_features'] === 'true' && ! empty( $plan['description'] ) ) : ?>
                        <div class="scim-plan-features">
                            <?php echo wp_kses_post( wpautop( $plan['description'] ) ); ?>
                            <ul>
                                <li>
                                    <strong><?php echo esc_html( $plan['days_per_month'] ); ?></strong>
                                    <?php esc_html_e( 'consulting days per month', 'subscription-consulting-im' ); ?>
                                </li>
                                <li>
                                    <strong><?php echo esc_html( $plan['period_months'] ); ?></strong>
                                    <?php esc_html_e( 'month subscription', 'subscription-consulting-im' ); ?>
                                </li>
                            </ul>
                        </div>
                    <?php endif; ?>
                    
                    <div class="scim-plan-footer">
                        <?php if ( $product ) : ?>
                            <a href="<?php echo esc_url( get_permalink( $product->ID ) ); ?>" class="scim-button">
                                <?php echo esc_html( $atts['button_text'] ); ?>
                            </a>
                        <?php endif; ?>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>
    <?php else : ?>
        <p><?php esc_html_e( 'No subscription plans available.', 'subscription-consulting-im' ); ?></p>
    <?php endif; ?>
</div>

<style>
.scim-subscription-plans {
    margin: 2em 0;
}

.scim-plans-grid {
    display: grid;
    grid-template-columns: repeat(auto-fit, minmax(300px, 1fr));
    gap: 2em;
}

.scim-plan-card {
    background: #fff;
    border-radius: 8px;
    box-shadow: 0 2px 4px rgba(0,0,0,0.1);
    padding: 2em;
    text-align: center;
    transition: transform 0.3s ease;
}

.scim-plan-card:hover {
    transform: translateY(-5px);
}

.scim-plan-header {
    margin-bottom: 1.5em;
}

.scim-plan-header h3 {
    margin: 0 0 0.5em;
    color: var(--scim-primary-color, #333);
}

.scim-plan-price {
    font-size: 2em;
    color: var(--scim-secondary-color, #666);
}

.scim-plan-price .currency {
    font-size: 0.5em;
    vertical-align: super;
}

.scim-plan-features {
    margin: 1.5em 0;
}

.scim-plan-features ul {
    list-style: none;
    padding: 0;
    margin: 1em 0;
}

.scim-plan-features li {
    margin: 0.5em 0;
}

.scim-plan-features strong {
    color: var(--scim-accent-color, #000);
    font-size: 1.2em;
}

.scim-plan-footer {
    margin-top: 2em;
}

.scim-button {
    display: inline-block;
    padding: 1em 2em;
    background: var(--scim-primary-color, #333);
    color: #fff;
    text-decoration: none;
    border-radius: 4px;
    transition: background-color 0.3s ease;
}

.scim-button:hover {
    background: var(--scim-secondary-color, #666);
    color: #fff;
}

@media (max-width: 768px) {
    .scim-plans-grid {
        grid-template-columns: 1fr;
    }
}
</style> 