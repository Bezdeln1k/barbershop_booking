<?php
/**
 * API functions for Barber Shop Booking plugin
 */

// Prevent direct access
if (!defined('ABSPATH')) {
    exit;
}

/**
 * Register REST API endpoints
 */
function register_barbershop_endpoints() {
    // GET /wp-json/barbershop/v1/masters
    register_rest_route('barbershop/v1', '/masters', array(
        'methods' => 'GET',
        'callback' => 'get_masters',
        'permission_callback' => '__return_true'
    ));

    // GET /wp-json/barbershop/v1/slots
    register_rest_route('barbershop/v1', '/slots', array(
        'methods' => 'GET',
        'callback' => 'get_available_slots',
        'permission_callback' => '__return_true',
        'args' => array(
            'master_id' => array(
                'required' => true,
                'validate_callback' => function($param, $request, $key) {
                    return is_numeric($param);
                }
            ),
            'date' => array(
                'required' => true,
                'validate_callback' => function($param, $request, $key) {
                    $date = DateTime::createFromFormat('Y-m-d', $param);
                    return $date && $date->format('Y-m-d') === $param;
                }
            )
        )
    ));

    // POST /wp-json/barbershop/v1/book
    register_rest_route('barbershop/v1', '/book', array(
        'methods' => 'POST',
        'callback' => 'create_booking',
        'permission_callback' => function () {
            // For now allowing public access, but in production you might want authentication
            return true;
        }
    ));
}

/**
 * Get all masters
 */
function get_masters($request) {
    global $wpdb;

    $masters_table = $wpdb->prefix . 'barbershop_masters';

    $results = $wpdb->get_results("SELECT * FROM $masters_table", ARRAY_A);

    return rest_ensure_response($results);
}

/**
 * Get available slots for a specific master and date
 */
function get_available_slots($request) {
    global $wpdb;

    $master_id = $request->get_param('master_id');
    $date = $request->get_param('date');

    $schedules_table = $wpdb->prefix . 'barbershop_schedules';
    $bookings_table = $wpdb->prefix . 'barbershop_bookings';

    // Get the schedule for the master on the given date
    $schedule = $wpdb->get_row($wpdb->prepare(
        "SELECT start_time, end_time FROM $schedules_table WHERE master_id = %d AND date = %s",
        $master_id,
        $date
    ), ARRAY_A);

    if (!$schedule) {
        return rest_ensure_response(array());
    }

    // Generate time slots based on the schedule
    $start_time = strtotime($schedule['start_time']);
    $end_time = strtotime($schedule['end_time']);

    // Get booked slots for this master and date
    $booked_slots = $wpdb->get_col($wpdb->prepare(
        "SELECT TIME(datetime) FROM $bookings_table WHERE master_id = %d AND DATE(datetime) = %s AND status != 'cancelled'",
        $master_id,
        $date
    ));

    $available_slots = array();
    $current_time = $start_time;

    // Default to 30-minute slots, but could be configurable
    $slot_interval_minutes = 30;

    while ($current_time <= $end_time) {
        $slot_time = date('H:i:s', $current_time);
        
        // Check if slot is already booked
        if (!in_array($slot_time, $booked_slots)) {
            $available_slots[] = array(
                'time' => $slot_time,
                'datetime' => $date . ' ' . $slot_time
            );
        }
        
        // Add interval minutes to the current time
        $current_time = strtotime("+{$slot_interval_minutes} minutes", $current_time);
        
        // Break if we've gone past the end time
        if ($current_time > strtotime($schedule['end_time'])) {
            break;
        }
    }

    return rest_ensure_response($available_slots);
}

/**
 * Create a new booking
 */
function create_booking($request) {
    global $wpdb;

    $master_id = $request->get_param('master_id');
    $service_id = $request->get_param('service_id');
    $client_name = sanitize_text_field($request->get_param('client_name'));
    $client_phone = sanitize_text_field($request->get_param('client_phone'));
    $datetime = $request->get_param('datetime');

    // Validate required fields
    if (empty($master_id) || empty($service_id) || empty($client_name) || empty($client_phone) || empty($datetime)) {
        return new WP_Error('missing_fields', 'All fields are required', array('status' => 400));
    }

    // Validate datetime format
    $datetime_obj = DateTime::createFromFormat('Y-m-d H:i:s', $datetime);
    if (!$datetime_obj) {
        return new WP_Error('invalid_datetime', 'Invalid datetime format', array('status' => 400));
    }

    // Check if the slot is already booked (duplicate prevention)
    $bookings_table = $wpdb->prefix . 'barbershop_bookings';
    $existing_booking = $wpdb->get_var($wpdb->prepare(
        "SELECT id FROM $bookings_table WHERE master_id = %d AND datetime = %s",
        $master_id,
        $datetime
    ));

    if ($existing_booking) {
        return new WP_Error('slot_taken', 'This time slot is already booked', array('status' => 409));
    }

    // Insert the booking
    $result = $wpdb->insert(
        $bookings_table,
        array(
            'master_id' => $master_id,
            'service_id' => $service_id,
            'client_name' => $client_name,
            'client_phone' => $client_phone,
            'datetime' => $datetime,
            'status' => 'confirmed'
        ),
        array('%d', '%d', '%s', '%s', '%s', '%s')
    );

    if ($result === false) {
        return new WP_Error('db_error', 'Failed to create booking', array('status' => 500));
    }

    // Send notification email to admin
    $admin_email = get_option('admin_email');
    $subject = 'New Booking Confirmation';
    $message = "A new booking has been made:\n\n";
    $message .= "Master ID: $master_id\n";
    $message .= "Service ID: $service_id\n";
    $message .= "Client Name: $client_name\n";
    $message .= "Client Phone: $client_phone\n";
    $message .= "Date and Time: $datetime\n";
    $message .= "Booking ID: " . $wpdb->insert_id . "\n";

    // Send email (wp_mail will return true if successful)
    $email_sent = wp_mail($admin_email, $subject, $message);

    // Return success response
    $response = array(
        'id' => $wpdb->insert_id,
        'master_id' => $master_id,
        'service_id' => $service_id,
        'client_name' => $client_name,
        'client_phone' => $client_phone,
        'datetime' => $datetime,
        'status' => 'confirmed',
        'email_sent' => $email_sent
    );

    return rest_ensure_response($response);
}