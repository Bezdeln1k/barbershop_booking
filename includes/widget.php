<?php
/**
 * Widget and Shortcode functionality for Barber Shop Booking
 */

// Add shortcode
function barbershop_booking_shortcode() {
    ob_start();
    ?>
    <div id="barbershop-booking-widget">
        <div class="bsb-step" id="step1">
            <h3>Выберите мастера</h3>
            <div id="masters-list"></div>
        </div>
        
        <div class="bsb-step hidden" id="step2">
            <h3>Выберите дату и время</h3>
            <input type="date" id="booking-date" />
            <div id="time-slots"></div>
        </div>
        
        <div class="bsb-step hidden" id="step3">
            <h3>Введите данные</h3>
            <form id="booking-form">
                <p>
                    <label for="client-name">Ваше имя:</label>
                    <input type="text" id="client-name" required />
                </p>
                <p>
                    <label for="client-phone">Телефон:</label>
                    <input type="tel" id="client-phone" required />
                </p>
                <p>
                    <button type="submit" class="button-primary">Забронировать</button>
                </p>
            </form>
        </div>
        
        <div id="bsb-message"></div>
        <div id="bsb-loader" class="hidden">Загрузка...</div>
    </div>
    
    <style>
        #barbershop-booking-widget {
            max-width: 600px;
            margin: 20px 0;
            padding: 20px;
            border: 1px solid #ddd;
            border-radius: 5px;
        }
        
        .bsb-step {
            margin-bottom: 20px;
        }
        
        .hidden {
            display: none;
        }
        
        .master-option {
            padding: 10px;
            margin: 5px 0;
            border: 1px solid #ccc;
            cursor: pointer;
            border-radius: 3px;
        }
        
        .master-option:hover {
            background-color: #f5f5f5;
        }
        
        .master-option.selected {
            background-color: #d1e8ff;
            border-color: #0073aa;
        }
        
        .time-slot {
            display: inline-block;
            padding: 8px 12px;
            margin: 5px;
            background-color: #f0f0f0;
            border: 1px solid #ddd;
            cursor: pointer;
            border-radius: 3px;
        }
        
        .time-slot:hover {
            background-color: #e0e0e0;
        }
        
        .time-slot.selected {
            background-color: #0073aa;
            color: white;
        }
        
        .time-slot.booked {
            background-color: #ffcccc;
            color: #999;
            text-decoration: line-through;
            cursor: not-allowed;
        }
        
        #bsb-message {
            margin: 15px 0;
            padding: 10px;
            border-radius: 3px;
        }
        
        .success {
            background-color: #d4edda;
            color: #155724;
            border: 1px solid #c3e6cb;
        }
        
        .error {
            background-color: #f8d7da;
            color: #721c24;
            border: 1px solid #f5c6cb;
        }
        
        #bsb-loader {
            text-align: center;
            padding: 20px;
        }
    </style>
    <?php
    return ob_get_clean();
}
add_shortcode('barbershop_booking', 'barbershop_booking_shortcode');

// Enqueue scripts and styles for frontend
function barbershop_enqueue_scripts() {
    wp_enqueue_script('barbershop-booking-js', plugin_dir_url(dirname(__FILE__)) . 'assets/js/widget.js', array(), '1.0', true);
    wp_localize_script('barbershop-booking-js', 'bsb_ajax', array(
        'ajax_url' => rest_url('barbershop/v1/'),
        'nonce' => wp_create_nonce('wp_rest')
    ));
}
add_action('wp_enqueue_scripts', 'barbershop_enqueue_scripts');