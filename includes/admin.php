<?php
/**
 * Admin functionality for Barber Shop Booking plugin
 */

// Prevent direct access
if (!defined('ABSPATH')) {
    exit;
}

// Hook to add admin menu
add_action('admin_menu', 'barbershop_add_admin_menu');
add_action('admin_enqueue_scripts', 'barbershop_enqueue_admin_styles');
add_action('admin_enqueue_scripts', 'barbershop_enqueue_admin_scripts');

/**
 * Enqueue admin styles
 */
function barbershop_enqueue_admin_styles($hook) {
    // Only load on our plugin pages
    if (strpos($hook, 'barbershop') !== false) {
        wp_enqueue_style(
            'barbershop-admin-css',
            plugin_dir_url(__DIR__) . 'assets/css/admin.css',
            array(),
            '1.0.0'
        );
    }
}

/**
 * Enqueue admin scripts
 */
function barbershop_enqueue_admin_scripts($hook) {
    // Only load on our plugin pages
    if (strpos($hook, 'barbershop') !== false) {
        wp_enqueue_script(
            'barbershop-admin-js',
            plugin_dir_url(__DIR__) . 'assets/js/admin.js',
            array('jquery'),
            '1.0.0',
            true
        );
    }
}

/**
 * Add admin menu for Barber Shop
 */
function barbershop_add_admin_menu() {
    add_menu_page(
        'Барбершоп',
        'Барбершоп',
        'manage_options',
        'barbershop-booking',
        'barbershop_dashboard_page',
        'dashicons-admin-users',
        30
    );

    add_submenu_page(
        'barbershop-booking',
        'Мастера',
        'Мастера',
        'manage_options',
        'barbershop-masters',
        'barbershop_masters_page'
    );

    add_submenu_page(
        'barbershop-booking',
        'Услуги',
        'Услуги',
        'manage_options',
        'barbershop-services',
        'barbershop_services_page'
    );

    add_submenu_page(
        'barbershop-booking',
        'Расписание',
        'Расписание',
        'manage_options',
        'barbershop-schedules',
        'barbershop_schedules_page'
    );
}

/**
 * Dashboard page callback
 */
function barbershop_dashboard_page() {
    echo '<div class="wrap">';
    echo '<h1>Барбершоп - Панель управления</h1>';
    echo '<p>Добро пожаловать в панель управления барбершопом. Выберите раздел для работы с мастерами или услугами.</p>';
    echo '</div>';
}

/**
 * Masters page callback
 */
function barbershop_masters_page() {
    // Handle form submissions
    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        if (isset($_POST['action'])) {
            if ($_POST['action'] === 'add_master' && wp_verify_nonce($_POST['_wpnonce'], 'add_master_nonce')) {
                barbershop_save_master();
            } elseif ($_POST['action'] === 'edit_master' && wp_verify_nonce($_POST['_wpnonce'], 'edit_master_nonce')) {
                barbershop_update_master();
            } elseif ($_POST['action'] === 'delete_master' && wp_verify_nonce($_POST['_wpnonce'], 'delete_master_' . $_POST['master_id'])) {
                barbershop_delete_master();
            }
        }
    }

    // Display the form based on action
    $action = isset($_GET['action']) ? $_GET['action'] : '';
    $master_id = isset($_GET['master_id']) ? intval($_GET['master_id']) : '';

    if ($action === 'add' || $action === 'edit') {
        if ($action === 'edit' && !empty($master_id)) {
            $master = barbershop_get_master_by_id($master_id);
            barbershop_display_master_form($master);
        } else {
            barbershop_display_master_form();
        }
    } else {
        barbershop_display_masters_list();
    }
}

/**
 * Services page callback
 */
