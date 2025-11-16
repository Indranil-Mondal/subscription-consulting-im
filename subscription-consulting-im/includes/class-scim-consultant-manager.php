<?php
/**
 * The consultant management functionality of the plugin.
 *
 * @link       https://example.com
 * @since      1.0.0
 *
 * @package    Subscription_Consulting_IM
 * @subpackage Subscription_Consulting_IM/includes
 */

/**
 * The consultant management functionality of the plugin.
 *
 * Handles all consultant-related functionality, including CRUD operations
 * and consultant availability management.
 *
 * @package    Subscription_Consulting_IM
 * @subpackage Subscription_Consulting_IM/includes
 * @author     Your Name <email@example.com>
 */
class Subscription_Consulting_IM_Consultant_Manager {

    /**
     * Initialize the class.
     *
     * @since    1.0.0
     */
    public function __construct() {
        // Create consultants table if it doesn't exist
        $this->create_consultants_table();
    }

    /**
     * Get all consultants.
     *
     * @since    1.0.0
     * @param    array    $args    Query arguments.
     * @return   array             Array of consultants.
     */
    public function get_consultants( $args = array() ) {
        global $wpdb;
        
        $defaults = array(
            'category' => '',
            'limit' => -1,
            'offset' => 0,
            'orderby' => 'name',
            'order' => 'ASC',
            'exclude_ids' => array(),
        );
        
        $args = wp_parse_args( $args, $defaults );
        
        $table_name = $wpdb->prefix . 'scim_consultants';
        
        // Check if table exists, if not return empty array
        $table_exists = $wpdb->get_var( "SHOW TABLES LIKE '$table_name'" ) === $table_name;
        if ( ! $table_exists ) {
            error_log("Table $table_name does not exist");
            return array();
        }
        
        // Start building the query
        $sql = "SELECT * FROM $table_name WHERE 1=1";
        $sql_params = array();
        
        // Add category filter if specified
        if ( ! empty( $args['category'] ) ) {
            // Check if categories are passed as an array (from checkboxes)
            if ( is_array($args['category']) ) {
                $categories = $args['category'];
                // Ensure the array is not empty after potential sanitization
                if (!empty($categories)) {
                    $placeholders = array_fill(0, count($categories), '%s');
                    $placeholders_str = implode(',', $placeholders);
                    $sql .= " AND category IN ($placeholders_str)";
                    // Important: Merge sanitized categories into params
                    $sql_params = array_merge($sql_params, $categories); 
                }
            } else {
                // Fallback for single category string (e.g., from shortcode)
                $sql .= " AND category = %s";
                $sql_params[] = $args['category'];
            }
        }
        
        // Add exclude IDs filter if specified
        if ( ! empty( $args['exclude_ids'] ) && is_array( $args['exclude_ids'] ) ) {
            $exclude_ids = array_map( 'intval', $args['exclude_ids'] ); // Sanitize IDs
            if ( ! empty( $exclude_ids ) ) {
                $placeholders = implode( ',', array_fill( 0, count( $exclude_ids ), '%d' ) );
                $sql .= " AND id NOT IN ($placeholders)";
                $sql_params = array_merge( $sql_params, $exclude_ids );
            }
        }
        
        // Add order
        $allowed_orderby = array('id', 'name', 'category', 'created_at', 'updated_at');
        $orderby = in_array($args['orderby'], $allowed_orderby) ? $args['orderby'] : 'name';
        $order = strtoupper($args['order']) === 'DESC' ? 'DESC' : 'ASC';
        
        $sql .= " ORDER BY $orderby $order";
        
        // Add limit
        if ( $args['limit'] > 0 ) {
            $sql .= " LIMIT %d";
            $sql_params[] = $args['limit'];
            
            if ( $args['offset'] > 0 ) {
                $sql .= " OFFSET %d";
                $sql_params[] = $args['offset'];
            }
        }
        
        // Debug the SQL query
        error_log("SQL Query: " . $sql);
        error_log("SQL Params: " . print_r($sql_params, true));
        
        // Prepare and execute the query
        if (!empty($sql_params)) {
            $prepared_sql = $wpdb->prepare($sql, $sql_params);
            $consultants = $wpdb->get_results($prepared_sql, ARRAY_A);
        } else {
            $consultants = $wpdb->get_results($sql, ARRAY_A);
        }
        
        error_log("Found " . count($consultants) . " consultants");
        
        return $consultants;
    }

