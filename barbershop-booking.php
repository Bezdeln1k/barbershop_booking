<?php
/**
 * Plugin Name: Barber Shop Booking
 * Description: A plugin for booking appointments at a barber shop
 * Version: 1.0
 * Author: Your Name
 */

// Prevent direct access
if (!defined('ABSPATH')) {
    exit;
}

// Define plugin constants
define('BARBERSHOP_BOOKING_PLUGIN_DIR', plugin_dir_path(__FILE__));
define('BARBERSHOP_BOOKING_PLUGIN_URL', plugin_dir_url(__FILE__));

// Include necessary files
require_once BARBERSHOP_BOOKING_PLUGIN_DIR . 'includes/db.php';
require_once BARBERSHOP_BOOKING_PLUGIN_DIR . 'includes/api.php';
require_once BARBERSHOP_BOOKING_PLUGIN_DIR . 'includes/admin.php';
require_once BARBERSHOP_BOOKING_PLUGIN_DIR . 'includes/widget.php';

// Activation hook
register_activation_hook(__FILE__, 'barbershop_booking_activate');

// Initialize the plugin
add_action('init', 'barbershop_booking_init');
function barbershop_booking_init() {
    // Initialize database tables
    barbershop_create_tables();
    
    // Register REST API endpoints
    add_action('rest_api_init', 'register_barbershop_endpoints');
}

// Enqueue public scripts and styles
add_action('wp_enqueue_scripts', 'barbershop_enqueue_public_assets');
function barbershop_enqueue_public_assets() {
    wp_enqueue_script(
        'barbershop-booking-js',
        BARBERSHOP_BOOKING_PLUGIN_URL . 'public/form.js',
        array('jquery'),
        '1.0.0',
        true
    );
    
    wp_enqueue_style(
        'barbershop-booking-css',
        BARBERSHOP_BOOKING_PLUGIN_URL . 'public/form.css',
        array(),
        '1.0.0'
    );
    
    // Localize script to pass AJAX URL and nonce
    wp_localize_script('barbershop-booking-js', 'barbershop_ajax', array(
        'ajax_url' => admin_url('admin-ajax.php'),
        'nonce' => wp_create_nonce('barbershop_nonce')
    ));
}