<?php
/**
 * The settings functionality of the plugin.
 *
 * @link       https://example.com
 * @since      1.0.0
 *
 * @package    Subscription_Consulting_IM
 * @subpackage Subscription_Consulting_IM/includes
 */

/**
 * The settings functionality of the plugin.
 *
 * Defines the plugin settings, registers the settings page, and handles the settings API.
 *
 * @package    Subscription_Consulting_IM
 * @subpackage Subscription_Consulting_IM/includes
 * @author     Your Name <email@example.com>
 */
class Subscription_Consulting_IM_Settings {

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

        // Add hook for automatic shortcode insertion
        add_action('save_post', array($this, 'insert_shortcode_on_save'), 10, 1);
    }

    /**
     * Insert shortcode on page save
     *
     * @param int $post_id The post ID
     */
    public function insert_shortcode_on_save($post_id) {
        // Verify that it's not an autosave or a revision
        if (defined('DOING_AUTOSAVE') && DOING_AUTOSAVE) {
            return;
        }
        
        // Ensure this is a page
        if (get_post_type($post_id) !== 'page') {
            return;
        }

        // Check user permissions
        if (!current_user_can('edit_post', $post_id)) {
            return;
        }

        // Get plugin settings
        $settings = self::get_settings();

        // Check if this is the subscription or booking page
        if ($post_id == $settings['subscription_page']) {
            $shortcode = '[scim_subscription_plans]';
        } elseif ($post_id == $settings['booking_page']) {
            $shortcode = '[scim_consultants]';
        } else {
            return;
        }

        // Get the existing content
        $post_content = get_post_field('post_content', $post_id);

        // Check if the shortcode already exists to avoid duplicates
        if (strpos($post_content, $shortcode) === false) {
            // Append the shortcode at the end of the content
            $post_content .= "\n\n" . $shortcode;

            // Remove the action to prevent infinite loop
            remove_action('save_post', array($this, 'insert_shortcode_on_save'));

            // Update the post with the new content
            wp_update_post(array(
                'ID' => $post_id,
                'post_content' => $post_content
            ));

            // Re-add the action
            add_action('save_post', array($this, 'insert_shortcode_on_save'), 10, 1);
        }
    }

    /**
     * Register the settings for this plugin.
     *
     * @since    1.0.0
     */
    public function register_settings() {
        // Register a setting group
        register_setting(
            'scim_settings',
            'scim_settings',
            array( $this, 'validate_settings' )
        );

        // General Settings Section
        add_settings_section(
            'scim_general_settings',
            __( 'General Settings', 'subscription-consulting-im' ),
            array( $this, 'general_settings_section_callback' ),
            'scim_settings'
        );

        // Page Settings Section
        add_settings_section(
            'scim_page_settings',
            __( 'Page Settings', 'subscription-consulting-im' ),
            array( $this, 'page_settings_section_callback' ),
            'scim_settings'
        );

        // Subscription Settings Section
        add_settings_section(
            'scim_subscription_settings',
            __( 'Subscription Settings', 'subscription-consulting-im' ),
            array( $this, 'subscription_settings_section_callback' ),
            'scim_settings'
        );

        // Consultant Settings Section
        add_settings_section(
            'scim_consultant_settings',
            __( 'Consultant Settings', 'subscription-consulting-im' ),
            array( $this, 'consultant_settings_section_callback' ),
            'scim_settings'
        );

        // Appearance Settings Section
        add_settings_section(
            'scim_appearance_settings',
            __( 'Appearance Settings', 'subscription-consulting-im' ),
            array( $this, 'appearance_settings_section_callback' ),
            'scim_settings'
        );

        // Email Settings Section
        add_settings_section(
            'scim_email_settings',
            __( 'Email Settings', 'subscription-consulting-im' ),
            array( $this, 'email_settings_section_callback' ),
            'scim_settings'
        );

        // General Settings Fields
        add_settings_field(
            'enable_rollover',
            __( 'Enable Days Rollover', 'subscription-consulting-im' ),
            array( $this, 'enable_rollover_callback' ),
            'scim_settings',
            'scim_general_settings'
        );

        add_settings_field(
            'extra_day_price',
            __( 'Extra Day Price (SEK)', 'subscription-consulting-im' ),
            array( $this, 'extra_day_price_callback' ),
            'scim_settings',
            'scim_general_settings'
        );

        // Page Settings Fields
        add_settings_field(
            'subscription_page',
            __( 'Subscription Page', 'subscription-consulting-im' ),
            array( $this, 'subscription_page_callback' ),
            'scim_settings',
            'scim_page_settings'
        );

        add_settings_field(
            'booking_page',
            __( 'Booking Page', 'subscription-consulting-im' ),
            array( $this, 'booking_page_callback' ),
            'scim_settings',
            'scim_page_settings'
        );

        // Subscription Settings Fields
        add_settings_field(
            'basic_plan_days',
            __( 'Basic Plan Days per Month', 'subscription-consulting-im' ),
            array( $this, 'basic_plan_days_callback' ),
            'scim_settings',
            'scim_subscription_settings'
        );

        add_settings_field(
            'standard_plan_days',
            __( 'Standard Plan Days per Month', 'subscription-consulting-im' ),
            array( $this, 'standard_plan_days_callback' ),
            'scim_settings',
            'scim_subscription_settings'
        );

        add_settings_field(
            'premium_plan_days',
            __( 'Premium Plan Days per Month', 'subscription-consulting-im' ),
            array( $this, 'premium_plan_days_callback' ),
            'scim_settings',
            'scim_subscription_settings'
        );

        add_settings_field(
            'discount_6month',
            __( '6-Month Discount (%)', 'subscription-consulting-im' ),
            array( $this, 'discount_6month_callback' ),
            'scim_settings',
            'scim_subscription_settings'
        );

        add_settings_field(
            'discount_12month',
            __( '12-Month Discount (%)', 'subscription-consulting-im' ),
            array( $this, 'discount_12month_callback' ),
            'scim_settings',
            'scim_subscription_settings'
        );

        add_settings_field(
            'discount_24month',
            __( '24-Month Discount (%)', 'subscription-consulting-im' ),
            array( $this, 'discount_24month_callback' ),
            'scim_settings',
            'scim_subscription_settings'
        );

        // Appearance Settings Fields
        add_settings_field(
            'primary_color',
            __( 'Primary Color', 'subscription-consulting-im' ),
            array( $this, 'primary_color_callback' ),
            'scim_settings',
            'scim_appearance_settings'
        );

        add_settings_field(
            'secondary_color',
            __( 'Secondary Color', 'subscription-consulting-im' ),
            array( $this, 'secondary_color_callback' ),
            'scim_settings',
            'scim_appearance_settings'
        );

        add_settings_field(
            'accent_color',
            __( 'Accent Color', 'subscription-consulting-im' ),
            array( $this, 'accent_color_callback' ),
            'scim_settings',
            'scim_appearance_settings'
        );

        // Email Settings Fields
        add_settings_field(
            'email_sender_name',
            __( 'Email Sender Name', 'subscription-consulting-im' ),
            array( $this, 'email_sender_name_callback' ),
            'scim_settings',
            'scim_email_settings'
        );

        add_settings_field(
            'email_sender_address',
            __( 'Email Sender Address', 'subscription-consulting-im' ),
            array( $this, 'email_sender_address_callback' ),
            'scim_settings',
            'scim_email_settings'
        );
    }

    /**
     * Validate settings before saving.
     *
     * @since    1.0.0
     * @param    array    $input    The settings input.
     * @return   array              The validated settings.
     */
    public function validate_settings( $input ) {
        $output = array();

        // General Settings
        $output['enable_rollover'] = isset( $input['enable_rollover'] ) ? 1 : 0;
        $output['extra_day_price'] = floatval( $input['extra_day_price'] );

        // Page Settings
        $output['subscription_page'] = isset($input['subscription_page']) ? absint($input['subscription_page']) : 0;
        $output['booking_page'] = isset($input['booking_page']) ? absint($input['booking_page']) : 0;

        // If pages are selected, automatically add shortcodes if they don't exist
        if ($output['subscription_page']) {
            $subscription_page = get_post($output['subscription_page']);
            if ($subscription_page && !has_shortcode($subscription_page->post_content, 'scim_subscription_plans')) {
                wp_update_post(array(
                    'ID' => $output['subscription_page'],
                    'post_content' => $subscription_page->post_content . "\n\n[scim_subscription_plans]"
                ));
            }
        }

        if ($output['booking_page']) {
            $booking_page = get_post($output['booking_page']);
            if ($booking_page && !has_shortcode($booking_page->post_content, 'scim_consultants')) {
                wp_update_post(array(
                    'ID' => $output['booking_page'],
                    'post_content' => $booking_page->post_content . "\n\n[scim_consultants]"
                ));
            }
        }

        // Subscription Settings
        $output['basic_plan_days'] = intval( $input['basic_plan_days'] );
        $output['standard_plan_days'] = intval( $input['standard_plan_days'] );
        $output['premium_plan_days'] = intval( $input['premium_plan_days'] );
        $output['discount_6month'] = floatval( $input['discount_6month'] );
        $output['discount_12month'] = floatval( $input['discount_12month'] );
        $output['discount_24month'] = floatval( $input['discount_24month'] );

        // Appearance Settings
        $output['primary_color'] = sanitize_hex_color( $input['primary_color'] );
        $output['secondary_color'] = sanitize_hex_color( $input['secondary_color'] );
        $output['accent_color'] = sanitize_hex_color( $input['accent_color'] );

        // Email Settings
        $output['email_sender_name'] = sanitize_text_field( $input['email_sender_name'] );
        $output['email_sender_address'] = sanitize_email( $input['email_sender_address'] );

        return $output;
    }

    /**
     * General settings section callback.
     *
     * @since    1.0.0
     */
    public function general_settings_section_callback() {
        echo '<p>' . __( 'Configure general plugin settings.', 'subscription-consulting-im' ) . '</p>';
    }

    /**
     * Page settings section callback.
     */
    public function page_settings_section_callback() {
        echo '<p>' . __( 'Select the pages where subscription plans and booking functionality will be displayed.', 'subscription-consulting-im' ) . '</p>';
    }

    /**
     * Subscription settings section callback.
     *
     * @since    1.0.0
     */
    public function subscription_settings_section_callback() {
        echo '<p>' . __( 'Configure subscription plans and pricing.', 'subscription-consulting-im' ) . '</p>';
    }

    /**
     * Consultant settings section callback.
     *
     * @since    1.0.0
     */
    public function consultant_settings_section_callback() {
        echo '<p>' . __( 'Configure consultant settings.', 'subscription-consulting-im' ) . '</p>';
    }

    /**
     * Appearance settings section callback.
     *
     * @since    1.0.0
     */
    public function appearance_settings_section_callback() {
        echo '<p>' . __( 'Configure appearance and styling.', 'subscription-consulting-im' ) . '</p>';
    }

    /**
     * Email settings section callback.
     *
     * @since    1.0.0
     */
    public function email_settings_section_callback() {
        echo '<p>' . __( 'Configure email notifications.', 'subscription-consulting-im' ) . '</p>';
    }

    /**
     * Enable rollover callback.
     *
     * @since    1.0.0
     */
    public function enable_rollover_callback() {
        $options = get_option( 'scim_settings' );
        $value = isset( $options['enable_rollover'] ) ? $options['enable_rollover'] : 0;
        echo '<input type="checkbox" id="enable_rollover" name="scim_settings[enable_rollover]" value="1" ' . checked( 1, $value, false ) . '/>';
        echo '<label for="enable_rollover">' . __( 'Enable unused days to roll over to the next month', 'subscription-consulting-im' ) . '</label>';
    }

    /**
     * Extra day price callback.
     *
     * @since    1.0.0
     */
    public function extra_day_price_callback() {
        $options = get_option( 'scim_settings' );
        $value = isset( $options['extra_day_price'] ) ? $options['extra_day_price'] : 2500;
        echo '<input type="number" step="0.01" min="0" id="extra_day_price" name="scim_settings[extra_day_price]" value="' . esc_attr( $value ) . '" class="regular-text" />';
        echo '<p class="description">' . __( 'Price in SEK for purchasing an extra consulting day.', 'subscription-consulting-im' ) . '</p>';
    }

    /**
     * Basic plan days callback.
     *
     * @since    1.0.0
     */
    public function basic_plan_days_callback() {
        $options = get_option( 'scim_settings' );
        $value = isset( $options['basic_plan_days'] ) ? $options['basic_plan_days'] : 5;
        echo '<input type="number" min="1" id="basic_plan_days" name="scim_settings[basic_plan_days]" value="' . esc_attr( $value ) . '" class="small-text" />';
        echo '<p class="description">' . __( 'Number of consulting days per month for the Basic plan.', 'subscription-consulting-im' ) . '</p>';
    }

    /**
     * Standard plan days callback.
     *
     * @since    1.0.0
     */
    public function standard_plan_days_callback() {
        $options = get_option( 'scim_settings' );
        $value = isset( $options['standard_plan_days'] ) ? $options['standard_plan_days'] : 10;
        echo '<input type="number" min="1" id="standard_plan_days" name="scim_settings[standard_plan_days]" value="' . esc_attr( $value ) . '" class="small-text" />';
        echo '<p class="description">' . __( 'Number of consulting days per month for the Standard plan.', 'subscription-consulting-im' ) . '</p>';
    }

    /**
     * Premium plan days callback.
     *
     * @since    1.0.0
     */
    public function premium_plan_days_callback() {
        $options = get_option( 'scim_settings' );
        $value = isset( $options['premium_plan_days'] ) ? $options['premium_plan_days'] : 20;
        echo '<input type="number" min="1" id="premium_plan_days" name="scim_settings[premium_plan_days]" value="' . esc_attr( $value ) . '" class="small-text" />';
        echo '<p class="description">' . __( 'Number of consulting days per month for the Premium plan.', 'subscription-consulting-im' ) . '</p>';
    }

    /**
     * 6-month discount callback.
     *
     * @since    1.0.0
     */
    public function discount_6month_callback() {
        $options = get_option( 'scim_settings' );
        $value = isset( $options['discount_6month'] ) ? $options['discount_6month'] : 10;
        echo '<input type="number" step="0.01" min="0" max="100" id="discount_6month" name="scim_settings[discount_6month]" value="' . esc_attr( $value ) . '" class="small-text" /> %';
        echo '<p class="description">' . __( 'Discount percentage for 6-month subscriptions.', 'subscription-consulting-im' ) . '</p>';
    }

    /**
     * 12-month discount callback.
     *
     * @since    1.0.0
     */
    public function discount_12month_callback() {
        $options = get_option( 'scim_settings' );
        $value = isset( $options['discount_12month'] ) ? $options['discount_12month'] : 20;
        echo '<input type="number" step="0.01" min="0" max="100" id="discount_12month" name="scim_settings[discount_12month]" value="' . esc_attr( $value ) . '" class="small-text" /> %';
        echo '<p class="description">' . __( 'Discount percentage for 12-month subscriptions.', 'subscription-consulting-im' ) . '</p>';
    }

    /**
     * 24-month discount callback.
     *
     * @since    1.0.0
     */
    public function discount_24month_callback() {
        $options = get_option( 'scim_settings' );
        $value = isset( $options['discount_24month'] ) ? $options['discount_24month'] : 30;
        echo '<input type="number" step="0.01" min="0" max="100" id="discount_24month" name="scim_settings[discount_24month]" value="' . esc_attr( $value ) . '" class="small-text" /> %';
        echo '<p class="description">' . __( 'Discount percentage for 24-month subscriptions.', 'subscription-consulting-im' ) . '</p>';
    }

    /**
     * Primary color callback.
     *
     * @since    1.0.0
     */
    public function primary_color_callback() {
        $options = get_option( 'scim_settings' );
        $value = isset( $options['primary_color'] ) ? $options['primary_color'] : '#0073aa';
        echo '<input type="color" id="primary_color" name="scim_settings[primary_color]" value="' . esc_attr( $value ) . '" />';
        echo '<p class="description">' . __( 'Primary color for buttons and headings.', 'subscription-consulting-im' ) . '</p>';
    }

    /**
     * Secondary color callback.
     *
     * @since    1.0.0
     */
    public function secondary_color_callback() {
        $options = get_option( 'scim_settings' );
        $value = isset( $options['secondary_color'] ) ? $options['secondary_color'] : '#23282d';
        echo '<input type="color" id="secondary_color" name="scim_settings[secondary_color]" value="' . esc_attr( $value ) . '" />';
        echo '<p class="description">' . __( 'Secondary color for backgrounds and borders.', 'subscription-consulting-im' ) . '</p>';
    }

    /**
     * Accent color callback.
     *
     * @since    1.0.0
     */
    public function accent_color_callback() {
        $options = get_option( 'scim_settings' );
        $value = isset( $options['accent_color'] ) ? $options['accent_color'] : '#d54e21';
        echo '<input type="color" id="accent_color" name="scim_settings[accent_color]" value="' . esc_attr( $value ) . '" />';
        echo '<p class="description">' . __( 'Accent color for highlights and calls to action.', 'subscription-consulting-im' ) . '</p>';
    }

    /**
     * Email sender name callback.
     *
     * @since    1.0.0
     */
    public function email_sender_name_callback() {
        $options = get_option( 'scim_settings' );
        $value = isset( $options['email_sender_name'] ) ? $options['email_sender_name'] : get_bloginfo( 'name' );
        echo '<input type="text" id="email_sender_name" name="scim_settings[email_sender_name]" value="' . esc_attr( $value ) . '" class="regular-text" />';
        echo '<p class="description">' . __( 'Name to use as the sender for notification emails.', 'subscription-consulting-im' ) . '</p>';
    }

    /**
     * Email sender address callback.
     *
     * @since    1.0.0
     */
    public function email_sender_address_callback() {
        $options = get_option( 'scim_settings' );
        $value = isset( $options['email_sender_address'] ) ? $options['email_sender_address'] : get_option( 'admin_email' );
        echo '<input type="email" id="email_sender_address" name="scim_settings[email_sender_address]" value="' . esc_attr( $value ) . '" class="regular-text" />';
        echo '<p class="description">' . __( 'Email address to use as the sender for notification emails.', 'subscription-consulting-im' ) . '</p>';
    }

    /**
     * Subscription page callback.
     */
    public function subscription_page_callback() {
        $settings = self::get_settings();
        wp_dropdown_pages(array(
            'name' => 'scim_settings[subscription_page]',
            'selected' => isset($settings['subscription_page']) ? $settings['subscription_page'] : 0,
            'show_option_none' => __('Select a page', 'subscription-consulting-im'),
        ));
        echo '<p class="description">' . __('The page where subscription plans will be displayed.', 'subscription-consulting-im') . '</p>';
    }

    /**
     * Booking page callback.
     */
    public function booking_page_callback() {
        $settings = self::get_settings();
        wp_dropdown_pages(array(
            'name' => 'scim_settings[booking_page]',
            'selected' => isset($settings['booking_page']) ? $settings['booking_page'] : 0,
            'show_option_none' => __('Select a page', 'subscription-consulting-im'),
        ));
        echo '<p class="description">' . __('The page where consultants and booking functionality will be displayed.', 'subscription-consulting-im') . '</p>';
    }

    /**
     * Get the plugin settings.
     *
     * @since    1.0.0
     * @return   array    The plugin settings.
     */
    public static function get_settings() {
        $defaults = array(
            'enable_rollover' => 0,
            'extra_day_price' => 2500,
            'basic_plan_days' => 5,
            'standard_plan_days' => 10,
            'premium_plan_days' => 20,
            'discount_6month' => 10,
            'discount_12month' => 20,
            'discount_24month' => 30,
            'primary_color' => '#0073aa',
            'secondary_color' => '#23282d',
            'accent_color' => '#d54e21',
            'email_sender_name' => get_bloginfo( 'name' ),
            'email_sender_address' => get_option( 'admin_email' ),
        );

        $settings = get_option( 'scim_settings', array() );
        return wp_parse_args( $settings, $defaults );
    }
} 