    /**
     * Get a consultant by ID.
     *
     * @since    1.0.0
     * @param    int    $id    The consultant ID.
     * @return   array         The consultant data or false if not found.
     */
    public function get_consultant( $id ) {
        global $wpdb;
        
        $consultant = $wpdb->get_row( $wpdb->prepare(
            "SELECT * FROM {$wpdb->prefix}scim_consultants WHERE id = %d",
            $id
        ), ARRAY_A );
        
        if (!$consultant) {
            return false;
        }
        
        // Normalize availability data to ensure it's valid JSON
        if (isset($consultant['availability'])) {
            $availability = $consultant['availability'];
            
            // Debug output
            error_log('Raw consultant availability from DB: ' . print_r($availability, true));
            
            if (is_string($availability)) {
                // Clean up string
                if (strpos($availability, '\\') !== false) {
                    $availability = stripslashes($availability);
                }
                
                // If it's wrapped in quotes, remove them
                if (strlen($availability) > 1 && $availability[0] === '"' && $availability[strlen($availability) - 1] === '"') {
                    $availability = substr($availability, 1, -1);
                }
                
                // Try to decode and re-encode to ensure valid JSON
                $decoded = json_decode($availability, true);
                if (json_last_error() === JSON_ERROR_NONE && is_array($decoded)) {
                    $consultant['availability'] = $decoded; // Store as array for easier use
                } else {
                    // If invalid, set to empty object
                    error_log('Error parsing consultant availability in get_consultant: ' . json_last_error_msg());
                    $consultant['availability'] = array();
                }
            } else if (!is_array($availability)) {
                // Handle unexpected data types
                $consultant['availability'] = array();
            }
        } else {
            $consultant['availability'] = array();
        }
        
        return $consultant;
    }

    /**
     * Get all consultant categories.
     *
     * @since    1.0.0
     * @return   array    Array of consultant categories.
     */
    public function get_consultant_categories() {
        global $wpdb;
        
        $table_name = $wpdb->prefix . 'scim_consultants';
        
        $categories = $wpdb->get_col( "SELECT DISTINCT category FROM $table_name ORDER BY category ASC" );
        
        return $categories;
    }

