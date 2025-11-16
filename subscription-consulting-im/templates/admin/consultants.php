<?php
/**
 * Admin Consultants template.
 *
 * @package    Subscription_Consulting_IM
 * @subpackage Subscription_Consulting_IM/templates/admin
 */

// Exit if accessed directly.
if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

// Get consultant manager
$consultant_manager = new Subscription_Consulting_IM_Consultant_Manager();

// Process actions
$message = '';
if ( isset( $_GET['message'] ) ) {
    switch ( $_GET['message'] ) {
        case '1':
            $message = __( 'Consultant added successfully.', 'subscription-consulting-im' );
            break;
        case '2':
            $message = __( 'Consultant updated successfully.', 'subscription-consulting-im' );
            break;
        case '3':
            $message = __( 'Consultant deleted successfully.', 'subscription-consulting-im' );
            break;
    }
}

// Get consultants
$consultants = $consultant_manager->get_consultants();

// Get categories
$categories = array();
$db_categories = $consultant_manager->get_all_consultant_categories();
if ( ! empty( $db_categories ) ) {
    foreach ( $db_categories as $cat ) {
        $categories[] = $cat['name'];
    }
} else {
    $categories = $consultant_manager->get_consultant_categories();
}
?>

<div class="wrap">
    <h1 class="wp-heading-inline"><?php esc_html_e( 'Consultants', 'subscription-consulting-im' ); ?></h1>
    <a href="<?php echo esc_url( admin_url( 'admin.php?page=scim-consultants&action=add' ) ); ?>" class="page-title-action"><?php esc_html_e( 'Add New', 'subscription-consulting-im' ); ?></a>
    <hr class="wp-header-end">
    
    <?php if ( ! empty( $message ) ) : ?>
        <div class="notice notice-success is-dismissible">
            <p><?php echo esc_html( $message ); ?></p>
        </div>
    <?php endif; ?>
    
    <?php if ( isset( $_GET['action'] ) && ( $_GET['action'] === 'add' || $_GET['action'] === 'edit' ) ) : 
        // Add/Edit form
        $consultant = array(
            'id' => 0,
            'name' => '',
            'category' => '',
            'bio' => '',
            'availability' => '',
        );
        
        if ( $_GET['action'] === 'edit' && isset( $_GET['id'] ) ) {
            $consultant_id = intval( $_GET['id'] );
            $loaded_consultant = $consultant_manager->get_consultant( $consultant_id );
            if ( $loaded_consultant ) {
                $consultant = $loaded_consultant;
            }
        } else {
            $consultant_id = 0;
        }
        
        // Ensure availability is properly formatted JSON
        $availability_json = isset($consultant['availability']) ? $consultant['availability'] : '{}';
        
        // Debug output to console
        echo '<script type="text/javascript">';
        echo 'console.log("Raw availability JSON:", ' . json_encode($availability_json) . ');';
        echo '</script>';
        
        // Properly parse availability data
        $parsed_availability = '{}';
        if (!empty($availability_json)) {
            if (is_string($availability_json)) {
                // Clean up potential issues
                $sanitized_json = stripslashes($availability_json);
                
                // Remove outer quotes if they exist
                if (strlen($sanitized_json) > 1 && $sanitized_json[0] === '"' && $sanitized_json[strlen($sanitized_json) - 1] === '"') {
                    $sanitized_json = substr($sanitized_json, 1, -1);
                }
                
                // Try to parse JSON
                $decoded = json_decode($sanitized_json, true);
                if (json_last_error() === JSON_ERROR_NONE) {
                    $parsed_availability = $sanitized_json;
                } else {
                    echo '<script type="text/javascript">';
                    echo 'console.error("Error parsing availability JSON:", "' . addslashes(json_last_error_msg()) . '");';
                    echo '</script>';
                    $parsed_availability = '{}';
                }
            } else {
                $parsed_availability = wp_json_encode($availability_json);
            }
        }
    ?>
        <h2><?php echo $_GET['action'] === 'add' ? esc_html__( 'Add Consultant', 'subscription-consulting-im' ) : esc_html__( 'Edit Consultant', 'subscription-consulting-im' ); ?></h2>
        
        <form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
            <?php wp_nonce_field( 'scim_consultant_action', 'scim_consultant_nonce' ); ?>
            <input type="hidden" name="action" value="<?php echo $_GET['action'] === 'add' ? 'scim_add_consultant' : 'scim_update_consultant'; ?>">
            <?php if ( $_GET['action'] === 'edit' ) : ?>
                <input type="hidden" name="consultant_id" value="<?php echo esc_attr( $consultant['id'] ); ?>">
            <?php endif; ?>
            
            <table class="form-table">
                <tr>
                    <th scope="row"><label for="name"><?php esc_html_e( 'Name', 'subscription-consulting-im' ); ?></label></th>
                    <td>
                        <input type="text" name="name" id="name" class="regular-text" value="<?php echo esc_attr( $consultant['name'] ); ?>" required>
                    </td>
                </tr>
                <tr>
                    <th scope="row"><label for="email"><?php esc_html_e( 'Email', 'subscription-consulting-im' ); ?></label></th>
                    <td>
                        <input type="email" name="email" id="email" class="regular-text" value="<?php echo esc_attr( $consultant['email'] ?? '' ); ?>">
                    </td>
                </tr>
                <tr>
                    <th scope="row"><label for="phone"><?php esc_html_e( 'Phone', 'subscription-consulting-im' ); ?></label></th>
                    <td>
                        <input type="tel" name="phone" id="phone" class="regular-text" value="<?php echo esc_attr( $consultant['phone'] ?? '' ); ?>">
                    </td>
                </tr>
                <tr>
                    <th scope="row"><label for="category"><?php esc_html_e( 'Category', 'subscription-consulting-im' ); ?></label></th>
                    <td>
                        <select name="category" id="category" class="regular-text">
                            <?php if ( ! empty( $categories ) ) : ?>
                                <?php foreach ( $categories as $cat ) : ?>
                                    <option value="<?php echo esc_attr( $cat ); ?>" <?php selected( $consultant['category'], $cat ); ?>><?php echo esc_html( $cat ); ?></option>
                                <?php endforeach; ?>
                            <?php endif; ?>
                            <option value="new"><?php esc_html_e( '-- Add New Category --', 'subscription-consulting-im' ); ?></option>
                        </select>
                        <div id="new-category-container" style="display: none; margin-top: 10px;">
                            <input type="text" name="new_category" id="new_category" class="regular-text" placeholder="<?php esc_attr_e( 'Enter new category name', 'subscription-consulting-im' ); ?>">
                        </div>
                        <script>
                            jQuery(document).ready(function($) {
                                $('#category').change(function() {
                                    if ($(this).val() === 'new') {
                                        $('#new-category-container').show();
                                        $('#new_category').focus();
                                    } else {
                                        $('#new-category-container').hide();
                                    }
                                });
                            });
                        </script>
                    </td>
                </tr>
                <tr>
                    <th scope="row"><label for="bio"><?php esc_html_e( 'Bio', 'subscription-consulting-im' ); ?></label></th>
                    <td>
                        <textarea name="bio" id="bio" class="large-text" rows="5"><?php echo esc_textarea( $consultant['bio'] ); ?></textarea>
                    </td>
                </tr>
                <tr>
                    <th scope="row"><label for="experience"><?php esc_html_e( 'Experience', 'subscription-consulting-im' ); ?></label></th>
                    <td>
                        <textarea name="experience" id="experience" class="large-text" rows="5"><?php echo esc_textarea( $consultant['experience'] ?? '' ); ?></textarea>
                    </td>
                </tr>
                <tr>
                    <th scope="row"><label for="profile_picture"><?php esc_html_e( 'Profile Picture', 'subscription-consulting-im' ); ?></label></th>
                    <td>
                        <input type="hidden" name="profile_picture_url" id="profile_picture_url" value="<?php echo esc_attr( $consultant['profile_picture_url'] ?? '' ); ?>">
                        <img id="profile_picture_preview" src="<?php echo esc_attr( $consultant['profile_picture_url'] ?? '' ); ?>" style="max-width: 100px; height: auto; display: <?php echo empty($consultant['profile_picture_url']) ? 'none' : 'block'; ?>;">
                        <button type="button" class="button scim-upload-button" data-target-id="profile_picture_url" data-preview-id="profile_picture_preview"><?php esc_html_e( 'Upload/Select Image', 'subscription-consulting-im' ); ?></button>
                        <button type="button" class="button scim-remove-button" data-target-id="profile_picture_url" data-preview-id="profile_picture_preview" style="display: <?php echo empty($consultant['profile_picture_url']) ? 'none' : 'inline-block'; ?>;"><?php esc_html_e( 'Remove Image', 'subscription-consulting-im' ); ?></button>
                    </td>
                </tr>
                <tr>
                    <th scope="row"><label for="cover_picture"><?php esc_html_e( 'Cover Picture', 'subscription-consulting-im' ); ?></label></th>
                    <td>
                        <input type="hidden" name="cover_picture_url" id="cover_picture_url" value="<?php echo esc_attr( $consultant['cover_picture_url'] ?? '' ); ?>">
                        <img id="cover_picture_preview" src="<?php echo esc_attr( $consultant['cover_picture_url'] ?? '' ); ?>" style="max-width: 200px; height: auto; display: <?php echo empty($consultant['cover_picture_url']) ? 'none' : 'block'; ?>;">
                        <button type="button" class="button scim-upload-button" data-target-id="cover_picture_url" data-preview-id="cover_picture_preview"><?php esc_html_e( 'Upload/Select Image', 'subscription-consulting-im' ); ?></button>
                        <button type="button" class="button scim-remove-button" data-target-id="cover_picture_url" data-preview-id="cover_picture_preview" style="display: <?php echo empty($consultant['cover_picture_url']) ? 'none' : 'inline-block'; ?>;"><?php esc_html_e( 'Remove Image', 'subscription-consulting-im' ); ?></button>
                    </td>
                </tr>
                <tr>
                    <th scope="row"><label for="cv"><?php esc_html_e( 'CV (PDF, DOC, DOCX)', 'subscription-consulting-im' ); ?></label></th>
                    <td>
                        <input type="hidden" name="cv_url" id="cv_url" value="<?php echo esc_attr( $consultant['cv_url'] ?? '' ); ?>">
                        <span id="cv_filename"><?php echo basename($consultant['cv_url'] ?? ''); ?></span>
                        <button type="button" class="button scim-upload-button" data-target-id="cv_url" data-target-filename="cv_filename" data-type="document"><?php esc_html_e( 'Upload/Select File', 'subscription-consulting-im' ); ?></button>
                        <button type="button" class="button scim-remove-button" data-target-id="cv_url" data-target-filename="cv_filename" style="display: <?php echo empty($consultant['cv_url']) ? 'none' : 'inline-block'; ?>;"><?php esc_html_e( 'Remove File', 'subscription-consulting-im' ); ?></button>
                    </td>
                </tr>
                <tr>
                    <th scope="row"><label for="cover_letter"><?php esc_html_e( 'Cover Letter (PDF, DOC, DOCX)', 'subscription-consulting-im' ); ?></label></th>
                    <td>
                        <input type="hidden" name="cover_letter_url" id="cover_letter_url" value="<?php echo esc_attr( $consultant['cover_letter_url'] ?? '' ); ?>">
                        <span id="cover_letter_filename"><?php echo basename($consultant['cover_letter_url'] ?? ''); ?></span>
                        <button type="button" class="button scim-upload-button" data-target-id="cover_letter_url" data-target-filename="cover_letter_filename" data-type="document"><?php esc_html_e( 'Upload/Select File', 'subscription-consulting-im' ); ?></button>
                        <button type="button" class="button scim-remove-button" data-target-id="cover_letter_url" data-target-filename="cover_letter_filename" style="display: <?php echo empty($consultant['cover_letter_url']) ? 'none' : 'inline-block'; ?>;"><?php esc_html_e( 'Remove File', 'subscription-consulting-im' ); ?></button>
                    </td>
                </tr>
                <tr>
                    <th><label for="availability"><?php _e('Availability', 'subscription-consulting-im'); ?></label></th>
                    <td>
                        <?php 
                        // Get availability data and ensure it's valid JSON
                        $availability = isset($consultant['availability']) ? $consultant['availability'] : '{}';
                        $parsed_availability = '{}';
                        
                        // Debug output
                        echo "<!-- Raw availability JSON: " . esc_html($availability) . " -->\n";
                        
                        try {
                            // Handle different types of input
                            if (is_array($availability)) {
                                // Already an array, just encode it
                                $parsed_availability = json_encode($availability);
                            } else if (is_string($availability)) {
                                // Remove slashes if present
                                if (strpos($availability, '\\') !== false) {
                                    $availability = stripslashes($availability);
                                }
                                
                                // Handle double-encoded JSON (JSON string stored as a string)
                                if (strlen($availability) > 1 && $availability[0] === '"' && $availability[strlen($availability) - 1] === '"') {
                                    $availability = substr($availability, 1, -1);
                                }
                                
                                // Parse JSON to ensure it's valid
                                $decoded = json_decode($availability, true);
                                
                                if (json_last_error() === JSON_ERROR_NONE && is_array($decoded)) {
                                    // Re-encode to ensure correct format
                                    $parsed_availability = json_encode($decoded);
                                } else {
                                    // Log the error
                                    error_log('Error parsing availability JSON: ' . json_last_error_msg() . ', Raw JSON: ' . $availability);
                                    // If not valid, use empty object
                                    $parsed_availability = '{}';
                                }
                            }
                        } catch (Exception $e) {
                            error_log('Exception parsing availability data: ' . $e->getMessage());
                            $parsed_availability = '{}';
                        }
                        
                        // Debug output
                        echo "<!-- Parsed availability data: " . esc_html($parsed_availability) . " -->\n";
                        ?>
                        <input type="hidden" name="availability" id="availability-data" value='<?php echo esc_attr($parsed_availability); ?>'>
                        
                        <div id="availability-calendar">
                            <div class="calendar-controls">
                                <button type="button" id="prev-month" class="button">&lt; <?php _e('Prev', 'subscription-consulting-im'); ?></button>
                                <span id="current-month-display"><?php echo date('F Y'); ?></span>
                                <button type="button" id="next-month" class="button"><?php _e('Next', 'subscription-consulting-im'); ?> &gt;</button>
                            </div>
                            <div id="calendar-grid"></div>
                        </div>
                        
                        <p class="description"><?php _e('Click on dates to mark them as available for consultations.', 'subscription-consulting-im'); ?></p>
                    </td>
                </tr>
            </table>
            
            <div class="scim-form-actions">
                <input type="submit" name="submit" id="submit" class="button button-primary" value="<?php echo $_GET['action'] === 'add' ? esc_attr__( 'Add Consultant', 'subscription-consulting-im' ) : esc_attr__( 'Update Consultant', 'subscription-consulting-im' ); ?>">
                <a href="<?php echo esc_url( admin_url( 'admin.php?page=scim-consultants' ) ); ?>" class="button"><?php esc_html_e( 'Cancel', 'subscription-consulting-im' ); ?></a>
            </div>
        </form>
        
        <script type="text/javascript">
        jQuery(document).ready(function($) {
            // Initialize calendar functionality
            const calendarGrid = $('#calendar-grid');
            const currentMonthDisplay = $('#current-month-display');
            const availabilityDataInput = $('#availability-data');
            
            // Parse availability data
            let availabilityData = {};
            try {
                console.log('Raw availability data:', availabilityDataInput.val());
                
                const rawData = availabilityDataInput.val();
                if (rawData && rawData.trim() !== '' && rawData.trim() !== '{}') {
                    // Handle potential string escaping issues
                    let cleanData = rawData;
                    
                    // If it starts and ends with quotes, remove them
                    if (cleanData.charAt(0) === '"' && cleanData.charAt(cleanData.length - 1) === '"') {
                        cleanData = cleanData.substring(1, cleanData.length - 1);
                    }
                    
                    // Replace escaped quotes
                    cleanData = cleanData.replace(/\\"/g, '"');
                    
                    console.log('Cleaned availability data:', cleanData);
                    availabilityData = JSON.parse(cleanData);
                }
                
                console.log('Parsed availability data:', availabilityData);
            } catch (e) {
                console.error('Error parsing availability data:', e);
                availabilityData = {};
            }
            
            // Current date tracking
            let currentDate = new Date();
            let currentMonth = currentDate.getMonth();
            let currentYear = currentDate.getFullYear();
            
            // Render initial calendar
            renderCalendar(currentMonth, currentYear);
            
            // Handle previous month button
            $('#prev-month').on('click', function(e) {
                e.preventDefault();
                currentMonth--;
                if (currentMonth < 0) {
                    currentMonth = 11;
                    currentYear--;
                }
                renderCalendar(currentMonth, currentYear);
            });
            
            // Handle next month button
            $('#next-month').on('click', function(e) {
                e.preventDefault();
                currentMonth++;
                if (currentMonth > 11) {
                    currentMonth = 0;
                    currentYear++;
                }
                renderCalendar(currentMonth, currentYear);
            });
            
            // Render calendar for given month/year
            function renderCalendar(month, year) {
                // Update month display
                const monthNames = ["January", "February", "March", "April", "May", "June",
                                   "July", "August", "September", "October", "November", "December"];
                currentMonthDisplay.text(monthNames[month] + ' ' + year);
                
                // Clear existing calendar
                calendarGrid.empty();
                
                // Create table structure
                const table = $('<table class="scim-calendar"></table>');
                const thead = $('<thead></thead>');
                const tbody = $('<tbody></tbody>');
                
                // Add day headers
                const dayRow = $('<tr></tr>');
                const dayNames = ["Sun", "Mon", "Tue", "Wed", "Thu", "Fri", "Sat"];
                for (let i = 0; i < 7; i++) {
                    dayRow.append(`<th>${dayNames[i]}</th>`);
                }
                thead.append(dayRow);
                
                // Get first day of month and number of days
                const firstDay = new Date(year, month, 1).getDay();
                const daysInMonth = new Date(year, month + 1, 0).getDate();
                
                // Build calendar grid
                let date = 1;
                for (let i = 0; i < 6; i++) {
                    // Create week row
                    const row = $('<tr></tr>');
                    
                    // Create day cells
                    for (let j = 0; j < 7; j++) {
                        if (i === 0 && j < firstDay) {
                            // Empty cells before first day
                            row.append('<td></td>');
                        } else if (date > daysInMonth) {
                            // Empty cells after last day
                            row.append('<td></td>');
                        } else {
                            // Format date for data attribute and checking availability
                            const dateStr = `${year}-${String(month + 1).padStart(2, '0')}-${String(date).padStart(2, '0')}`;
                            const today = new Date();
                            const isPast = new Date(year, month, date) < new Date(today.getFullYear(), today.getMonth(), today.getDate());
                            const isAvailable = availabilityData[dateStr] === true;
                            
                            // Create day cell with appropriate classes
                            const cell = $(`<td data-date="${dateStr}" class="${isAvailable ? 'available' : ''} ${isPast ? 'past' : ''}">${date}</td>`);
                            
                            // Disable past dates
                            if (!isPast) {
                                cell.on('click', function() {
                                    const dateAttr = $(this).data('date');
                                    // Toggle availability
                                    if ($(this).hasClass('available')) {
                                        $(this).removeClass('available');
                                        availabilityData[dateAttr] = false;
                                    } else {
                                        $(this).addClass('available');
                                        availabilityData[dateAttr] = true;
                                    }
                                    // Update hidden input
                                    availabilityDataInput.val(JSON.stringify(availabilityData));
                                });
                            }
                            
                            row.append(cell);
                            date++;
                        }
                    }
                    
                    tbody.append(row);
                    
                    // Stop creating rows if we've displayed all days
                    if (date > daysInMonth) {
                        break;
                    }
                }
                
                // Assemble and add table to grid
                table.append(thead).append(tbody);
                calendarGrid.append(table);
            }
            
            // Ensure the form submits proper data
            $('form').on('submit', function(e) {
                // Validate the form
                if ($('#name').val().trim() === '') {
                    alert('<?php _e('Please enter a name for the consultant', 'subscription-consulting-im'); ?>');
                    $('#name').focus();
                    e.preventDefault();
                    return false;
                }
                
                // Make sure availability data is properly formatted
                try {
                    var availabilityRaw = $('#availability-data').val();
                    if (availabilityRaw.trim() === '') {
                        $('#availability-data').val('{}');
                    } else {
                        // Try to parse and re-stringify to ensure valid JSON
                        var availObj = JSON.parse(availabilityRaw);
                        $('#availability-data').val(JSON.stringify(availObj));
                    }
                } catch (e) {
                    console.error('Error with availability data:', e);
                    // Set to empty object if there's an error
                    $('#availability-data').val('{}');
                }
                
                return true;
            });

            // Media Uploader
            $('.scim-upload-button').click(function(e) {
                e.preventDefault();
                var button = $(this);
                var targetId = button.data('target-id');
                var previewId = button.data('preview-id');
                var filenameId = button.data('target-filename');
                var uploadType = button.data('type') || 'image'; // Default to image
                
                // Create a new media frame instance every time
                var frame = wp.media({
                    title: uploadType === 'image' ? scim_admin_ajax.i18n.upload_image_title : scim_admin_ajax.i18n.upload_file_title,
                    button: {
                        text: uploadType === 'image' ? scim_admin_ajax.i18n.use_this_image : scim_admin_ajax.i18n.use_this_file
                    },
                    multiple: false,
                    library: {
                        type: uploadType === 'image' ? ['image'] : ['application/pdf', 'application/msword', 'application/vnd.openxmlformats-officedocument.wordprocessingml.document'] // Adjust allowed types
                    }
                });

                // When an image/file is selected, run a callback.
                frame.on('select', function() {
                    // Get the attachment details
                    var attachment = frame.state().get('selection').first().toJSON();
                    
                    // Update the hidden input field
                    $('#' + targetId).val(attachment.url);
                    
                    // Update the preview image if applicable
                    if (previewId) {
                        $('#' + previewId).attr('src', attachment.url).show();
                    }
                    // Update the filename span if applicable
                    if (filenameId) {
                        $('#' + filenameId).text(attachment.filename);
                    }
                    // Show the remove button associated with this upload button
                    button.siblings('.scim-remove-button').show();
                });

                // Finally, open the modal
                frame.open();
            });

            // Remove Media Button
            $('.scim-remove-button').click(function(e) {
                e.preventDefault();
                var button = $(this);
                var targetId = button.data('target-id');
                var previewId = button.data('preview-id');
                var filenameId = button.data('target-filename');

                $('#' + targetId).val('');
                if (previewId) {
                    $('#' + previewId).attr('src', '').hide();
                }
                if (filenameId) {
                    $('#' + filenameId).text('');
                }
                button.hide();
            });
        });
        </script>
        
        <style>
            .scim-availability-controls {
                display: flex;
                justify-content: space-between;
                align-items: center;
                margin-bottom: 10px;
            }
            
            #scim-current-month {
                font-weight: bold;
                font-size: 16px;
            }
            
            .scim-calendar {
                width: 100%;
                border-collapse: collapse;
                margin-bottom: 20px;
            }
            
            .scim-calendar th,
            .scim-calendar td {
                padding: 8px;
                text-align: center;
                border: 1px solid #ddd;
            }
            
            .scim-calendar th {
                background-color: #f5f5f5;
            }
            
            .scim-calendar td {
                cursor: pointer;
            }
            
            .scim-calendar td.available {
                background-color: #dff0d8;
                color: #3c763d;
            }
            
            .scim-calendar td.past {
                background-color: #f5f5f5;
                color: #999;
                cursor: not-allowed;
            }
        </style>
    <?php else : ?>
        <!-- Consultants list -->
        <form method="get">
            <input type="hidden" name="page" value="scim-consultants">
            
            <div class="tablenav top">
                <div class="alignleft actions">
                    <label for="filter-by-category" class="screen-reader-text"><?php esc_html_e( 'Filter by category', 'subscription-consulting-im' ); ?></label>
                    <select name="category" id="filter-by-category">
                        <option value=""><?php esc_html_e( 'All categories', 'subscription-consulting-im' ); ?></option>
                        <?php foreach ( $categories as $category ) : ?>
                            <option value="<?php echo esc_attr( $category ); ?>" <?php selected( isset( $_GET['category'] ) ? $_GET['category'] : '', $category ); ?>><?php echo esc_html( $category ); ?></option>
                        <?php endforeach; ?>
                    </select>
                    
                    <input type="submit" name="filter_action" id="post-query-submit" class="button" value="<?php esc_attr_e( 'Filter', 'subscription-consulting-im' ); ?>">
                </div>
                <br class="clear">
            </div>
        </form>
        
        <table class="wp-list-table widefat fixed striped">
            <thead>
                <tr>
                    <th scope="col" class="manage-column column-id"><?php esc_html_e( 'ID', 'subscription-consulting-im' ); ?></th>
                    <th scope="col" class="manage-column column-name"><?php esc_html_e( 'Name', 'subscription-consulting-im' ); ?></th>
                    <th scope="col" class="manage-column column-email"><?php esc_html_e( 'Email', 'subscription-consulting-im' ); ?></th>
                    <th scope="col" class="manage-column column-category"><?php esc_html_e( 'Category', 'subscription-consulting-im' ); ?></th>
                    <th scope="col" class="manage-column column-actions"><?php esc_html_e( 'Actions', 'subscription-consulting-im' ); ?></th>
                </tr>
            </thead>
            <tbody>
                <?php if ( ! empty( $consultants ) ) : ?>
                    <?php foreach ( $consultants as $consultant ) : ?>
                        <tr>
                            <td><?php echo esc_html( $consultant['id'] ); ?></td>
                            <td>
                                <strong>
                                    <a href="<?php echo esc_url( admin_url( 'admin.php?page=scim-consultants&action=edit&id=' . $consultant['id'] ) ); ?>">
                                        <?php echo esc_html( $consultant['name'] ); ?>
                                    </a>
                                </strong>
                                <div class="row-actions">
                                    <span class="edit"><a href="<?php echo esc_url( admin_url( 'admin.php?page=scim-consultants&action=edit&id=' . $consultant['id'] ) ); ?>"><?php esc_html_e( 'Edit', 'subscription-consulting-im' ); ?></a> | </span>
                                    <span class="delete"><a href="<?php echo esc_url( wp_nonce_url( admin_url( 'admin-post.php?action=scim_delete_consultant&consultant_id=' . $consultant['id'] ), 'scim_delete_consultant', 'scim_consultant_nonce' ) ); ?>" class="scim-delete-item" data-confirm-message="<?php esc_attr_e( 'Are you sure you want to delete this consultant?', 'subscription-consulting-im' ); ?>"><?php esc_html_e( 'Delete', 'subscription-consulting-im' ); ?></a></span>
                                </div>
                            </td>
                            <td><?php echo esc_html( $consultant['email'] ?? '' ); ?></td>
                            <td><?php echo esc_html( $consultant['category'] ); ?></td>
                            <td>
                                <a href="<?php echo esc_url( admin_url( 'admin.php?page=scim-consultants&action=edit&id=' . $consultant['id'] ) ); ?>" class="button button-small"><?php esc_html_e( 'Edit', 'subscription-consulting-im' ); ?></a>
                                <a href="<?php echo esc_url( wp_nonce_url( admin_url( 'admin-post.php?action=scim_delete_consultant&consultant_id=' . $consultant['id'] ), 'scim_delete_consultant', 'scim_consultant_nonce' ) ); ?>" class="button button-small scim-delete-item" data-confirm-message="<?php esc_attr_e( 'Are you sure you want to delete this consultant?', 'subscription-consulting-im' ); ?>"><?php esc_html_e( 'Delete', 'subscription-consulting-im' ); ?></a>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                <?php else : ?>
                    <tr>
                        <td colspan="5"><?php esc_html_e( 'No consultants found.', 'subscription-consulting-im' ); ?></td>
                    </tr>
                <?php endif; ?>
            </tbody>
        </table>
    <?php endif; ?>
</div> 