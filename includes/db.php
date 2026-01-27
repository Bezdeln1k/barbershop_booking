<?php
/**
 * Database functions for Barber Shop Booking plugin
 */

// Prevent direct access
if (!defined('ABSPATH')) {
    exit;
}

/**
 * Create necessary database tables
 */
function barbershop_create_tables() {
    global $wpdb;

    // Table names
    $masters_table = $wpdb->prefix . 'barbershop_masters';
    $services_table = $wpdb->prefix . 'barbershop_services';
    $schedules_table = $wpdb->prefix . 'barbershop_schedules';
    $bookings_table = $wpdb->prefix . 'barbershop_bookings';

    // Character set and collation for table creation
    $charset_collate = $wpdb->get_charset_collate();

    // SQL for masters table
    $masters_sql = "CREATE TABLE $masters_table (
        id int(11) NOT NULL AUTO_INCREMENT,
        name varchar(255) NOT NULL,
        photo_url varchar(500),
        bio text,
        PRIMARY KEY (id)
    ) $charset_collate;";

    // SQL for services table
    $services_sql = "CREATE TABLE $services_table (
        id int(11) NOT NULL AUTO_INCREMENT,
        name varchar(255) NOT NULL,
        duration_min int(11) NOT NULL,
        price decimal(10, 2) NOT NULL,
        PRIMARY KEY (id)
    ) $charset_collate;";

    // SQL for schedules table
    $schedules_sql = "CREATE TABLE $schedules_table (
        id int(11) NOT NULL AUTO_INCREMENT,
        master_id int(11) NOT NULL,
        date date NOT NULL,
        start_time time NOT NULL,
        end_time time NOT NULL,
        PRIMARY KEY (id),
        KEY idx_master_date (master_id, date)
    ) $charset_collate;";

    // SQL for bookings table with unique constraint
    $bookings_sql = "CREATE TABLE $bookings_table (
        id int(11) NOT NULL AUTO_INCREMENT,
        master_id int(11) NOT NULL,
        service_id int(11) NOT NULL,
        client_name varchar(255) NOT NULL,
        client_phone varchar(20) NOT NULL,
        datetime datetime NOT NULL,
        status varchar(50) NOT NULL DEFAULT 'pending',
        PRIMARY KEY (id),
        UNIQUE KEY unique_booking (master_id, datetime),
        KEY idx_datetime (datetime),
        KEY idx_status (status)
    ) $charset_collate;";

    // Include the upgrade script to use dbDelta
    require_once ABSPATH . 'wp-admin/includes/upgrade.php';

    // Create tables using dbDelta
    dbDelta($masters_sql);
    dbDelta($services_sql);
    dbDelta($schedules_sql);
    dbDelta($bookings_sql);
}

/**
 * Activation function
 */
function barbershop_booking_activate() {
    barbershop_create_tables();
    flush_rewrite_rules();
}