    /**
     * Add a new consultant.
     *
     * @since    1.0.0
     */
    public function add_consultant() {
        // Check nonce
        if ( ! isset( $_POST['scim_consultant_nonce'] ) || ! wp_verify_nonce( $_POST['scim_consultant_nonce'], 'scim_consultant_action' ) ) {
            wp_die( __( 'Security check failed', 'subscription-consulting-im' ) );
        }
        
        // Check permissions
        if ( ! current_user_can( 'manage_options' ) ) {
            wp_die( __( 'You do not have sufficient permissions to perform this action', 'subscription-consulting-im' ) );
        }
        
        // Validate and sanitize input
        $name = isset( $_POST['name'] ) ? sanitize_text_field( $_POST['name'] ) : '';
        $email = isset( $_POST['email'] ) ? sanitize_email( $_POST['email'] ) : '';
        $phone = isset( $_POST['phone'] ) ? sanitize_text_field( $_POST['phone'] ) : '';
        
        // Handle category selection or new category
        if ( isset( $_POST['category'] ) && $_POST['category'] === 'new' && isset( $_POST['new_category'] ) && ! empty( $_POST['new_category'] ) ) {
            $category = sanitize_text_field( $_POST['new_category'] );
        } else {
            $category = isset( $_POST['category'] ) ? sanitize_text_field( $_POST['category'] ) : '';
        }
        
        $bio = isset( $_POST['bio'] ) ? wp_kses_post( $_POST['bio'] ) : '';
        $experience = isset( $_POST['experience'] ) ? wp_kses_post( $_POST['experience'] ) : '';
        $availability = isset( $_POST['availability'] ) ? $_POST['availability'] : '{}';
        $status = isset( $_POST['status'] ) ? sanitize_text_field( $_POST['status'] ) : 'active';
        
        // Handle file uploads
        $profile_picture_url = isset($_POST['profile_picture_url']) ? esc_url_raw($_POST['profile_picture_url']) : $this->handle_file_upload('profile_picture');
        $cover_picture_url = isset($_POST['cover_picture_url']) ? esc_url_raw($_POST['cover_picture_url']) : $this->handle_file_upload('cover_picture');
        $cv_url = isset($_POST['cv_url']) ? esc_url_raw($_POST['cv_url']) : $this->handle_file_upload('cv');
        $cover_letter_url = isset($_POST['cover_letter_url']) ? esc_url_raw($_POST['cover_letter_url']) : $this->handle_file_upload('cover_letter');
        
        // Normalize availability to ensure it's valid JSON
        if (is_array($availability)) {
            $availability = wp_json_encode($availability);
        } else if (is_string($availability)) {
            // Clean up string
            if (strpos($availability, '\\') !== false) {
                $availability = stripslashes($availability);
            }
            
            // If it's wrapped in quotes, remove them
            if (strlen($availability) > 1 && $availability[0] === '"' && $availability[strlen($availability) - 1] === '"') {
                $availability = substr($availability, 1, -1);
            }
            
            // Try to decode and re-encode to ensure valid JSON
            $decoded = json_decode($availability, true);
            if (json_last_error() === JSON_ERROR_NONE && is_array($decoded)) {
                $availability = wp_json_encode($decoded);
            } else {
                // If invalid, set to empty object
                $availability = '{}';
            }
        } else {
            $availability = '{}';
        }
        
        // Validate required fields
        if ( empty( $name ) || empty( $category ) ) {
            wp_die( __( 'Please fill in all required fields', 'subscription-consulting-im' ) );
        }
        
        // Insert consultant
        global $wpdb;
        
        $table_name = $wpdb->prefix . 'scim_consultants';
        
        $result = $wpdb->insert(
            $table_name,
            array(
                'name' => $name,
                'email' => $email,
                'phone' => $phone,
                'category' => $category,
                'bio' => $bio,
                'experience' => $experience,
                'availability' => $availability,
                'profile_picture_url' => $profile_picture_url,
                'cover_picture_url' => $cover_picture_url,
                'cv_url' => $cv_url,
                'cover_letter_url' => $cover_letter_url,
                'status' => $status,
                'created_at' => current_time( 'mysql' ),
                'updated_at' => current_time( 'mysql' )
            ),
            array( '%s', '%s', '%s', '%s', '%s', '%s', '%s', '%s', '%s', '%s', '%s', '%s', '%s', '%s', '%s' )
        );
        
        if ( $result === false ) {
            wp_die( __( 'Error adding consultant', 'subscription-consulting-im' ) );
        }
        
        // Redirect back to consultants page
        wp_redirect( admin_url( 'admin.php?page=scim-consultants&message=1' ) );
        exit;
    }

