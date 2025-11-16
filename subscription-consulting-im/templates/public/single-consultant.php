<?php
/**
 * Single Consultant Detail template.
 *
 * @package    Subscription_Consulting_IM
 * @subpackage Subscription_Consulting_IM/templates/public
 * @since      1.1.0
 */

// Exit if accessed directly.
if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

// Get consultant ID from query var
$consultant_id = intval( get_query_var( 'scim_consultant_id' ) );

if ( ! $consultant_id ) {
    // Optional: Redirect or show error if ID is invalid
    wp_safe_redirect( home_url() ); // Redirect home for now
    exit;
}

// Get consultant data
$consultant_manager = new Subscription_Consulting_IM_Consultant_Manager();
$consultant = $consultant_manager->get_consultant( $consultant_id );

if ( ! $consultant ) {
    // Optional: Redirect or show error if consultant not found
    global $wp_query;
    $wp_query->set_404();
    status_header(404);
    nocache_headers();
    include( get_query_template( '404' ) );
    exit;
}

// Prepare data for display
$consultant_name = $consultant['name'] ?? 'N/A';
$consultant_email = $consultant['email'] ?? '';
$consultant_phone = $consultant['phone'] ?? '';
$consultant_category = $consultant['category'] ?? 'N/A';
$consultant_bio = !empty($consultant['bio']) ? wp_kses_post($consultant['bio']) : '';
$consultant_experience = !empty($consultant['experience']) ? wp_kses_post($consultant['experience']) : '';
$profile_picture_url = $consultant['profile_picture_url'] ?? '';
$cover_picture_url = $consultant['cover_picture_url'] ?? SCIM_PLUGIN_URL . 'assets/images/default-cover.jpg'; // Default cover
$cv_url = $consultant['cv_url'] ?? '';
$cover_letter_url = $consultant['cover_letter_url'] ?? '';

// Prepare availability dates as a simple array for JS .includes()
$availability_data = $consultant['availability'] ?? [];
$availability_dates_array = [];
if (is_array($availability_data)) {
    // If it's an associative array like ["YYYY-MM-DD" => true, ...], get the keys
    // If it's already a simple array ["YYYY-MM-DD", ...], this will effectively keep it as is.
    $availability_dates_array = array_keys($availability_data);
} elseif (is_string($availability_data)) {
    // Handle case where it might be a JSON string in the DB
    $decoded = json_decode($availability_data, true);
    if (is_array($decoded)) {
         $availability_dates_array = array_keys($decoded);
    }
}
$availability_json = json_encode(array_values($availability_dates_array)); // Ensure it's a zero-indexed array

// Get booked dates for this consultant
$consulting_days_manager = new Subscription_Consulting_IM_Consulting_Days_Manager();
$booked_days_raw = $consulting_days_manager->get_consulting_days(['consultant_id' => $consultant_id, 'status' => 'scheduled']);
$booked_dates = array();
foreach ($booked_days_raw as $day) {
    $booked_dates[] = $day['date']; // Expecting YYYY-MM-DD format
}
$booked_dates_json = json_encode($booked_dates);

// Get similar consultants
$similar_consultants_args = array(
    'category' => $consultant_category,
    'limit' => 4, // Show up to 4 similar consultants
    'exclude_ids' => array($consultant_id) // Exclude the current one
);
$similar_consultants = $consultant_manager->get_consultants( $similar_consultants_args );

// Check user login status and subscription for booking button
$user_id = get_current_user_id();
$can_book = false;
$days_left = 0;
if ($user_id) {
    $subscription_manager = new Subscription_Consulting_IM_Subscription_Manager();
    $active_subscription = $subscription_manager->get_user_active_subscription($user_id);
    if ($active_subscription) {
        $days_left = $subscription_manager->get_remaining_consulting_days($user_id);
        if ($days_left > 0) {
            $can_book = true;
        }
    }
}

// Include WordPress header
get_header();
?>