function barbershop_services_page() {
    // Handle form submissions
    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        if (isset($_POST['action'])) {
            if ($_POST['action'] === 'add_service' && wp_verify_nonce($_POST['_wpnonce'], 'add_service_nonce')) {
                barbershop_save_service();
            } elseif ($_POST['action'] === 'edit_service' && wp_verify_nonce($_POST['_wpnonce'], 'edit_service_nonce')) {
                barbershop_update_service();
            } elseif ($_POST['action'] === 'delete_service' && wp_verify_nonce($_POST['_wpnonce'], 'delete_service_' . $_POST['service_id'])) {
                barbershop_delete_service();
            }
        }
    }

    // Display the form based on action
    $action = isset($_GET['action']) ? $_GET['action'] : '';
    $service_id = isset($_GET['service_id']) ? intval($_GET['service_id']) : '';

    if ($action === 'add' || $action === 'edit') {
        if ($action === 'edit' && !empty($service_id)) {
            $service = barbershop_get_service_by_id($service_id);
            barbershop_display_service_form($service);
        } else {
            barbershop_display_service_form();
        }
    } else {
        barbershop_display_services_list();
    }
}

/**
 * Get master by ID
 */
function barbershop_get_master_by_id($id) {
    global $wpdb;
    $masters_table = $wpdb->prefix . 'barbershop_masters';
    
    return $wpdb->get_row($wpdb->prepare(
        "SELECT * FROM $masters_table WHERE id = %d",
        $id
    ));
}

/**
 * Get service by ID
 */
function barbershop_get_service_by_id($id) {
    global $wpdb;
    $services_table = $wpdb->prefix . 'barbershop_services';
    
    return $wpdb->get_row($wpdb->prepare(
        "SELECT * FROM $services_table WHERE id = %d",
        $id
    ));
}

/**
 * Save new master
 */
function barbershop_save_master() {
    global $wpdb;
    
    if (!current_user_can('manage_options')) {
        wp_die(__('У вас нет прав для выполнения этого действия.'));
    }
    
    $name = sanitize_text_field($_POST['name']);
    $photo_url = esc_url_raw($_POST['photo_url']);
    $bio = sanitize_textarea_field($_POST['bio']);
    
    if (empty($name)) {
        add_settings_error('barbershop_masters', 'error', 'Имя мастера обязательно.', 'error');
        return;
    }
    
    $masters_table = $wpdb->prefix . 'barbershop_masters';
    
    $result = $wpdb->insert(
        $masters_table,
        array(
            'name' => $name,
            'photo_url' => $photo_url,
            'bio' => $bio
        ),
        array('%s', '%s', '%s')
    );
    
    if ($result !== false) {
        add_settings_error('barbershop_masters', 'success', 'Мастер успешно добавлен!', 'updated');
    } else {
        add_settings_error('barbershop_masters', 'error', 'Ошибка при добавлении мастера.', 'error');
    }
    
    settings_errors('barbershop_masters');
}

/**
 * Update existing master
 */
function barbershop_update_master() {
    global $wpdb;
    
    if (!current_user_can('manage_options')) {
        wp_die(__('У вас нет прав для выполнения этого действия.'));
    }
    
    $master_id = intval($_POST['master_id']);
    $name = sanitize_text_field($_POST['name']);
    $photo_url = esc_url_raw($_POST['photo_url']);
    $bio = sanitize_textarea_field($_POST['bio']);
    
    if (empty($name)) {
        add_settings_error('barbershop_masters', 'error', 'Имя мастера обязательно.', 'error');
        return;
    }
    
    $masters_table = $wpdb->prefix . 'barbershop_masters';
    
    $result = $wpdb->update(
        $masters_table,
        array(
            'name' => $name,
            'photo_url' => $photo_url,
            'bio' => $bio
        ),
        array('id' => $master_id),
        array('%s', '%s', '%s'),
        array('%d')
    );
    
    if ($result !== false) {
        add_settings_error('barbershop_masters', 'success', 'Мастер успешно обновлен!', 'updated');
    } else {
        add_settings_error('barbershop_masters', 'error', 'Ошибка при обновлении мастера.', 'error');
    }
    
    settings_errors('barbershop_masters');
}

/**
 * Delete master
 */
function barbershop_delete_master() {
    global $wpdb;
    
    if (!current_user_can('manage_options')) {
        wp_die(__('У вас нет прав для выполнения этого действия.'));
    }
    
    $master_id = intval($_POST['master_id']);
    
    $masters_table = $wpdb->prefix . 'barbershop_masters';
    
    // Also delete related schedules and bookings
    $schedules_table = $wpdb->prefix . 'barbershop_schedules';
    $bookings_table = $wpdb->prefix . 'barbershop_bookings';
    
    $wpdb->delete($schedules_table, array('master_id' => $master_id), array('%d'));
    $wpdb->delete($bookings_table, array('master_id' => $master_id), array('%d'));
    
    $result = $wpdb->delete(
        $masters_table,
        array('id' => $master_id),
        array('%d')
    );
    
    if ($result !== false) {
        add_settings_error('barbershop_masters', 'success', 'Мастер успешно удален!', 'updated');
    } else {
        add_settings_error('barbershop_masters', 'error', 'Ошибка при удалении мастера.', 'error');
    }
    
    settings_errors('barbershop_masters');
}

