# Subscription Consulting IM

**Contributors:** Indranil Mondal  
**Donate link:** https://buymeacoffee.com/indranil_devstudio  
**Tags:** subscription, consulting, woocommerce, booking, scheduling  
**Requires at least:** 5.0  
**Tested up to:** 6.5  
**Requires PHP:** 7.4  
**Stable tag:** 1.0.2  
**License:** GPLv2 or later  
**License URI:** https://www.gnu.org/licenses/gpl-2.0.html  

Manage subscription-based consulting services integrated with WooCommerce Subscriptions.

## Description

Subscription Consulting IM allows you to sell time-based consulting subscriptions through WooCommerce. Users purchase subscription plans that grant them a specific number of "consulting days" per month. They can then browse available consultants and book specific days using their allocated credits.

**Key Features:**

*   Define different subscription plans (e.g., Basic, Standard, Premium) with varying numbers of consulting days per month.
*   Integrates with WooCommerce Subscriptions for selling plans as subscription products.
*   Automatically links WooCommerce Subscription purchases/status changes to internal SCIM subscription records.
*   Manage consultants, their categories, and availability.
*   Users can browse consultants and book available dates using their subscription credits.
*   Tracks used and remaining consulting days per user per billing cycle.
*   Admin interface for managing subscriptions, plans, consultants, consulting days, and bookings.
*   Custom My Account section for users to view their subscription details and bookings.
*   Shortcodes for displaying consultants ([scim_consultants]) and user subscription details ([scim_my_subscriptions]).

## Installation

1.  Upload the `subscription-consulting-im` folder to the `/wp-content/plugins/` directory.
2.  Activate the plugin through the 'Plugins' menu in WordPress.
3.  Ensure **WooCommerce** and **WooCommerce Subscriptions** plugins are installed and activated.

## Usage

1.  **Set up Plans:** Go to **Subscription Consulting -> Subscription Plans** and create your consulting plans (e.g., Basic - 5 days/month, Standard - 10 days/month).
2.  **Add Consultants:** Go to **Subscription Consulting -> Consultants** to add your consultants, assign categories, and define their availability.
3.  **Create WooCommerce Products:**
    *   Create a new WooCommerce product (Product data: Simple subscription or Variable subscription).
    *   In the product data section (General tab for Simple, Variations tab for Variable), find the **Consulting Plan (SCIM)** dropdown.
    *   Link the WooCommerce product/variation to the corresponding SCIM Plan you created in Step 1.
    *   Configure pricing and subscription settings as needed in WooCommerce.
4.  **Configure Settings:** Go to **Subscription Consulting -> Settings**:
    *   Select the page where you want users to book consultants (Booking Page). The `[scim_consultants]` shortcode will be automatically added if the page is empty.
    *   Select the page where users will manage their subscription details (Subscription Page). The `[scim_my_subscriptions]` shortcode will be automatically added if the page is empty.
    *   Configure email notification settings.
5.  **My Account Page:** Users will see a "Consulting Details" section in their WooCommerce My Account page after purchasing a subscription, which links to the Subscription Page you selected.

## Shortcodes

*   `[scim_consultants]`: Displays the consultant browser and booking interface. Place this on the page selected as the "Booking Page" in settings.
*   `[scim_my_subscriptions]`: Displays the user's current subscription status, remaining days, and booking history. Place this on the page selected as the "Subscription Page" in settings.

## Support

For support, please contact Indranil Mondal via WhatsApp: [wa.me/+917003812278](https://wa.me/+917003812278) or visit the [GitHub repository](https://github.com/Indranil-Mondal). 