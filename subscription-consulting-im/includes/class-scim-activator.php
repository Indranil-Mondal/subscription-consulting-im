<?php
/**
 * Fired during plugin activation.
 *
 * @link       https://example.com
 * @since      1.0.0
 *
 * @package    Subscription_Consulting_IM
 * @subpackage Subscription_Consulting_IM/includes
 */

/**
 * Fired during plugin activation.
 *
 * This class defines all code necessary to run during the plugin's activation.
 *
 * @since      1.0.0
 * @package    Subscription_Consulting_IM
 * @subpackage Subscription_Consulting_IM/includes
 * @author     Your Name <email@example.com>
 */
class Subscription_Consulting_IM_Activator {

    /**
     * Create the necessary database tables for the plugin.
     *
     * @since    1.0.0
     */
    public static function activate() {
        global $wpdb;
        
        $charset_collate = $wpdb->get_charset_collate();
        
        // Get current database version
        $current_db_version = get_option('scim_db_version', '0');
        
        // If this is a new installation or update
        if (version_compare($current_db_version, SCIM_DB_VERSION, '<')) {
            // Define table names with WordPress prefix
            $subscriptions_table = $wpdb->prefix . 'scim_subscriptions';
            $subscription_plans_table = $wpdb->prefix . 'scim_subscription_plans';
            $consultants_table = $wpdb->prefix . 'scim_consultants';
            $consulting_days_table = $wpdb->prefix . 'scim_consulting_days';
            $consultant_categories_table = $wpdb->prefix . 'scim_consultant_categories';
            
            // Include WordPress database upgrade functions
            require_once(ABSPATH . 'wp-admin/includes/upgrade.php');
            
            // Create or update the tables
            dbDelta(self::get_tables_sql($charset_collate));
            
            // If this is a new installation
            if ($current_db_version === '0') {
                // Add default data
                self::add_default_subscription_plans();
                self::add_default_consultant_categories();
            } else {
                // This is an update
                self::update_database($current_db_version);
            }
            
            // Update database version
            update_option('scim_db_version', SCIM_DB_VERSION);
        }
    }

    /**
     * Get SQL for creating all tables
     */
    private static function get_tables_sql($charset_collate) {
        global $wpdb;
        
        $subscriptions_table = $wpdb->prefix . 'scim_subscriptions';
        $subscription_plans_table = $wpdb->prefix . 'scim_subscription_plans';
        $consultants_table = $wpdb->prefix . 'scim_consultants';
        $consulting_days_table = $wpdb->prefix . 'scim_consulting_days';
        $consultant_categories_table = $wpdb->prefix . 'scim_consultant_categories';

        $sql = array();
        
        // SQL for creating subscriptions table
        $sql[] = "CREATE TABLE $subscriptions_table (
            id bigint(20) NOT NULL AUTO_INCREMENT,
            user_id bigint(20) NOT NULL,
            plan_id bigint(20) NOT NULL,
            start_date datetime NOT NULL,
            end_date datetime NOT NULL,
            status varchar(20) NOT NULL,
            consultation_days int(11) NOT NULL DEFAULT 0,
            payment_id bigint(20) DEFAULT NULL,
            created_at datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
            updated_at datetime NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
            PRIMARY KEY  (id),
            KEY user_id (user_id),
            KEY plan_id (plan_id)
        ) $charset_collate;";
        