<div id="primary" class="content-area">
    <main id="main" class="site-main scim-consultant-detail-page" role="main">

        <article id="post-<?php echo $consultant_id; ?>" class="scim-consultant">

            <header class="scim-consultant-header" style="background-image: url('<?php echo esc_url( $cover_picture_url ); ?>');">
                <div class="scim-header-overlay">
                    <?php if ( $profile_picture_url ) : ?>
                        <img src="<?php echo esc_url( $profile_picture_url ); ?>" alt="<?php echo esc_attr( $consultant_name ); ?>" class="scim-profile-picture">
                    <?php endif; ?>
                    <h1 class="scim-consultant-name"><?php echo esc_html( $consultant_name ); ?></h1>
                    <span class="scim-consultant-category"><?php echo esc_html( $consultant_category ); ?></span>
                </div>
            </header>

            <div class="scim-consultant-content-wrap">
                <div class="scim-consultant-main-content">
                    <?php if ( $consultant_bio ) : ?>
                        <section class="scim-section scim-bio">
                            <h2><?php esc_html_e( 'About Me', 'subscription-consulting-im' ); ?></h2>
                            <div class="scim-section-content">
                                <?php echo $consultant_bio; // WPCS: XSS ok. Already sanitized. ?>
                            </div>
                        </section>
                    <?php endif; ?>

                    <?php if ( $consultant_experience ) : ?>
                        <section class="scim-section scim-experience">
                            <h2><?php esc_html_e( 'Experience', 'subscription-consulting-im' ); ?></h2>
                            <div class="scim-section-content">
                                <?php echo $consultant_experience; // WPCS: XSS ok. Already sanitized. ?>
                            </div>
                        </section>
                    <?php endif; ?>

                    <section class="scim-section scim-booking-calendar">
                        <h2><?php esc_html_e( 'Booking Availability', 'subscription-consulting-im' ); ?></h2>
                        <div class="scim-section-content">
                            <div id="scim-detail-calendar">
                                <div class="calendar-controls">
                                    <button type="button" id="prev-month" class="button">&lt; <?php _e('Prev', 'subscription-consulting-im'); ?></button>
                                    <span id="current-month-display"><?php echo date('F Y'); ?></span>
                                    <button type="button" id="next-month" class="button"><?php _e('Next', 'subscription-consulting-im'); ?> &gt;</button>
                                </div>
                                <div id="calendar-grid"></div>
                                <div class="calendar-legend">
                                    <span class="legend-item available"><?php esc_html_e('Available', 'subscription-consulting-im'); ?></span>
                                    <span class="legend-item booked"><?php esc_html_e('Booked', 'subscription-consulting-im'); ?></span>
                                    <span class="legend-item past"><?php esc_html_e('Past/Unavailable', 'subscription-consulting-im'); ?></span>
                                </div>
                            </div>
                            <div id="scim-booking-area">
                                <?php if ($can_book): ?>
                                    <p><?php printf(esc_html__('You have %d consulting days left. Select an available date to book.', 'subscription-consulting-im'), $days_left); ?></p>
                                    <form id="scim-detail-booking-form" style="display: none;">
                                        <input type="hidden" name="consultant_id" value="<?php echo $consultant_id; ?>">
                                        <input type="hidden" name="booking_dates" id="scim-selected-dates" value="">
                                        <div class="scim-form-group">
                                            <label for="scim-booking-notes"><?php esc_html_e( 'Message (Optional)', 'subscription-consulting-im' ); ?></label>
                                            <textarea name="booking_message" id="scim-booking-notes" rows="3"></textarea>
                                        </div>
                                        <p id="scim-booking-confirmation-message"></p>
                                        <button type="submit" class="button button-primary"><?php esc_html_e( 'Book Selected Date(s)', 'subscription-consulting-im' ); ?></button>
                                        <div id="scim-booking-response"></div>
                                    </form>
                                <?php elseif ($user_id): ?>
                                    <p><?php esc_html_e('You need an active subscription with available days to book.', 'subscription-consulting-im'); ?>
                                    <a href="<?php echo esc_url(home_url('/my-account/subscriptions/')); ?>" class="button"><?php esc_html_e('View Subscriptions', 'subscription-consulting-im'); ?></a></p>
                                <?php else: ?>
                                     <p><?php esc_html_e('Please log in and ensure you have an active subscription to book.', 'subscription-consulting-im'); ?>
                                     <a href="<?php echo esc_url(wp_login_url(get_permalink())); ?>" class="button"><?php esc_html_e('Log In', 'subscription-consulting-im'); ?></a></p>
                                <?php endif; ?>
                            </div>
                        </div>
                    </section>

                </div><!-- .scim-consultant-main-content -->

                <aside class="scim-consultant-sidebar">
                    <div class="scim-sidebar-widget scim-contact-info">
                        <h3><?php esc_html_e( 'Contact Information', 'subscription-consulting-im' ); ?></h3>
                        <ul>
                            <?php if ( $consultant_email ) : ?>
                                <li><span class="dashicons dashicons-email-alt"></span> <?php echo esc_html( $consultant_email ); ?></li>
                            <?php endif; ?>
                            <?php if ( $consultant_phone ) : ?>
                                <li><span class="dashicons dashicons-phone"></span> <?php echo esc_html( $consultant_phone ); ?></li>
                            <?php endif; ?>
                        </ul>
                    </div>

                    <?php if ( $cv_url || $cover_letter_url ) : ?>
                        <div class="scim-sidebar-widget scim-documents">
                            <h3><?php esc_html_e( 'Documents', 'subscription-consulting-im' ); ?></h3>
                            <ul>
                                <?php if ( $cv_url ) : ?>
                                    <li><a href="<?php echo esc_url( $cv_url ); ?>" target="_blank"><span class="dashicons dashicons-media-document"></span> <?php esc_html_e( 'View CV', 'subscription-consulting-im' ); ?></a></li>
                                <?php endif; ?>
                                <?php if ( $cover_letter_url ) : ?>
                                    <li><a href="<?php echo esc_url( $cover_letter_url ); ?>" target="_blank"><span class="dashicons dashicons-media-text"></span> <?php esc_html_e( 'View Cover Letter', 'subscription-consulting-im' ); ?></a></li>
                                <?php endif; ?>
                            </ul>
                        </div>
                    <?php endif; ?>
                </aside><!-- .scim-consultant-sidebar -->
            </div><!-- .scim-consultant-content-wrap -->

        </article><!-- #post-## -->

        <?php if ( ! empty( $similar_consultants ) ) : ?>
            <section class="scim-similar-consultants">
                <h2><?php esc_html_e( 'Similar Consultants', 'subscription-consulting-im' ); ?></h2>
                <div class="scim-consultants-grid">
                    <?php foreach ( $similar_consultants as $similar ) : 
                        $similar_profile_pic = $similar['profile_picture_url'] ?? '';
                        // Generate URL using the rewrite rule structure
                        $similar_url = home_url( '/consultant/' . $similar['id'] . '/' . sanitize_title( $similar['name'] ) . '/' );
                    ?>
                        <div class="scim-consultant-card">
                            <a href="<?php echo esc_url( $similar_url ); ?>" class="scim-card-link-wrap">
                                <?php if ( $similar_profile_pic ) : ?>
                                    <img src="<?php echo esc_url( $similar_profile_pic ); ?>" alt="<?php echo esc_attr( $similar['name'] ); ?>" class="scim-card-profile-pic">
                                <?php endif; ?>
                                <div class="scim-card-content">
                                    <h3><?php echo esc_html( $similar['name'] ); ?></h3>
                                    <span class="scim-category-tag"><?php echo esc_html( $similar['category'] ); ?></span>
                                    <?php if ( ! empty( $similar['bio'] ) ) : ?>
                                        <p><?php echo wp_trim_words( wp_kses_post( $similar['bio'] ), 15, '...' ); ?></p>
                                    <?php endif; ?>
                                </div>
                            </a>
                        </div>
                    <?php endforeach; ?>
                </div>
            </section>
        <?php endif; ?>

    </main><!-- #main -->
</div><!-- #primary -->

<script type="text/javascript">
    // Pass PHP data to JavaScript
    var scimConsultantData = {
        consultantId: <?php echo json_encode($consultant_id); ?>,
        availability: <?php echo $availability_json; ?>, // Already JSON encoded
        bookedDates: <?php echo $booked_dates_json; ?>,   // Already JSON encoded
        ajaxUrl: '<?php echo esc_url(admin_url('admin-ajax.php')); ?>',
        nonce: '<?php echo wp_create_nonce('scim_public_nonce'); ?>',
        i18n: {
            monthNames: ['January', 'February', 'March', 'April', 'May', 'June', 'July', 'August', 'September', 'October', 'November', 'December'],
            confirmBooking: '<?php esc_attr_e( "Book consultation for", "subscription-consulting-im" ); ?>',
            bookingSuccess: '<?php esc_attr_e( "Booking successful!", "subscription-consulting-im" ); ?>',
            bookingError: '<?php esc_attr_e( "Booking failed. Please try again.", "subscription-consulting-im" ); ?>',
            processing: '<?php esc_attr_e( "Processing...", "subscription-consulting-im" ); ?>'
        }
    };
</script>

<?php
// Include WordPress footer
get_footer();
?> 