/**
 * Save new service
 */
function barbershop_save_service() {
    global $wpdb;
    
    if (!current_user_can('manage_options')) {
        wp_die(__('У вас нет прав для выполнения этого действия.'));
    }
    
    $name = sanitize_text_field($_POST['name']);
    $duration_min = intval($_POST['duration_min']);
    $price = floatval($_POST['price']);
    
    if (empty($name) || $duration_min <= 0 || $price < 0) {
        add_settings_error('barbershop_services', 'error', 'Все поля обязательны для заполнения.', 'error');
        return;
    }
    
    $services_table = $wpdb->prefix . 'barbershop_services';
    
    $result = $wpdb->insert(
        $services_table,
        array(
            'name' => $name,
            'duration_min' => $duration_min,
            'price' => $price
        ),
        array('%s', '%d', '%f')
    );
    
    if ($result !== false) {
        add_settings_error('barbershop_services', 'success', 'Услуга успешно добавлена!', 'updated');
    } else {
        add_settings_error('barbershop_services', 'error', 'Ошибка при добавлении услуги.', 'error');
    }
    
    settings_errors('barbershop_services');
}

/**
 * Update existing service
 */
function barbershop_update_service() {
    global $wpdb;
    
    if (!current_user_can('manage_options')) {
        wp_die(__('У вас нет прав для выполнения этого действия.'));
    }
    
    $service_id = intval($_POST['service_id']);
    $name = sanitize_text_field($_POST['name']);
    $duration_min = intval($_POST['duration_min']);
    $price = floatval($_POST['price']);
    
    if (empty($name) || $duration_min <= 0 || $price < 0) {
        add_settings_error('barbershop_services', 'error', 'Все поля обязательны для заполнения.', 'error');
        return;
    }
    
    $services_table = $wpdb->prefix . 'barbershop_services';
    
    $result = $wpdb->update(
        $services_table,
        array(
            'name' => $name,
            'duration_min' => $duration_min,
            'price' => $price
        ),
        array('id' => $service_id),
        array('%s', '%d', '%f'),
        array('%d')
    );
    
    if ($result !== false) {
        add_settings_error('barbershop_services', 'success', 'Услуга успешно обновлена!', 'updated');
    } else {
        add_settings_error('barbershop_services', 'error', 'Ошибка при обновлении услуги.', 'error');
    }
    
    settings_errors('barbershop_services');
}

/**
 * Delete service
 */
function barbershop_delete_service() {
    global $wpdb;
    
    if (!current_user_can('manage_options')) {
        wp_die(__('У вас нет прав для выполнения этого действия.'));
    }
    
    $service_id = intval($_POST['service_id']);
    
    $services_table = $wpdb->prefix . 'barbershop_services';
    $bookings_table = $wpdb->prefix . 'barbershop_bookings';
    
    // Delete related bookings first
    $wpdb->delete($bookings_table, array('service_id' => $service_id), array('%d'));
    
    $result = $wpdb->delete(
        $services_table,
        array('id' => $service_id),
        array('%d')
    );
    
    if ($result !== false) {
        add_settings_error('barbershop_services', 'success', 'Услуга успешно удалена!', 'updated');
    } else {
        add_settings_error('barbershop_services', 'error', 'Ошибка при удалении услуги.', 'error');
    }
    
    settings_errors('barbershop_services');
}

/**
 * Display masters list
 */