        // SQL for creating subscription plans table
        $sql[] = "CREATE TABLE $subscription_plans_table (
            id bigint(20) NOT NULL AUTO_INCREMENT,
            name varchar(100) NOT NULL,
            description text,
            price decimal(10,2) NOT NULL,
            period_months int(11) NOT NULL DEFAULT 1,
            days_per_month int(11) NOT NULL,
            status varchar(20) NOT NULL DEFAULT 'active',
            created_at datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
            updated_at datetime NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
            PRIMARY KEY  (id)
        ) $charset_collate;";
        
        // SQL for creating consultants table
        $sql[] = "CREATE TABLE $consultants_table (
            id bigint(20) NOT NULL AUTO_INCREMENT,
            name varchar(100) NOT NULL,
            email varchar(100) DEFAULT '' NOT NULL,
            phone varchar(20) DEFAULT '' NOT NULL,
            category varchar(50) NOT NULL,
            bio text,
            experience text,
            availability text,
            profile_picture_url varchar(255) DEFAULT '',
            cover_picture_url varchar(255) DEFAULT '',
            cv_url varchar(255) DEFAULT '',
            cover_letter_url varchar(255) DEFAULT '',
            created_at datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
            updated_at datetime NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
            PRIMARY KEY  (id),
            KEY category (category)
        ) $charset_collate;";
        
        // SQL for creating consulting days table
        $sql[] = "CREATE TABLE $consulting_days_table (
            id bigint(20) NOT NULL AUTO_INCREMENT,
            user_id bigint(20) NOT NULL,
            subscription_id bigint(20) NOT NULL,
            consultant_id bigint(20) NOT NULL,
            date date NOT NULL,
            hours_used decimal(5,2) NOT NULL DEFAULT 0,
            status varchar(20) NOT NULL,
            notes text,
            created_at datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
            updated_at datetime NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
            PRIMARY KEY  (id),
            KEY user_id (user_id),
            KEY subscription_id (subscription_id),
            KEY consultant_id (consultant_id)
        ) $charset_collate;";
        
        // SQL for creating consultant categories table
        $sql[] = "CREATE TABLE $consultant_categories_table (
            id bigint(20) NOT NULL AUTO_INCREMENT,
            name varchar(50) NOT NULL,
            created_at datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
            PRIMARY KEY  (id),
            UNIQUE KEY name (name)
        ) $charset_collate;";
        
        return implode("\n\n", $sql);
    }

    /**
     * Handle database updates
     */
    private static function update_database($from_version) {
        global $wpdb;
        
        // Version-specific updates
        if (version_compare($from_version, '1.0.1', '<')) {
            // Example: Update from pre-1.0.1 to add consultation_days column
            $subscriptions_table = $wpdb->prefix . 'scim_subscriptions';
            $wpdb->query("ALTER TABLE $subscriptions_table ADD COLUMN consultation_days int(11) NOT NULL DEFAULT 0");
        }
        
        // Add more version-specific updates here
    }
    
    /**
     * Add default subscription plans.
     *
     * @since    1.0.0
     */
    private static function add_default_subscription_plans() {
        global $wpdb;
        
        $table_name = $wpdb->prefix . 'scim_subscription_plans';
        
        // Check if plans already exist
        $count = $wpdb->get_var( "SELECT COUNT(*) FROM $table_name" );
        
        if ( $count == 0 ) {
            // Insert default plans
            $wpdb->insert(
                $table_name,
                array(
                    'name' => 'Basic',
                    'description' => 'Basic subscription plan with 5 consulting days per month.',
                    'price' => 12500.00,
                    'period_months' => 1,
                    'days_per_month' => 5,
                    'status' => 'active',
                )
            );
            
            $wpdb->insert(
                $table_name,
                array(
                    'name' => 'Standard',
                    'description' => 'Standard subscription plan with 10 consulting days per month.',
                    'price' => 25000.00,
                    'period_months' => 1,
                    'days_per_month' => 10,
                    'status' => 'active',
                )
            );
            
            $wpdb->insert(
                $table_name,
                array(
                    'name' => 'Premium',
                    'description' => 'Premium subscription plan with 20 consulting days per month.',
                    'price' => 50000.00,
                    'period_months' => 1,
                    'days_per_month' => 20,
                    'status' => 'active',
                )
            );
        }
    }
    
    /**
     * Add default consultant categories.
     *
     * @since    1.0.0
     */
    private static function add_default_consultant_categories() {
        global $wpdb;
        
        $table_name = $wpdb->prefix . 'scim_consultant_categories';
        
        // Check if categories already exist
        $count = $wpdb->get_var( "SELECT COUNT(*) FROM $table_name" );
        
        if ( $count == 0 ) {
            // Insert default categories
            $default_categories = array(
                'Marketing',
                'Development',
                'Design',
                'Strategy',
                'Finance'
            );
            
            foreach ( $default_categories as $category ) {
                $wpdb->insert(
                    $table_name,
                    array( 'name' => $category ),
                    array( '%s' )
                );
            }
        }
    }

    /**
     * Create sample consulting days data
     *
     * @since    1.0.0
     */
    private static function create_sample_consulting_days() {
        global $wpdb;

        $table_name = $wpdb->prefix . 'scim_consulting_days';
        $consultants_table = $wpdb->prefix . 'scim_consultants';
        $subscription_table = $wpdb->prefix . 'scim_subscriptions';
        $subscription_plans_table = $wpdb->prefix . 'scim_subscription_plans';

        // Get sample consultants
        $consultants = $wpdb->get_results("SELECT * FROM $consultants_table LIMIT 5", ARRAY_A);

        // Only add sample data if we have consultants
        if (empty($consultants)) {
            return;
        }

        // Get admin users for sample data
        $admins = get_users(array('role' => 'administrator', 'fields' => array('ID')));
        if (empty($admins)) {
            return;
        }

        $admin_id = $admins[0]->ID;

        // Get active subscription for admin (or create one if none exists)
        $subscription = $wpdb->get_row($wpdb->prepare(
            "SELECT * FROM $subscription_table WHERE user_id = %d AND status = 'active'",
            $admin_id
        ), ARRAY_A);

        if (empty($subscription)) {
            // Get a subscription plan
            $plan = $wpdb->get_row("SELECT * FROM $subscription_plans_table LIMIT 1", ARRAY_A);

            if (!$plan) {
                return;
            }

            // Create a subscription for the admin user
            $wpdb->insert(
                $subscription_table,
                array(
                    'user_id' => $admin_id,
                    'plan_id' => $plan['id'],
                    'start_date' => current_time('mysql'),
                    'end_date' => date('Y-m-d H:i:s', strtotime('+1 year')),
                    'status' => 'active',
                    'created_at' => current_time('mysql'),
                    'updated_at' => current_time('mysql')
                ),
                array('%d', '%d', '%s', '%s', '%s', '%s', '%s')
            );

            $subscription_id = $wpdb->insert_id;
        } else {
            $subscription_id = $subscription['id'];
        }

        // Check if sample data already exists
        $count = $wpdb->get_var("SELECT COUNT(*) FROM $table_name");
        if ($count > 0) {
            return;
        }

        // Create sample consulting days for the past month
        $statuses = array('completed', 'scheduled', 'cancelled');
        $today = date('Y-m-d');
        $start_date = date('Y-m-d', strtotime('-30 days'));

        for ($i = 0; $i < 10; $i++) {
            $random_days = mt_rand(-28, 14); // Dates from past month to future 2 weeks
            $date = date('Y-m-d', strtotime("$start_date +$random_days days"));
            $status = $date < $today ? $statuses[mt_rand(0, 1)] : 'scheduled';
            
            // Use a random consultant
            $consultant = $consultants[mt_rand(0, count($consultants) - 1)];
            $hours_used = $status === 'completed' ? mt_rand(1, 4) : 0;
            
            $wpdb->insert(
                $table_name,
                array(
                    'user_id' => $admin_id,
                    'subscription_id' => $subscription_id,
                    'consultant_id' => $consultant['id'],
                    'date' => $date,
                    'hours_used' => $hours_used,
                    'status' => $status,
                    'notes' => 'Sample consulting day ' . ($i + 1),
                    'created_at' => current_time('mysql'),
                    'updated_at' => current_time('mysql')
                ),
                array('%d', '%d', '%d', '%s', '%f', '%s', '%s', '%s', '%s')
            );
        }
    }

    /**
     * Add sample consultants.
     *
     * @since    1.0.0
     */
    private static function add_sample_consultants() {
        global $wpdb;
        
        $table_name = $wpdb->prefix . 'scim_consultants';
        
        // Check if consultants already exist
        $count = $wpdb->get_var( "SELECT COUNT(*) FROM $table_name" );
        
        if ( $count > 0 ) {
            return;
        }
        
        // Sample availability JSON - available for the next 60 days
        $available_dates = array();
        $start_date = date('Y-m-d');
        
        for ( $i = 0; $i < 60; $i++ ) {
            $date = date( 'Y-m-d', strtotime( "$start_date +$i days" ) );
            // Only make every third day available
            if ( $i % 3 === 0 ) {
                $available_dates[$date] = true;
            }
        }
        
        $availability_json = wp_json_encode( $available_dates );
        
        // Sample consultants
        $consultants = array(
            array(
                'name' => 'John Smith',
                'email' => 'john@example.com',
                'phone' => '555-123-4567',
                'category' => 'Development',
                'bio' => 'John is a senior developer with over 10 years of experience in web development and software engineering.',
                'availability' => $availability_json,
                'status' => 'active'
            ),
            array(
                'name' => 'Jane Doe',
                'email' => 'jane@example.com',
                'phone' => '555-987-6543',
                'category' => 'Design',
                'bio' => 'Jane is a UX/UI designer specializing in user-centered design with a focus on accessibility.',
                'availability' => $availability_json,
                'status' => 'active'
            ),
            array(
                'name' => 'David Johnson',
                'email' => 'david@example.com',
                'phone' => '555-555-5555',
                'category' => 'Strategy',
                'bio' => 'David is a business strategy consultant with expertise in growth and market expansion.',
                'availability' => $availability_json,
                'status' => 'active'
            ),
            array(
                'name' => 'Sarah Williams',
                'email' => 'sarah@example.com',
                'phone' => '555-111-2222',
                'category' => 'Finance',
                'bio' => 'Sarah is a financial consultant specializing in budget planning and financial analysis.',
                'availability' => $availability_json,
                'status' => 'active'
            )
        );
        
        foreach ( $consultants as $consultant ) {
            $wpdb->insert(
                $table_name,
                array(
                    'name' => $consultant['name'],
                    'email' => $consultant['email'],
                    'phone' => $consultant['phone'],
                    'category' => $consultant['category'],
                    'bio' => $consultant['bio'],
                    'availability' => $consultant['availability'],
                    'status' => $consultant['status'],
                    'created_at' => current_time( 'mysql' ),
                    'updated_at' => current_time( 'mysql' )
                ),
                array( '%s', '%s', '%s', '%s', '%s', '%s', '%s', '%s', '%s' )
            );
        }
    }

    /**
     * Helper function to create consultant data
     */
    private static function create_consultant_data($name, $email, $phone, $profile_picture_url, $cover_picture_url, $experience, $cv_url, $cover_letter_url, $category, $bio, $availability) {
        $data = array(
            'name' => $name,
            'email' => $email,
            'phone' => $phone,
            'profile_picture_url' => $profile_picture_url,
            'cover_picture_url' => $cover_picture_url,
            'experience' => $experience,
            'cv_url' => $cv_url,
            'cover_letter_url' => $cover_letter_url,
            'category' => $category,
            'bio' => $bio,
            'availability' => $availability,
        );

        return $data;
    }
} 