    /**
     * Update an existing consultant.
     *
     * @since    1.0.0
     */
    public function update_consultant() {
        // Check nonce
        if ( ! isset( $_POST['scim_consultant_nonce'] ) || ! wp_verify_nonce( $_POST['scim_consultant_nonce'], 'scim_consultant_action' ) ) {
            wp_die( __( 'Security check failed', 'subscription-consulting-im' ) );
        }

        // Check permissions
        if ( ! current_user_can( 'manage_options' ) ) {
            wp_die( __( 'You do not have sufficient permissions to perform this action', 'subscription-consulting-im' ) );
        }

        // Validate and sanitize input
        $consultant_id = isset( $_POST['consultant_id'] ) ? intval( $_POST['consultant_id'] ) : 0;
        $name = isset( $_POST['name'] ) ? sanitize_text_field( $_POST['name'] ) : '';
        $email = isset( $_POST['email'] ) ? sanitize_email( $_POST['email'] ) : '';
        $phone = isset( $_POST['phone'] ) ? sanitize_text_field( $_POST['phone'] ) : '';

        // Handle category selection or new category
        if ( isset( $_POST['category'] ) && $_POST['category'] === 'new' && isset( $_POST['new_category'] ) && ! empty( $_POST['new_category'] ) ) {
            $category = sanitize_text_field( $_POST['new_category'] );
        } else {
            $category = isset( $_POST['category'] ) ? sanitize_text_field( $_POST['category'] ) : '';
        }

        $bio = isset( $_POST['bio'] ) ? wp_kses_post( $_POST['bio'] ) : '';
        $experience = isset( $_POST['experience'] ) ? wp_kses_post( $_POST['experience'] ) : '';
        $availability = isset( $_POST['availability'] ) ? $_POST['availability'] : '{}';
        $status = isset( $_POST['status'] ) ? sanitize_text_field( $_POST['status'] ) : 'active';

        // Handle file uploads
        $profile_picture_url = isset($_POST['profile_picture_url']) ? esc_url_raw($_POST['profile_picture_url']) : $this->handle_file_upload('profile_picture', $consultant_id);
        $cover_picture_url = isset($_POST['cover_picture_url']) ? esc_url_raw($_POST['cover_picture_url']) : $this->handle_file_upload('cover_picture', $consultant_id);
        $cv_url = isset($_POST['cv_url']) ? esc_url_raw($_POST['cv_url']) : $this->handle_file_upload('cv', $consultant_id);
        $cover_letter_url = isset($_POST['cover_letter_url']) ? esc_url_raw($_POST['cover_letter_url']) : $this->handle_file_upload('cover_letter', $consultant_id);

        // Normalize availability to ensure it's valid JSON
        if (is_array($availability)) {
            $availability = wp_json_encode($availability);
        } else if (is_string($availability)) {
            // Clean up string
            if (strpos($availability, '\\') !== false) {
                $availability = stripslashes($availability);
            }
            
            // If it's wrapped in quotes, remove them
            if (strlen($availability) > 1 && $availability[0] === '"' && $availability[strlen($availability) - 1] === '"') {
                $availability = substr($availability, 1, -1);
            }
            
            // Try to decode and re-encode to ensure valid JSON
            $decoded = json_decode($availability, true);
            if (json_last_error() === JSON_ERROR_NONE && is_array($decoded)) {
                $availability = wp_json_encode($decoded);
            } else {
                // If invalid, set to empty object
                $availability = '{}';
            }
        } else {
            $availability = '{}';
        }

        // Validate required fields
        if ( empty( $consultant_id ) || empty( $name ) || empty( $category ) ) {
            wp_die( __( 'Please fill in all required fields', 'subscription-consulting-im' ) );
        }

        // Update consultant
        global $wpdb;
        $table_name = $wpdb->prefix . 'scim_consultants';

        $data = array(
            'name' => $name,
            'email' => $email,
            'phone' => $phone,
            'category' => $category,
            'bio' => $bio,
            'experience' => $experience,
            'availability' => $availability,
            'status' => $status,
        );
        $format = array(
            '%s', '%s', '%s', '%s', '%s',
            '%s', '%s', '%s',
        );

        // Only update file URLs if a new file was uploaded or an existing URL was provided
        if (!empty($profile_picture_url)) {
            $data['profile_picture_url'] = $profile_picture_url;
            $format[] = '%s';
        }
        if (!empty($cover_picture_url)) {
            $data['cover_picture_url'] = $cover_picture_url;
            $format[] = '%s';
        }
        if (!empty($cv_url)) {
            $data['cv_url'] = $cv_url;
            $format[] = '%s';
        }
        if (!empty($cover_letter_url)) {
            $data['cover_letter_url'] = $cover_letter_url;
            $format[] = '%s';
        }

        $result = $wpdb->update(
            $table_name,
            $data,
            array( 'id' => $consultant_id ),
            $format,
            array( '%d' )
        );

        if ( $result === false ) {
            wp_die( __( 'Failed to update consultant: ', 'subscription-consulting-im' ) . $wpdb->last_error );
        }

        // Redirect back to consultants page
        $redirect_url = add_query_arg( array(
            'page' => 'scim-consultants',
            'updated' => 1,
            'id' => $consultant_id,
        ), admin_url( 'admin.php' ) );
        
        wp_safe_redirect( $redirect_url );
        exit;
    }

    /**
     * Delete a consultant.
     *
     * @since    1.0.0
     */
    public function delete_consultant() {
        // Check nonce
        if ( ! isset( $_GET['scim_nonce'] ) || ! wp_verify_nonce( $_GET['scim_nonce'], 'scim_delete_consultant' ) ) {
            wp_die( __( 'Security check failed', 'subscription-consulting-im' ) );
        }
        
        // Check permissions
        if ( ! current_user_can( 'manage_options' ) ) {
            wp_die( __( 'You do not have sufficient permissions to perform this action', 'subscription-consulting-im' ) );
        }
        
        // Validate and sanitize input
        $consultant_id = isset( $_GET['consultant_id'] ) ? intval( $_GET['consultant_id'] ) : 0;
        
        // Validate required fields
        if ( empty( $consultant_id ) ) {
            wp_die( __( 'Invalid consultant ID', 'subscription-consulting-im' ) );
        }
        
        // Delete consultant
        global $wpdb;
        
        $table_name = $wpdb->prefix . 'scim_consultants';
        
        $result = $wpdb->delete(
            $table_name,
            array( 'id' => $consultant_id ),
            array( '%d' )
        );
        
        if ( $result === false ) {
            wp_die( __( 'Error deleting consultant', 'subscription-consulting-im' ) );
        }
        
        // Redirect back to consultants page
        wp_redirect( admin_url( 'admin.php?page=scim-consultants&message=3' ) );
        exit;
    }