function barbershop_display_masters_list() {
    global $wpdb;
    
    $masters_table = $wpdb->prefix . 'barbershop_masters';
    $masters = $wpdb->get_results("SELECT * FROM $masters_table ORDER BY name");
    
    echo '<div class="wrap">';
    echo '<h1>Мастера <a href="' . admin_url('admin.php?page=barbershop-masters&action=add') . '" class="button button-primary">Добавить мастера</a></h1>';
    
    if (count($masters) > 0) {
        echo '<table class="wp-list-table widefat fixed striped">';
        echo '<thead>';
        echo '<tr>';
        echo '<th>ID</th>';
        echo '<th>Имя</th>';
        echo '<th>Фото</th>';
        echo '<th>Описание</th>';
        echo '<th>Действия</th>';
        echo '</tr>';
        echo '</thead>';
        echo '<tbody>';
        
        foreach ($masters as $master) {
            echo '<tr>';
            echo '<td>' . esc_html($master->id) . '</td>';
            echo '<td>' . esc_html($master->name) . '</td>';
            echo '<td>';
            if (!empty($master->photo_url)) {
                echo '<img src="' . esc_url($master->photo_url) . '" width="50" height="50" style="object-fit: cover;" />';
            } else {
                echo 'Нет фото';
            }
            echo '</td>';
            echo '<td>' . esc_html(substr($master->bio, 0, 50)) . (strlen($master->bio) > 50 ? '...' : '') . '</td>';
            echo '<td>';
            echo '<a href="' . admin_url('admin.php?page=barbershop-masters&action=edit&master_id=' . $master->id) . '" class="button button-secondary">Редактировать</a> ';
            
            // Form for delete action
            echo '<form method="post" style="display:inline-block;" onsubmit="return confirm(\'Вы уверены, что хотите удалить этого мастера?\');">';
            wp_nonce_field('delete_master_' . $master->id, '_wpnonce');
            echo '<input type="hidden" name="action" value="delete_master" />';
            echo '<input type="hidden" name="master_id" value="' . $master->id . '" />';
            echo '<button type="submit" class="button button-delete">Удалить</button>';
            echo '</form>';
            echo '</td>';
            echo '</tr>';
        }
        
        echo '</tbody>';
        echo '</table>';
    } else {
        echo '<p>Мастеров пока нет. <a href="' . admin_url('admin.php?page=barbershop-masters&action=add') . '">Добавить первого мастера</a></p>';
    }
    
    echo '</div>';
}

/**
 * Display services list
 */
function barbershop_display_services_list() {
    global $wpdb;
    
    $services_table = $wpdb->prefix . 'barbershop_services';
    $services = $wpdb->get_results("SELECT * FROM $services_table ORDER BY name");
    
    echo '<div class="wrap">';
    echo '<h1>Услуги <a href="' . admin_url('admin.php?page=barbershop-services&action=add') . '" class="button button-primary">Добавить услугу</a></h1>';
    
    if (count($services) > 0) {
        echo '<table class="wp-list-table widefat fixed striped">';
        echo '<thead>';
        echo '<tr>';
        echo '<th>ID</th>';
        echo '<th>Название</th>';
        echo '<th>Продолжительность (мин)</th>';
        echo '<th>Цена</th>';
        echo '<th>Действия</th>';
        echo '</tr>';
        echo '</thead>';
        echo '<tbody>';
        
        foreach ($services as $service) {
            echo '<tr>';
            echo '<td>' . esc_html($service->id) . '</td>';
            echo '<td>' . esc_html($service->name) . '</td>';
            echo '<td>' . esc_html($service->duration_min) . '</td>';
            echo '<td>' . esc_html(number_format($service->price, 2)) . '</td>';
            echo '<td>';
            echo '<a href="' . admin_url('admin.php?page=barbershop-services&action=edit&service_id=' . $service->id) . '" class="button button-secondary">Редактировать</a> ';
            
            // Form for delete action
            echo '<form method="post" style="display:inline-block;" onsubmit="return confirm(\'Вы уверены, что хотите удалить эту услугу?\');">';
            wp_nonce_field('delete_service_' . $service->id, '_wpnonce');
            echo '<input type="hidden" name="action" value="delete_service" />';
            echo '<input type="hidden" name="service_id" value="' . $service->id . '" />';
            echo '<button type="submit" class="button button-delete">Удалить</button>';
            echo '</form>';
            echo '</td>';
            echo '</tr>';
        }
        
        echo '</tbody>';
        echo '</table>';
    } else {
        echo '<p>Услуг пока нет. <a href="' . admin_url('admin.php?page=barbershop-services&action=add') . '">Добавить первую услугу</a></p>';
    }
    
    echo '</div>';
}

