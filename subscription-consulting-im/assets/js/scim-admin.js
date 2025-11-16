/**
 * Admin JavaScript for Subscription Consulting IM plugin
 */
jQuery(document).ready(function($) {
    
    // Initialize any tooltips
    if (typeof $.fn.tooltip === 'function') {
        $('.scim-tooltip').tooltip();
    }
    
    // Initialize calendar if we're on the edit consultant page
    if ($('#availability-calendar').length > 0) {
        initCalendar();
    }
    
    // Category dropdown functionality for Add/Edit Consultant form
    $('#category').on('change', function() {
        if ($(this).val() === 'new') {
            $('#new-category-container').show();
        } else {
            $('#new-category-container').hide();
        }
    });
    
    // Confirmation for delete actions
    $('.scim-delete-item').on('click', function(e) {
        if (!confirm($(this).data('confirm-message') || 'Are you sure you want to delete this item?')) {
            e.preventDefault();
            return false;
        }
    });
    
    // Add dynamic row highlighting
    $('.wp-list-table tr').hover(
        function() { $(this).addClass('scim-row-hover'); },
        function() { $(this).removeClass('scim-row-hover'); }
    );
    
    /**
     * Initialize the availability calendar
     */
    function initCalendar() {
        // Get current date
        var currentDate = new Date();
        var currentMonth = currentDate.getMonth();
        var currentYear = currentDate.getFullYear();
        
        // Initialize availability data
        var availabilityData = {};
        
        // Try to parse the availability data from the hidden input
        try {
            var rawData = $('#availability-data').val() || '{}';
            console.log("Raw availability data:", rawData);
            
            // Clean up the data
            if (rawData && rawData.trim() !== '') {
                // Remove slashes if present
                var cleanedData = rawData.replace(/\\/g, '');
                console.log("Cleaned data:", cleanedData);
                
                // Remove outer quotes if present
                if (cleanedData.length > 1 && cleanedData.charAt(0) === '"' && cleanedData.charAt(cleanedData.length - 1) === '"') {
                    cleanedData = cleanedData.substring(1, cleanedData.length - 1);
                }
                
                // Try to parse as JSON
                try {
                    availabilityData = JSON.parse(cleanedData);
                } catch (e) {
                    console.error("Error parsing JSON:", e);
                    
                    // Try to extract valid JSON if there's an issue
                    if (cleanedData.indexOf('{') >= 0 && cleanedData.indexOf('}') >= 0) {
                        try {
                            var extracted = cleanedData.substring(
                                cleanedData.indexOf('{'), 
                                cleanedData.lastIndexOf('}') + 1
                            );
                            availabilityData = JSON.parse(extracted);
                        } catch (e2) {
                            console.error("Failed emergency JSON parsing:", e2);
                            availabilityData = {};
                        }
                    } else {
                        availabilityData = {};
                    }
                }
            } else {
                availabilityData = {};
            }
        } catch (e) {
            console.error("Exception while handling availability data:", e);
            availabilityData = {};
        }
        
        console.log("Parsed availability data:", availabilityData);
        
        // Render the initial calendar
        renderCalendar(currentMonth, currentYear);
        
        // Next/Previous month buttons
        $('#prev-month').on('click', function() {
            currentMonth--;
            if (currentMonth < 0) {
                currentMonth = 11;
                currentYear--;
            }
            renderCalendar(currentMonth, currentYear);
        });
        
        $('#next-month').on('click', function() {
            currentMonth++;
            if (currentMonth > 11) {
                currentMonth = 0;
                currentYear++;
            }
            renderCalendar(currentMonth, currentYear);
        });
        
        /**
         * Render the calendar for a specific month and year
         */
        function renderCalendar(month, year) {
            var firstDay = new Date(year, month, 1).getDay();
            var daysInMonth = new Date(year, month + 1, 0).getDate();
            
            $('#current-month-display').text(getMonthName(month) + ' ' + year);
            
            var calendarHTML = '<table class="calendar-table">';
            calendarHTML += '<tr><th>Sun</th><th>Mon</th><th>Tue</th><th>Wed</th><th>Thu</th><th>Fri</th><th>Sat</th></tr>';
            
            var date = 1;
            var calendarBody = '';
            
            // Create all cells
            for (var i = 0; i < 6; i++) {
                var row = '<tr>';
                
                for (var j = 0; j < 7; j++) {
                    if (i === 0 && j < firstDay) {
                        // Empty cells before the first day
                        row += '<td></td>';
                    } else if (date > daysInMonth) {
                        // Empty cells after the last day
                        row += '<td></td>';
                    } else {
                        // Format the date as YYYY-MM-DD for the data attribute
                        var dateString = formatDate(year, month, date);
                        var isAvailable = availabilityData[dateString] === true;
                        var isPast = new Date(year, month, date) < new Date().setHours(0,0,0,0);
                        
                        // Add classes for styling
                        var classes = [];
                        if (isAvailable) classes.push('available');
                        if (isPast) classes.push('past');
                        
                        row += '<td class="' + classes.join(' ') + '" data-date="' + dateString + '">' + date + '</td>';
                        date++;
                    }
                }
                
                row += '</tr>';
                calendarBody += row;
                
                // If we've used all the days, break out of the loop
                if (date > daysInMonth) {
                    break;
                }
            }
            
            calendarHTML += calendarBody;
            calendarHTML += '</table>';
            
            $('#calendar-grid').html(calendarHTML);
            
            // Handle date clicks
            $('.calendar-table td[data-date]').on('click', function() {
                var dateString = $(this).data('date');
                
                // Don't allow selecting dates in the past
                if ($(this).hasClass('past')) {
                    return;
                }
                
                // Toggle availability
                if (availabilityData[dateString]) {
                    availabilityData[dateString] = false;
                    $(this).removeClass('available');
                } else {
                    availabilityData[dateString] = true;
                    $(this).addClass('available');
                }
                
                // Update the hidden input
                updateAvailabilityInput();
            });
        }
        
        /**
         * Update the hidden input with the current availability data
         */
        function updateAvailabilityInput() {
            // Clean up the availability data to only include true values
            var cleanData = {};
            
            for (var date in availabilityData) {
                if (availabilityData[date] === true) {
                    cleanData[date] = true;
                }
            }
            
            // Update the hidden input
            $('#availability-data').val(JSON.stringify(cleanData));
        }
        
        /**
         * Get the name of a month
         */
        function getMonthName(month) {
            var months = ['January', 'February', 'March', 'April', 'May', 'June', 
                           'July', 'August', 'September', 'October', 'November', 'December'];
            return months[month];
        }
        
        /**
         * Format a date as YYYY-MM-DD
         */
        function formatDate(year, month, day) {
            month = month + 1; // JavaScript months are 0-indexed
            return year + '-' + 
                   (month < 10 ? '0' + month : month) + '-' + 
                   (day < 10 ? '0' + day : day);
        }
    }
    
    console.log('SCIM Admin JS loaded successfully');
}); 