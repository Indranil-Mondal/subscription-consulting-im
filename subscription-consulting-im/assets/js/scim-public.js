/**
 * Public JavaScript for Subscription Consulting IM plugin
 */
jQuery(document).ready(function($) {
    
    // ========================
    // Consultant Booking Modal
    // ========================
    
    // Show booking modal when clicking Book Consultation button
    $('.scim-book-consultation-btn').on('click', function(e) {
        e.preventDefault();
        
        // Check if user is logged in
        if (!scim_data.is_logged_in) {
            window.location.href = scim_data.login_url + '?redirect_to=' + window.location.href;
            return;
        }
        
        // Get consultant data from button
        var consultantId = $(this).data('consultant-id');
        var consultantName = $(this).data('consultant-name');
        
        // Populate modal
        $('#scim-booking-consultant-name').text(consultantName);
        $('#scim-booking-consultant-id').val(consultantId);
        
        // Reset form and messages
        $('#scim-booking-form')[0].reset();
        $('#scim-booking-message').html('').removeClass('scim-message-error scim-message-success');
        
        // Show loading message in the date dropdown
        $('#scim-booking-date').html('<option value="">' + scim_translation.loading_dates + '</option>');
        
        // Show modal
        $('#scim-booking-modal').fadeIn(300);
        
        // Fetch available dates for the consultant
        fetchConsultantAvailableDates(consultantId);
    });
    
    // Close modal when clicking the X
    $('.scim-close-modal').on('click', function() {
        $('#scim-booking-modal').fadeOut(300);
    });
    
    // Close modal when clicking outside
    $(window).on('click', function(e) {
        if ($(e.target).is('#scim-booking-modal')) {
            $('#scim-booking-modal').fadeOut(300);
        }
    });
    
    // Handle booking form submission
    $('#scim-booking-form').on('submit', function(e) {
        e.preventDefault();
        
        // Get form data
        var consultantId = $('#scim-booking-consultant-id').val();
        var bookingDate = $('#scim-booking-date').val();
        var bookingMessage = $('#scim-booking-notes').val();
        
        // Validate form
        if (!bookingDate) {
            showBookingMessage(scim_translation.select_date, 'error');
            return;
        }
        
        // Disable submit button to prevent double submission
        $('#scim-booking-submit').prop('disabled', true).html('<span class="scim-loading-spinner"><span class="spinner"></span> ' + scim_translation.processing + '</span>');
        
        // Submit booking via AJAX
        $.ajax({
            url: scim_data.ajax_url,
            type: 'POST',
            data: {
                action: 'scim_book_consultation',
                nonce: scim_data.nonce,
                consultant_id: consultantId,
                booking_date: bookingDate,
                booking_message: bookingMessage
            },
            success: function(response) {
                $('#scim-booking-submit').prop('disabled', false).text(scim_translation.book_consultation);
                
                if (response.success) {
                    // Update UI to show success message
                    showBookingMessage(response.data.message, 'success');
                    
                    // Hide form after successful booking
                    setTimeout(function() {
                        $('#scim-booking-form').hide();
                        $('#scim-booking-modal').fadeOut(300);
                    }, 2000);
                    
                    // Also update the remaining days count if present on the page
                    if ($('#scim-remaining-days').length) {
                        $('#scim-remaining-days').text(response.data.days_left);
                    }
                    
                    // Update the consultation days text in the header
                    if (response.data.days_left !== undefined) {
                        $('.scim-subscription-status p').text('You have ' + response.data.days_left + ' consultation days remaining.');
                    }
                } else {
                    // Show error message
                    showBookingMessage(response.data.message, 'error');
                }
            },
            error: function(xhr, status, error) {
                $('#scim-booking-submit').prop('disabled', false).text(scim_translation.book_consultation);
                console.error('AJAX Error:', status, error);
                showBookingMessage(scim_translation.booking_error, 'error');
            }
        });
    });
    
    // Function to fetch available dates for a consultant
    function fetchConsultantAvailableDates(consultantId) {
        // Show loading indicator
        $('#scim-booking-date').html('<option value="">' + scim_translation.loading_dates + '</option>');
        $('#scim-booking-message').html('').hide();
        
        console.log('Fetching dates for consultant ID:', consultantId);
        console.log('Using nonce:', scim_data.nonce);
        
        $.ajax({
            url: scim_data.ajax_url,
            type: 'POST',
            data: {
                action: 'scim_get_consultant_available_dates',
                nonce: scim_data.nonce,
                consultant_id: consultantId
            },
            success: function(response) {
                console.log('AJAX Response:', response);
                
                if (response.success && response.data.dates) {
                    var dateSelect = $('#scim-booking-date');
                    dateSelect.empty().append('<option value="">' + scim_translation.select_date + '</option>');
                    
                    // Check if we have available dates
                    if (response.data.dates.length > 0) {
                        // Sort dates
                        response.data.dates.sort();
                        
                        // Add dates to dropdown
                        $.each(response.data.dates, function(index, date) {
                            var formattedDate = response.data.formatted_dates[index] || date;
                            dateSelect.append('<option value="' + date + '">' + formattedDate + '</option>');
                        });
                    } else {
                        dateSelect.empty().append('<option value="">' + scim_translation.no_dates_available + '</option>');
                        showBookingMessage(scim_translation.no_dates_available, 'error');
                    }
                } else {
                    $('#scim-booking-date').empty().append('<option value="">' + scim_translation.no_dates_available + '</option>');
                    
                    // Show error if provided
                    if (response.data && response.data.message) {
                        showBookingMessage(response.data.message, 'error');
                    } else {
                        showBookingMessage(scim_translation.no_dates_available, 'error');
                    }
                }
            },
            error: function() {
                $('#scim-booking-date').empty().append('<option value="">' + scim_translation.error_loading_dates + '</option>');
                showBookingMessage(scim_translation.error_loading_dates, 'error');
            }
        });
    }
    
    // Function to show booking messages
    function showBookingMessage(message, type) {
        var messageContainer = $('#scim-booking-message');
        messageContainer.removeClass('scim-message-error scim-message-success');
        
        if (type === 'error') {
            messageContainer.addClass('scim-message-error');
        } else {
            messageContainer.addClass('scim-message-success');
        }
        
        messageContainer.html(message).fadeIn(300);
    }
    
    // Translation object fallback
    var scim_translation = {
        loading_dates: 'Loading available dates...',
        select_date: 'Select a date',
        no_dates_available: 'No available dates',
        error_loading_dates: 'Error loading dates',
        book_consultation: 'Book Consultation',
        processing: 'Processing...',
        booking_error: 'Error booking consultation. Please try again.'
    };
    
    // Use provided translations if available
    if (typeof scim_translations !== 'undefined') {
        scim_translation = $.extend(scim_translation, scim_translations);
    }
    
    // Format dates for better display if any date elements exist
    if (typeof $.fn.datepicker === 'function') {
        $('.scim-datepicker').datepicker({
            dateFormat: 'yy-mm-dd',
            minDate: 0 // Disable past dates
        });
    }
    
    // ================================
    // Consultant Detail Page Calendar
    // ================================
    if ($('#scim-detail-calendar').length > 0 && typeof scimConsultantData !== 'undefined') {
        initDetailCalendar();
    }

    /**
     * Initialize the consultant detail page calendar
     */
    function initDetailCalendar() {
        var currentDate = new Date();
        var currentMonth = currentDate.getMonth();
        var currentYear = currentDate.getFullYear();
        var availableDates = scimConsultantData.availability;
        var bookedDates = scimConsultantData.bookedDates;
        var selectedDates = [];
        var bookingForm = $('#scim-detail-booking-form');
        var confirmationMessage = $('#scim-booking-confirmation-message');
        var selectedDatesInput = $('#scim-selected-dates');

        // Initial render
        renderDetailCalendar(currentMonth, currentYear, selectedDates);

        // Event listeners for prev/next month
        $('#prev-month').on('click', function() {
            currentMonth--;
            if (currentMonth < 0) {
                currentMonth = 11;
                currentYear--;
            }
            renderDetailCalendar(currentMonth, currentYear, selectedDates);
        });

        $('#next-month').on('click', function() {
            currentMonth++;
            if (currentMonth > 11) {
                currentMonth = 0;
                currentYear++;
            }
            renderDetailCalendar(currentMonth, currentYear, selectedDates);
        });

        // Event listener for clicking available dates
        $('#calendar-grid').on('click', 'td.available', function() {
            var date = $(this).data('date');
            
            if (!date) return; // Should not happen

            // Toggle date selection
            var index = selectedDates.indexOf(date);
            if (index > -1) {
                // Date is already selected, deselect it
                selectedDates.splice(index, 1);
                $(this).removeClass('selected');
            } else {
                // Date is not selected, select it
                 // Basic check against available days (can be refined)
                 var remainingDays = parseInt($('#scim-detail-booking-form').closest('#scim-booking-area').find('p:first').text().match(/\d+/) || [0]);
                 if (selectedDates.length >= remainingDays) {
                    alert('You have selected the maximum number of available booking days (' + remainingDays + ').');
                    return; 
                 }
                selectedDates.push(date);
                $(this).addClass('selected');
            }

            // Update booking form visibility and content
            if (selectedDates.length > 0) {
                selectedDates.sort(); // Keep dates sorted
                selectedDatesInput.val(JSON.stringify(selectedDates)); // Store as JSON string
                confirmationMessage.html(scimConsultantData.i18n.confirmBooking + ': <strong>' + selectedDates.join(', ') + '</strong>');
                bookingForm.slideDown(200);
            } else {
                selectedDatesInput.val('');
                confirmationMessage.html('');
                bookingForm.slideUp(200);
            }
        });

        // Handle booking form submission
        bookingForm.on('submit', function(e) {
            e.preventDefault(); // Prevent default form submission
            e.stopPropagation(); // Stop the event from bubbling up

            var $form = $(this);
            var submitButton = $form.find('button[type="submit"]');
            var responseDiv = $form.find('#scim-booking-response'); // Scope responseDiv to this form

            // Basic validation
            if (selectedDates.length === 0) {
                responseDiv.html('<span class="error">Please select at least one date.</span>').show();
                return;
            }

            submitButton.prop('disabled', true).html(scimConsultantData.i18n.processing + '...');
            responseDiv.html('').hide();

            $.ajax({
                url: scimConsultantData.ajaxUrl,
                type: 'POST',
                data: {
                    action: 'scim_book_consultation', // Use the same action, backend will handle single/multiple
                    nonce: scimConsultantData.nonce,
                    consultant_id: $(this).find('input[name="consultant_id"]').val(),
                    booking_dates: selectedDatesInput.val(), // Send JSON string of dates
                    booking_message: $(this).find('textarea[name="booking_message"]').val()
                },
                dataType: 'json',
                success: function(response) {
                    if (response.success) {
                        responseDiv.html('<span class="success">' + response.data.message + '</span>').show();
                        // Reset form and selection
                        selectedDates = []; // Assuming selectedDates is accessible here (defined in initDetailCalendar)
                        $form[0].reset(); 
                        $form.slideUp(200);
                        confirmationMessage.html('');
                        selectedDatesInput.val('');
                        // Re-render calendar to show newly booked dates and update remaining days
                        scimConsultantData.bookedDates = response.data.booked_dates || scimConsultantData.bookedDates; // Update booked dates from response
                        renderDetailCalendar(currentMonth, currentYear, selectedDates);
                         // Update remaining days text
                         if (response.data.remaining_days !== undefined) {
                             $('#scim-detail-booking-form').closest('#scim-booking-area').find('p:first').text('You have ' + response.data.remaining_days + ' consulting days left. Select an available date to book.');
                         }
                        
                    } else {
                        responseDiv.html('<span class="error">' + (response.data.message || scimConsultantData.i18n.bookingError) + '</span>').show();
                    }
                },
                error: function() {
                    responseDiv.html('<span class="error">' + scimConsultantData.i18n.bookingError + '</span>').show();
                },
                complete: function() {
                    submitButton.prop('disabled', false).text(scimConsultantData.i18n.bookButtonText || 'Book Selected Dates'); // Update button text reference
                }
            });
        });
    }

    /**
     * Render the consultant detail page calendar for a specific month and year
     */
    function renderDetailCalendar(month, year, currentSelectedDates) {
        var grid = $('#calendar-grid');
        var monthDisplay = $('#current-month-display');
        var firstDay = new Date(year, month, 1);
        var lastDay = new Date(year, month + 1, 0);
        var firstDayIndex = firstDay.getDay(); // 0=Sun, 1=Mon, ...
        var daysInMonth = lastDay.getDate();
        
        // Ensure availability and booked dates are arrays
        var localAvailableDates = Array.isArray(scimConsultantData.availability) ? scimConsultantData.availability : [];
        var localBookedDates = Array.isArray(scimConsultantData.bookedDates) ? scimConsultantData.bookedDates : [];
        
        var today = new Date();
        today.setHours(0, 0, 0, 0); // Normalize today to midnight for comparison

        monthDisplay.text(scimConsultantData.i18n.monthNames[month] + ' ' + year);
        grid.empty();

        // Add day headers (optional, can be done in CSS/HTML)
        // var daysOfWeek = ['Sun', 'Mon', 'Tue', 'Wed', 'Thu', 'Fri', 'Sat'];
        // var headerRow = '<div class="calendar-row header">';
        // daysOfWeek.forEach(function(day) { headerRow += '<div class="calendar-cell header-cell">' + day + '</div>'; });
        // headerRow += '</div>';
        // grid.append(headerRow);

        // Add empty cells for the first week
        var html = '<table><thead><tr><th>Sun</th><th>Mon</th><th>Tue</th><th>Wed</th><th>Thu</th><th>Fri</th><th>Sat</th></tr></thead><tbody><tr>';
        for (var i = 0; i < firstDayIndex; i++) {
            html += '<td class="calendar-cell empty"></td>';
        }

        // Add day cells
        for (var day = 1; day <= daysInMonth; day++) {
            var currentDate = new Date(year, month, day);
            var dateString = formatDate(year, month + 1, day);
            var cellClass = 'calendar-cell';
            var dataAttr = '';

            if (currentDate < today) {
                cellClass += ' past';
            } else if (localBookedDates.includes(dateString)) {
                cellClass += ' booked';
            } else if (localAvailableDates.includes(dateString)) {
                cellClass += ' available';
                dataAttr = ' data-date="' + dateString + '"';
                // Keep selected state if date is in the selectedDates array
                if (currentSelectedDates.includes(dateString)) {
                    cellClass += ' selected';
                }
            } else {
                cellClass += ' unavailable';
            }

            html += '<td class="' + cellClass + '"' + dataAttr + '>' + day + '</td>';

            // Start new row after Saturday
            if ((firstDayIndex + day) % 7 === 0) {
                html += '</tr><tr>';
            }
        }

        // Add empty cells for the last week
        var lastDayIndex = lastDay.getDay();
        for (var i = lastDayIndex; i < 6; i++) {
            html += '<td class="calendar-cell empty"></td>';
        }

        html += '</tr></tbody></table>';
        grid.html(html);
    }

    /**
     * Format date to YYYY-MM-DD
     */
    function formatDate(year, month, day) {
        // month is expected as 1-12
        return year + '-' +
               (month < 10 ? '0' + month : month) + '-' +
               (day < 10 ? '0' + day : day);
    }

    // --- AJAX Consultant Filtering REMOVED --- //
    /*
    $('#scim-filter-form').on('submit', function(e) {
        e.preventDefault(); // Prevent default form submission

        var form = $(this);
        var grid = $('.scim-consultants-grid'); // Target the grid container
        var submitButton = form.find('button[type="submit"]');
        var originalButtonText = submitButton.text();

        // Add loading state
        grid.css('opacity', 0.5); // Dim the grid
        submitButton.text('Filtering...').prop('disabled', true);

        // Manually build data to ensure correct nonce is sent
        var formData = {
            action: 'scim_filter_consultants',
            scim_filter_nonce_field: scim_data.filter_nonce, // Use the localized nonce
            filter_category: form.find('input[name="filter_category[]"]:checked').map(function() {
                return $(this).val();
            }).get()
            // Add other filters here if needed in the future
        };

        $.ajax({
            url: scim_data.ajax_url, // Defined via wp_localize_script
            type: 'POST',
            data: formData, 
            dataType: 'json',
            success: function(response) {
                if (response.success && response.data.html) {
                    // Replace grid content with new HTML
                    grid.html(response.data.html);
                } else {
                    // Handle error - display a message maybe?
                    grid.html('<p class="scim-no-consultants-found">Error loading consultants. Please try again.</p>'); 
                    console.error('Filter error:', response);
                }
            },
            error: function(jqXHR, textStatus, errorThrown) {
                // Handle AJAX error
                grid.html('<p class="scim-no-consultants-found">An error occurred while filtering. Please try again.</p>'); 
                console.error('AJAX error:', textStatus, errorThrown);
            },
            complete: function() {
                // Restore grid and button state
                grid.css('opacity', 1);
                submitButton.text(originalButtonText).prop('disabled', false);
            }
        });
    });
    */

    // Optional: Trigger submit on checkbox change (can be noisy)
    // $('.scim-checkbox-group input[type="checkbox"]').on('change', function() {
    //     $('#scim-filter-form').trigger('submit');
    // });

    // --- End AJAX Consultant Filtering REMOVED --- //

    console.log('SCIM Public JS loaded successfully');
}); 