/**
 * Display master form
 */
function barbershop_display_master_form($master = null) {
    $title = $master ? 'Редактировать мастера' : 'Добавить мастера';
    $action = $master ? 'edit_master' : 'add_master';
    $nonce_action = $master ? 'edit_master_nonce' : 'add_master_nonce';
    
    $master_id = $master ? $master->id : '';
    $name = $master ? $master->name : '';
    $photo_url = $master ? $master->photo_url : '';
    $bio = $master ? $master->bio : '';
    
    echo '<div class="wrap">';
    echo '<h1>' . esc_html($title) . '</h1>';
    
    echo '<form method="post">';
    wp_nonce_field($nonce_action, '_wpnonce');
    echo '<input type="hidden" name="action" value="' . $action . '" />';
    
    if ($master) {
        echo '<input type="hidden" name="master_id" value="' . esc_attr($master_id) . '" />';
    }
    
    echo '<table class="form-table">';
    echo '<tr>';
    echo '<th scope="row"><label for="name">Имя *</label></th>';
    echo '<td><input type="text" id="name" name="name" value="' . esc_attr($name) . '" class="regular-text" required /></td>';
    echo '</tr>';
    
    echo '<tr>';
    echo '<th scope="row"><label for="photo_url">URL фото</label></th>';
    echo '<td><input type="url" id="photo_url" name="photo_url" value="' . esc_url($photo_url) . '" class="regular-text" /></td>';
    echo '</tr>';
    
    echo '<tr>';
    echo '<th scope="row"><label for="bio">Описание</label></th>';
    echo '<td><textarea id="bio" name="bio" rows="5" cols="50" class="large-text">' . esc_textarea($bio) . '</textarea></td>';
    echo '</tr>';
    
    echo '</table>';
    
    echo '<p class="submit">';
    echo '<input type="submit" class="button button-primary" value="' . esc_html($title) . '" />';
    echo '<a href="' . admin_url('admin.php?page=barbershop-masters') . '" class="button button-secondary">Отмена</a>';
    echo '</p>';
    echo '</form>';
    
    echo '</div>';
}

/**
 * Display service form
 */
function barbershop_display_service_form($service = null) {
    $title = $service ? 'Редактировать услугу' : 'Добавить услугу';
    $action = $service ? 'edit_service' : 'add_service';
    $nonce_action = $service ? 'edit_service_nonce' : 'add_service_nonce';
    
    $service_id = $service ? $service->id : '';
    $name = $service ? $service->name : '';
    $duration_min = $service ? $service->duration_min : '';
    $price = $service ? $service->price : '';
    
    echo '<div class="wrap">';
    echo '<h1>' . esc_html($title) . '</h1>';
    
    echo '<form method="post">';
    wp_nonce_field($nonce_action, '_wpnonce');
    echo '<input type="hidden" name="action" value="' . $action . '" />';
    
    if ($service) {
        echo '<input type="hidden" name="service_id" value="' . esc_attr($service_id) . '" />';
    }
    
    echo '<table class="form-table">';
    echo '<tr>';
    echo '<th scope="row"><label for="name">Название *</label></th>';
    echo '<td><input type="text" id="name" name="name" value="' . esc_attr($name) . '" class="regular-text" required /></td>';
    echo '</tr>';
    
    echo '<tr>';
    echo '<th scope="row"><label for="duration_min">Продолжительность (мин) *</label></th>';
    echo '<td><input type="number" id="duration_min" name="duration_min" value="' . esc_attr($duration_min) . '" min="1" class="small-text" required /></td>';
    echo '</tr>';
    
    echo '<tr>';
    echo '<th scope="row"><label for="price">Цена *</label></th>';
    echo '<td><input type="number" id="price" name="price" value="' . esc_attr($price) . '" step="0.01" min="0" class="small-text" required /> руб.</td>';
    echo '</tr>';
    
    echo '</table>';
    
    echo '<p class="submit">';
    echo '<input type="submit" class="button button-primary" value="' . esc_html($title) . '" />';
    echo '<a href="' . admin_url('admin.php?page=barbershop-services') . '" class="button button-secondary">Отмена</a>';
    echo '</p>';
    echo '</form>';
    
    echo '</div>';
}
/**
 * Schedules page callback
 */