    /**
     * Check consultant availability for a specific date.
     *
     * @since    1.0.0
     * @param    int       $consultant_id    The consultant ID.
     * @param    string    $date             The date to check (Y-m-d format).
     * @return   bool                       True if available, false if not.
     */
    public function is_consultant_available( $consultant_id, $date ) {
        global $wpdb;
        
        // Get consultant
        $consultant = $this->get_consultant( $consultant_id );
        
        if ( ! $consultant ) {
            error_log("Consultant ID $consultant_id not found");
            return false;
        }
        
        // Check if the consultant has availability data
        if ( empty( $consultant['availability'] ) ) {
            error_log("Consultant ID $consultant_id has no availability data");
            return false;
        }
        
        // Use availability data (already parsed as array in get_consultant)
        $availability = $consultant['availability'];
        
        // Check if the date is in the availability array
        if ( isset( $availability[ $date ] ) && $availability[ $date ] === true ) {
            // Check if the consultant is already booked for this date in the bookings table
            $bookings_table = $wpdb->prefix . 'scim_bookings';
            
            // Check if bookings table exists
            $table_exists = $wpdb->get_var( "SHOW TABLES LIKE '$bookings_table'" ) === $bookings_table;
            
            if ( $table_exists ) {
                $sql = $wpdb->prepare( "SELECT COUNT(*) FROM $bookings_table 
                        WHERE consultant_id = %d AND booking_date = %s", 
                        $consultant_id, $date );
                
                $is_booked = (int) $wpdb->get_var( $sql ) > 0;
                
                if ( $is_booked ) {
                    error_log("Consultant ID $consultant_id is already booked on date $date");
                    return false;
                }
            }
            
            // Date is available
            return true;
        }
        
        // Date is not marked as available
        return false;
    }

    /**
     * Get available dates for a consultant within a date range.
     *
     * @since    1.0.0
     * @param    int       $consultant_id    The consultant ID.
     * @param    string    $start_date       The start date (Y-m-d format).
     * @param    string    $end_date         The end date (Y-m-d format).
     * @return   array                      Array of available dates.
     */
    public function get_consultant_available_dates( $consultant_id, $start_date, $end_date ) {
        $available_dates = array();
        
        // Convert dates to timestamps
        $start_timestamp = strtotime( $start_date );
        $end_timestamp = strtotime( $end_date );
        
        // Loop through each day in the range
        for ( $day_timestamp = $start_timestamp; $day_timestamp <= $end_timestamp; $day_timestamp += DAY_IN_SECONDS ) {
            $date = date( 'Y-m-d', $day_timestamp );
            
            if ( $this->is_consultant_available( $consultant_id, $date ) ) {
                $available_dates[] = $date;
            }
        }
        
        return $available_dates;
    }

    /**
     * AJAX handler for getting consultants.
     *
     * @since    1.0.0
     */
    public function ajax_get_consultants() {
        // Check nonce
        if ( ! isset( $_POST['nonce'] ) || ! wp_verify_nonce( $_POST['nonce'], 'scim_public_nonce' ) ) {
            wp_send_json_error( array( 'message' => __( 'Security check failed', 'subscription-consulting-im' ) ) );
        }
        
        // Get filter parameters
        $category = isset( $_POST['category'] ) ? sanitize_text_field( $_POST['category'] ) : '';
        $orderby = isset( $_POST['orderby'] ) ? sanitize_text_field( $_POST['orderby'] ) : 'name';
        $order = isset( $_POST['order'] ) ? sanitize_text_field( $_POST['order'] ) : 'ASC';
        
        // Get consultants
        $consultants = $this->get_consultants( array(
            'category' => $category,
            'orderby' => $orderby,
            'order' => $order,
        ) );
        
        // Format the response
        $response = array();
        
        foreach ( $consultants as $consultant ) {
            // Format availability data
            $availability = array();
            
            if ( ! empty( $consultant['availability'] ) ) {
                $availability_data = json_decode( $consultant['availability'], true );
                
                if ( is_array( $availability_data ) ) {
                    foreach ( $availability_data as $date => $is_available ) {
                        if ( $is_available && $this->is_consultant_available( $consultant['id'], $date ) ) {
                            $availability[] = array(
                                'date' => $date,
                                'formatted_date' => date_i18n( get_option( 'date_format' ), strtotime( $date ) ),
                            );
                        }
                    }
                }
            }
            
            $response[] = array(
                'id' => $consultant['id'],
                'name' => $consultant['name'],
                'category' => $consultant['category'],
                'bio' => $consultant['bio'],
                'availability' => $availability,
            );
        }
        
        wp_send_json_success( $response );
    }

