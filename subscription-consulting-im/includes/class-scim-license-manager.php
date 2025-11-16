<?php
/**
 * Handles License Key Activation and Verification.
 *
 * @package    Subscription_Consulting_IM
 * @subpackage Subscription_Consulting_IM/includes
 * @since      NEXT_VERSION
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit; // Exit if accessed directly.
}

class Subscription_Consulting_IM_License_Manager {

    const LICENSE_KEY_OPTION = 'scim_license_key';
    const LICENSE_STATUS_OPTION = 'scim_license_status';
    const REQUIRED_KEY = 'DEA88BB5FB1F6D3B'; // The hardcoded lifetime key

    /**
     * Checks if the provided license key is valid.
     *
     * @since NEXT_VERSION
     * @param string $key The license key to verify.
     * @return bool True if valid, false otherwise.
     */
    public function verify_license_key( $key ) {
        // Simple check against the hardcoded key
        return hash_equals( self::REQUIRED_KEY, trim( $key ) );
    }

    /**
     * Activates the license if the key is valid.
     *
     * @since NEXT_VERSION
     * @param string $key The license key.
     * @return bool True on success, false on failure (e.g., invalid key).
     */
    public function activate_license( $key ) {
        if ( ! $this->verify_license_key( $key ) ) {
            return false;
        }

        update_option( self::LICENSE_KEY_OPTION, self::REQUIRED_KEY );
        update_option( self::LICENSE_STATUS_OPTION, 'active' );

        return true;
    }

    /**
     * Deactivates the license.
     *
     * @since NEXT_VERSION
     */
    public function deactivate_license() {
        delete_option( self::LICENSE_KEY_OPTION );
        delete_option( self::LICENSE_STATUS_OPTION );
    }

    /**
     * Checks if the license is currently active.
     *
     * @since NEXT_VERSION
     * @return bool True if active, false otherwise.
     */
    public function is_active() {
        // Check status first, then double-check the key matches just in case
        $status = get_option( self::LICENSE_STATUS_OPTION );
        $key = get_option( self::LICENSE_KEY_OPTION );

        return $status === 'active' && $key === self::REQUIRED_KEY;
    }

    /**
     * Gets the stored license key (masked).
     *
     * @since NEXT_VERSION
     * @return string The masked license key or an empty string.
     */
    public function get_display_key() {
        $key = get_option( self::LICENSE_KEY_OPTION );
        if ( empty( $key ) ) {
            return '';
        }
        // Mask the key for display
        return substr($key, 0, 4) . str_repeat('*', strlen($key) - 8) . substr($key, -4);
    }

     /**
     * Gets the current license status.
     *
     * @since NEXT_VERSION
     * @return string 'active' or 'inactive'.
     */
    public function get_status() {
        return $this->is_active() ? 'active' : 'inactive';
    }
} 