function barbershop_schedules_page() {
    // Handle form submissions
    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        if (isset($_POST['action'])) {
            if ($_POST['action'] === 'add_schedule' && wp_verify_nonce($_POST['_wpnonce'], 'add_schedule_nonce')) {
                barbershop_save_schedule();
            } elseif ($_POST['action'] === 'edit_schedule' && wp_verify_nonce($_POST['_wpnonce'], 'edit_schedule_nonce')) {
                barbershop_update_schedule();
            } elseif ($_POST['action'] === 'delete_schedule' && wp_verify_nonce($_POST['_wpnonce'], 'delete_schedule_' . $_POST['schedule_id'])) {
                barbershop_delete_schedule();
            }
        }
    }

    // Display the form based on action
    $action = isset($_GET['action']) ? $_GET['action'] : '';
    $schedule_id = isset($_GET['schedule_id']) ? intval($_GET['schedule_id']) : '';

    if ($action === 'add' || $action === 'edit') {
        if ($action === 'edit' && !empty($schedule_id)) {
            $schedule = barbershop_get_schedule_by_id($schedule_id);
            barbershop_display_schedule_form($schedule);
        } else {
            barbershop_display_schedule_form();
        }
    } else {
        barbershop_display_schedules_list();
    }
}

/**
 * Get schedule by ID
 */
function barbershop_get_schedule_by_id($id) {
    global $wpdb;
    $schedules_table = $wpdb->prefix . 'barbershop_schedules';
    
    return $wpdb->get_row($wpdb->prepare(
        "SELECT * FROM $schedules_table WHERE id = %d",
        $id
    ));
}

/**
 * Save new schedule
 */
function barbershop_save_schedule() {
    global $wpdb;
    
    if (!current_user_can('manage_options')) {
        wp_die(__('У вас нет прав для выполнения этого действия.'));
    }
    
    $master_id = intval($_POST['master_id']);
    $date = sanitize_text_field($_POST['date']);
    $start_time = sanitize_text_field($_POST['start_time']);
    $end_time = sanitize_text_field($_POST['end_time']);
    
    // Validate inputs
    if (empty($master_id) || empty($date) || empty($start_time) || empty($end_time)) {
        add_settings_error('barbershop_schedules', 'error', 'Все поля обязательны для заполнения.', 'error');
        return;
    }
    
    // Validate date format
    $date_obj = DateTime::createFromFormat('Y-m-d', $date);
    if (!$date_obj || $date_obj->format('Y-m-d') !== $date) {
        add_settings_error('barbershop_schedules', 'error', 'Неверный формат даты.', 'error');
        return;
    }
    
    // Validate time format
    $start_time_obj = DateTime::createFromFormat('H:i', $start_time);
    $end_time_obj = DateTime::createFromFormat('H:i', $end_time);
    if (!$start_time_obj || !$end_time_obj) {
        add_settings_error('barbershop_schedules', 'error', 'Неверный формат времени.', 'error');
        return;
    }
    
    // Validate that end time is after start time
    if (strtotime($end_time) <= strtotime($start_time)) {
        add_settings_error('barbershop_schedules', 'error', 'Время окончания должно быть позже времени начала.', 'error');
        return;
    }
    
    $schedules_table = $wpdb->prefix . 'barbershop_schedules';
    
    $result = $wpdb->insert(
        $schedules_table,
        array(
            'master_id' => $master_id,
            'date' => $date,
            'start_time' => $start_time,
            'end_time' => $end_time
        ),
        array('%d', '%s', '%s', '%s')
    );
    
    if ($result !== false) {
        add_settings_error('barbershop_schedules', 'success', 'Расписание успешно добавлено!', 'updated');
    } else {
        add_settings_error('barbershop_schedules', 'error', 'Ошибка при добавлении расписания.', 'error');
    }
    
    settings_errors('barbershop_schedules');
}

/**
 * Update existing schedule
 */
