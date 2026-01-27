jQuery(document).ready(function($) {
    // Confirm deletion for masters
    $('.master-delete-form').on('submit', function(e) {
        if (!confirm('Вы уверены, что хотите удалить этого мастера?')) {
            e.preventDefault();
        }
    });

    // Confirm deletion for services
    $('.service-delete-form').on('submit', function(e) {
        if (!confirm('Вы уверены, что хотите удалить эту услугу?')) {
            e.preventDefault();
        }
    });
});