    /**
     * Update consultant availability.
     *
     * @since    1.0.0
     * @param    int       $consultant_id    The consultant ID.
     * @param    array     $availability     Array of dates and availability status.
     * @return   bool                       True on success, false on failure.
     */
    public function update_consultant_availability( $consultant_id, $availability ) {
        global $wpdb;
        
        $table_name = $wpdb->prefix . 'scim_consultants';
        
        // Convert availability array to JSON
        $availability_json = wp_json_encode( $availability );
        
        // Update consultant
        $result = $wpdb->update(
            $table_name,
            array( 'availability' => $availability_json ),
            array( 'id' => $consultant_id ),
            array( '%s' ),
            array( '%d' )
        );
        
        return $result !== false;
    }

    /**
     * Get all consultant categories with count.
     *
     * @since    1.0.0
     * @return   array    Array of consultant categories with count.
     */
    public function get_all_consultant_categories() {
        global $wpdb;
        
        $table_name = $wpdb->prefix . 'scim_consultant_categories';
        
        // Check if table exists
        $table_exists = $wpdb->get_var( "SHOW TABLES LIKE '$table_name'" ) === $table_name;
        
        if ( ! $table_exists ) {
            // Create the table if it doesn't exist
            $this->create_categories_table();
        }
        
        // Get categories with count
        $categories = $wpdb->get_results( "
            SELECT c.*, COUNT(co.id) as count
            FROM $table_name c
            LEFT JOIN {$wpdb->prefix}scim_consultants co ON c.name = co.category
            GROUP BY c.id
            ORDER BY c.name ASC
        ", ARRAY_A );
        
        return $categories;
    }

    /**
     * Get a specific consultant category by ID.
     *
     * @since    1.0.0
     * @param    int      $category_id    The category ID.
     * @return   array                   The category data.
     */
    public function get_consultant_category( $category_id ) {
        global $wpdb;
        
        $table_name = $wpdb->prefix . 'scim_consultant_categories';
        
        $category = $wpdb->get_row( $wpdb->prepare( "SELECT * FROM $table_name WHERE id = %d", $category_id ), ARRAY_A );
        
        return $category;
    }

    /**
     * Add a new consultant category.
     *
     * @since    1.0.0
     * @param    string    $name    The category name.
     * @return   int                The category ID.
     */
    public function add_consultant_category( $name ) {
        global $wpdb;
        
        $table_name = $wpdb->prefix . 'scim_consultant_categories';
        
        // Check if table exists
        $table_exists = $wpdb->get_var( "SHOW TABLES LIKE '$table_name'" ) === $table_name;
        
        if ( ! $table_exists ) {
            // Create the table if it doesn't exist
            $this->create_categories_table();
        }
        
        // Check if category already exists
        $exists = $wpdb->get_var( $wpdb->prepare( "SELECT COUNT(*) FROM $table_name WHERE name = %s", $name ) );
        
        if ( $exists ) {
            return 0;
        }
        
        // Insert category
        $wpdb->insert(
            $table_name,
            array( 'name' => $name ),
            array( '%s' )
        );
        
        return $wpdb->insert_id;
    }

    /**
     * Update an existing consultant category.
     *
     * @since    1.0.0
     * @param    int       $category_id    The category ID.
     * @param    string    $name           The new category name.
     * @return   bool                     True on success, false on failure.
     */
    public function update_consultant_category( $category_id, $name ) {
        global $wpdb;
        
        $table_name = $wpdb->prefix . 'scim_consultant_categories';
        
        // Update category
        $result = $wpdb->update(
            $table_name,
            array( 'name' => $name ),
            array( 'id' => $category_id ),
            array( '%s' ),
            array( '%d' )
        );
        
        if ( $result !== false ) {
            // Update consultants with this category
            $old_category = $wpdb->get_var( $wpdb->prepare( "SELECT name FROM $table_name WHERE id = %d", $category_id ) );
            
            if ( $old_category && $old_category !== $name ) {
                $consultants_table = $wpdb->prefix . 'scim_consultants';
                
                $wpdb->update(
                    $consultants_table,
                    array( 'category' => $name ),
                    array( 'category' => $old_category ),
                    array( '%s' ),
                    array( '%s' )
                );
            }
        }
        
        return $result !== false;
    }

    /**
     * Delete a consultant category.
     *
     * @since    1.0.0
     * @param    int       $category_id    The category ID.
     * @return   bool                     True on success, false on failure.
     */
    public function delete_consultant_category( $category_id ) {
        global $wpdb;
        
        $table_name = $wpdb->prefix . 'scim_consultant_categories';
        
        // Check if category is in use
        $category = $wpdb->get_row( $wpdb->prepare( "SELECT * FROM $table_name WHERE id = %d", $category_id ), ARRAY_A );
        
        if ( ! $category ) {
            return false;
        }
        
        $consultants_table = $wpdb->prefix . 'scim_consultants';
        $in_use = $wpdb->get_var( $wpdb->prepare( "SELECT COUNT(*) FROM $consultants_table WHERE category = %s", $category['name'] ) );
        
        if ( $in_use > 0 ) {
            return false;
        }
        
        // Delete category
        $result = $wpdb->delete(
            $table_name,
            array( 'id' => $category_id ),
            array( '%d' )
        );
        
        return $result !== false;
    }

    /**
     * Create the consultant categories table.
     *
     * @since    1.0.0
     */
    private function create_categories_table() {
        global $wpdb;
        
        $table_name = $wpdb->prefix . 'scim_consultant_categories';
        $charset_collate = $wpdb->get_charset_collate();
        
        $sql = "CREATE TABLE $table_name (
            id bigint(20) NOT NULL AUTO_INCREMENT,
            name varchar(50) NOT NULL,
            created_at datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
            PRIMARY KEY  (id),
            UNIQUE KEY name (name)
        ) $charset_collate;";
        
        require_once( ABSPATH . 'wp-admin/includes/upgrade.php' );
        dbDelta( $sql );
        
        // Add default categories
        $default_categories = array( 'Marketing', 'Development', 'Design', 'Strategy', 'Finance' );
        
        foreach ( $default_categories as $category ) {
            $wpdb->insert(
                $table_name,
                array( 'name' => $category ),
                array( '%s' )
            );
        }
    }