function barbershop_update_schedule() {
    global $wpdb;
    
    if (!current_user_can('manage_options')) {
        wp_die(__('У вас нет прав для выполнения этого действия.'));
    }
    
    $schedule_id = intval($_POST['schedule_id']);
    $master_id = intval($_POST['master_id']);
    $date = sanitize_text_field($_POST['date']);
    $start_time = sanitize_text_field($_POST['start_time']);
    $end_time = sanitize_text_field($_POST['end_time']);
    
    // Validate inputs
    if (empty($schedule_id) || empty($master_id) || empty($date) || empty($start_time) || empty($end_time)) {
        add_settings_error('barbershop_schedules', 'error', 'Все поля обязательны для заполнения.', 'error');
        return;
    }
    
    // Validate date format
    $date_obj = DateTime::createFromFormat('Y-m-d', $date);
    if (!$date_obj || $date_obj->format('Y-m-d') !== $date) {
        add_settings_error('barbershop_schedules', 'error', 'Неверный формат даты.', 'error');
        return;
    }
    
    // Validate time format
    $start_time_obj = DateTime::createFromFormat('H:i', $start_time);
    $end_time_obj = DateTime::createFromFormat('H:i', $end_time);
    if (!$start_time_obj || !$end_time_obj) {
        add_settings_error('barbershop_schedules', 'error', 'Неверный формат времени.', 'error');
        return;
    }
    
    // Validate that end time is after start time
    if (strtotime($end_time) <= strtotime($start_time)) {
        add_settings_error('barbershop_schedules', 'error', 'Время окончания должно быть позже времени начала.', 'error');
        return;
    }
    
    $schedules_table = $wpdb->prefix . 'barbershop_schedules';
    
    $result = $wpdb->update(
        $schedules_table,
        array(
            'master_id' => $master_id,
            'date' => $date,
            'start_time' => $start_time,
            'end_time' => $end_time
        ),
        array('id' => $schedule_id),
        array('%d', '%s', '%s', '%s'),
        array('%d')
    );
    
    if ($result !== false) {
        add_settings_error('barbershop_schedules', 'success', 'Расписание успешно обновлено!', 'updated');
    } else {
        add_settings_error('barbershop_schedules', 'error', 'Ошибка при обновлении расписания.', 'error');
    }
    
    settings_errors('barbershop_schedules');
}

/**
 * Delete schedule
 */
function barbershop_delete_schedule() {
    global $wpdb;
    
    if (!current_user_can('manage_options')) {
        wp_die(__('У вас нет прав для выполнения этого действия.'));
    }
    
    $schedule_id = intval($_POST['schedule_id']);
    
    $schedules_table = $wpdb->prefix . 'barbershop_schedules';
    
    $result = $wpdb->delete(
        $schedules_table,
        array('id' => $schedule_id),
        array('%d')
    );
    
    if ($result !== false) {
        add_settings_error('barbershop_schedules', 'success', 'Расписание успешно удалено!', 'updated');
    } else {
        add_settings_error('barbershop_schedules', 'error', 'Ошибка при удалении расписания.', 'error');
    }
    
    settings_errors('barbershop_schedules');
}

/**
 * Display schedules list
 */
function barbershop_display_schedules_list() {
    global $wpdb;
    
    $schedules_table = $wpdb->prefix . 'barbershop_schedules';
    $masters_table = $wpdb->prefix . 'barbershop_masters';
    
    // Join with masters table to get master names
    $schedules = $wpdb->get_results("
        SELECT s.*, m.name as master_name 
        FROM $schedules_table s 
        LEFT JOIN $masters_table m ON s.master_id = m.id 
        ORDER BY s.date DESC, s.start_time ASC
    ");
    
    echo '<div class="wrap">';
    echo '<h1>Расписание <a href="' . admin_url('admin.php?page=barbershop-schedules&action=add') . '" class="button button-primary">Добавить расписание</a></h1>';
    
    if (count($schedules) > 0) {
        echo '<table class="wp-list-table widefat fixed striped">';
        echo '<thead>';
        echo '<tr>';
        echo '<th>ID</th>';
        echo '<th>Мастер</th>';
        echo '<th>Дата</th>';
        echo '<th>Время начала</th>';
        echo '<th>Время окончания</th>';
        echo '<th>Действия</th>';
        echo '</tr>';
        echo '</thead>';
        echo '<tbody>';
        
        foreach ($schedules as $schedule) {
            echo '<tr>';
            echo '<td>' . esc_html($schedule->id) . '</td>';
            echo '<td>' . esc_html($schedule->master_name ? $schedule->master_name : '(Мастер удален)') . '</td>';
            echo '<td>' . esc_html(date('d.m.Y', strtotime($schedule->date))) . '</td>';
            echo '<td>' . esc_html($schedule->start_time) . '</td>';
            echo '<td>' . esc_html($schedule->end_time) . '</td>';
            echo '<td>';
            echo '<a href="' . admin_url('admin.php?page=barbershop-schedules&action=edit&schedule_id=' . $schedule->id) . '" class="button button-secondary">Редактировать</a> ';
            
            // Form for delete action
            echo '<form method="post" style="display:inline-block;" onsubmit="return confirm(\'Вы уверены, что хотите удалить это расписание?\');">';
            wp_nonce_field('delete_schedule_' . $schedule->id, '_wpnonce');
            echo '<input type="hidden" name="action" value="delete_schedule" />';
            echo '<input type="hidden" name="schedule_id" value="' . $schedule->id . '" />';
            echo '<button type="submit" class="button button-delete">Удалить</button>';
            echo '</form>';
            echo '</td>';
            echo '</tr>';
        }
        
        echo '</tbody>';
        echo '</table>';
    } else {
        echo '<p>Расписания пока нет. <a href="' . admin_url('admin.php?page=barbershop-schedules&action=add') . '">Добавить первое расписание</a></p>';
    }
    
    echo '</div>';
}

/**
 * Display schedule form
 */
function barbershop_display_schedule_form($schedule = null) {
    global $wpdb;
    
    $title = $schedule ? 'Редактировать расписание' : 'Добавить расписание';
    $schedule_id = $schedule ? $schedule->id : '';
    $master_id = $schedule ? $schedule->master_id : '';
    $date = $schedule ? $schedule->date : '';
    $start_time = $schedule ? $schedule->start_time : '';
    $end_time = $schedule ? $schedule->end_time : '';
    
    $masters_table = $wpdb->prefix . 'barbershop_masters';
    $masters = $wpdb->get_results("SELECT id, name FROM $masters_table ORDER BY name");
    
    echo '<div class="wrap">';
    echo '<h1>' . esc_html($title) . '</h1>';
    
    echo '<form method="post" action="">';
    
    // Nonce field
    if ($schedule) {
        wp_nonce_field('edit_schedule_nonce', '_wpnonce');
        echo '<input type="hidden" name="action" value="edit_schedule" />';
        echo '<input type="hidden" name="schedule_id" value="' . esc_attr($schedule_id) . '" />';
    } else {
        wp_nonce_field('add_schedule_nonce', '_wpnonce');
        echo '<input type="hidden" name="action" value="add_schedule" />';
    }
    
    echo '<table class="form-table">';
    echo '<tr>';
    echo '<th scope="row"><label for="master_id">Мастер *</label></th>';
    echo '<td>';
    echo '<select id="master_id" name="master_id" required>';
    echo '<option value="">Выберите мастера</option>';
    foreach ($masters as $master) {
        $selected = selected($master_id, $master->id, false);
        echo '<option value="' . esc_attr($master->id) . '" ' . $selected . '>' . esc_html($master->name) . '</option>';
    }
    echo '</select>';
    echo '</td>';
    echo '</tr>';

    echo '<tr>';
    echo '<th scope="row"><label for="date">Дата *</label></th>';
    echo '<td><input type="date" id="date" name="date" value="' . esc_attr($date) . '" required /></td>';
    echo '</tr>';

    echo '<tr>';
    echo '<th scope="row"><label for="start_time">Время начала *</label></th>';
    echo '<td><input type="time" id="start_time" name="start_time" value="' . esc_attr($start_time) . '" required /></td>';
    echo '</tr>';

    echo '<tr>';
    echo '<th scope="row"><label for="end_time">Время окончания *</label></th>';
    echo '<td><input type="time" id="end_time" name="end_time" value="' . esc_attr($end_time) . '" required /></td>';
    echo '</tr>';

    echo '</table>';

    echo '<p class="submit">';
    echo '<input type="submit" class="button button-primary" value="' . esc_html($title) . '" />';
    echo '<a href="' . admin_url('admin.php?page=barbershop-schedules') . '" class="button button-secondary">Отмена</a>';
    echo '</p>';
    echo '</form>';

    echo '</div>';
}