    /**
     * Create the consultants table if it doesn't exist.
     *
     * @since    1.0.0
     */
    private function create_consultants_table() {
        global $wpdb;
        
        $charset_collate = $wpdb->get_charset_collate();
        $table_name = $wpdb->prefix . 'scim_consultants';
        
        $sql = "CREATE TABLE $table_name (
            id bigint(20) NOT NULL AUTO_INCREMENT,
            name varchar(100) NOT NULL,
            email varchar(255) DEFAULT '',
            phone varchar(50) DEFAULT '',
            category varchar(100) NOT NULL,
            bio text,
            experience text,
            availability text,
            profile_picture_url varchar(255) DEFAULT '',
            cover_picture_url varchar(255) DEFAULT '',
            cv_url varchar(255) DEFAULT '',
            cover_letter_url varchar(255) DEFAULT '',
            status varchar(20) NOT NULL DEFAULT 'active',
            created_at datetime NOT NULL,
            updated_at datetime NOT NULL,
            PRIMARY KEY  (id)
        ) $charset_collate;";
        
        require_once(ABSPATH . 'wp-admin/includes/upgrade.php');
        dbDelta($sql);
    }
    
    /**
     * Add sample consultants.
     *
     * @since    1.0.0
     */
    private function add_sample_consultants() {
        global $wpdb;
        
        $table_name = $wpdb->prefix . 'scim_consultants';
        
        // Check if table has data
        $count = $wpdb->get_var( "SELECT COUNT(*) FROM $table_name" );
        
        if ( $count > 0 ) {
            return; // Table already has data
        }
        
        error_log("Adding sample consultants");
        
        // Sample data
        $sample_consultants = array(
            array(
                'name' => 'John Smith',
                'category' => 'IT',
                'bio' => 'Experienced IT consultant with over 10 years of experience in system administration and cloud solutions.',
                'availability' => json_encode(array(
                    date('Y-m-d', strtotime('+1 day')) => true,
                    date('Y-m-d', strtotime('+2 day')) => true,
                    date('Y-m-d', strtotime('+3 day')) => true,
                ))
            ),
            array(
                'name' => 'Jane Doe',
                'category' => 'Design',
                'bio' => 'Creative designer with a passion for user experience and interface design.',
                'availability' => json_encode(array(
                    date('Y-m-d', strtotime('+2 day')) => true,
                    date('Y-m-d', strtotime('+3 day')) => true,
                    date('Y-m-d', strtotime('+4 day')) => true,
                ))
            ),
            array(
                'name' => 'Mike Johnson',
                'category' => 'Marketing',
                'bio' => 'Marketing specialist with focus on digital campaigns and social media strategy.',
                'availability' => json_encode(array(
                    date('Y-m-d', strtotime('+1 day')) => true,
                    date('Y-m-d', strtotime('+3 day')) => true,
                    date('Y-m-d', strtotime('+5 day')) => true,
                ))
            ),
            array(
                'name' => 'Sarah Williams',
                'category' => 'Development',
                'bio' => 'Full-stack developer specializing in WordPress and WooCommerce solutions.',
                'availability' => json_encode(array(
                    date('Y-m-d', strtotime('+2 day')) => true,
                    date('Y-m-d', strtotime('+4 day')) => true,
                    date('Y-m-d', strtotime('+6 day')) => true,
                ))
            ),
        );
        
        foreach ( $sample_consultants as $consultant ) {
            $wpdb->insert(
                $table_name,
                $consultant,
                array('%s', '%s', '%s', '%s')
            );
        }
    }

    /**
     * Handle file uploads for consultant fields.
     *
     * @since    1.1.0
     * @param    string   $file_key       The key in the $_FILES array (e.g., 'profile_picture').
     * @param    int      $consultant_id  The ID of the consultant (used for naming/organization).
     * @return   string|false             The URL of the uploaded file, or false on failure.
     */
    private function handle_file_upload( $file_key, $consultant_id = 0 ) {
        if ( ! isset( $_FILES[$file_key] ) || empty( $_FILES[$file_key]['name'] ) || $_FILES[$file_key]['error'] !== UPLOAD_ERR_OK ) {
            return false; // No file uploaded or error occurred
        }

        // Required for wp_handle_upload()
        require_once( ABSPATH . 'wp-admin/includes/file.php' );
        require_once( ABSPATH . 'wp-admin/includes/image.php' ); // For image uploads
        require_once( ABSPATH . 'wp-admin/includes/media.php' ); // For media_handle_upload()

        $upload_overrides = array( 'test_form' => false );

        // Define allowed file types
        $allowed_mime_types = array(
            // Images
            'jpg|jpeg|jpe' => 'image/jpeg',
            'png' => 'image/png',
            'gif' => 'image/gif',
            'webp' => 'image/webp',
            // Documents (for CV/Cover Letter)
            'pdf' => 'application/pdf',
            'doc' => 'application/msword',
            'docx' => 'application/vnd.openxmlformats-officedocument.wordprocessingml.document',
            'odt' => 'application/vnd.oasis.opendocument.text',
        );

        // Adjust allowed types based on the file key
        if ( $file_key === 'profile_picture' || $file_key === 'cover_picture' ) {
             // Only allow images
            $allowed_mime_types = array_intersect_key( $allowed_mime_types, array_flip( ['jpg|jpeg|jpe', 'png', 'gif', 'webp'] ) );
        } else if ( $file_key === 'cv' || $file_key === 'cover_letter' ) {
            // Only allow documents
            $allowed_mime_types = array_intersect_key( $allowed_mime_types, array_flip( ['pdf', 'doc', 'docx', 'odt'] ) );
        }

        $upload_overrides['mimes'] = $allowed_mime_types;

        // Use media_handle_upload() to add the file to the media library
        // The second argument (0) indicates no post ID association
        $attachment_id = media_handle_upload( $file_key, 0, array(), $upload_overrides );

        if ( is_wp_error( $attachment_id ) ) {
            error_log( 'SCIM File Upload Error (' . $file_key . '): ' . $attachment_id->get_error_message() );
            return false;
        } else {
            // Get the URL of the uploaded file
            $file_url = wp_get_attachment_url( $attachment_id );
            if ( $file_url ) {
                 // Optionally update post meta if needed, e.g., consultant ID
                 // update_post_meta($attachment_id, '_scim_consultant_id', $consultant_id);
                return $file_url;
            } else {
                error_log( 'SCIM File Upload Error: Could not get URL for attachment ID ' . $attachment_id );
                return false;
            }
        }
    }
} 