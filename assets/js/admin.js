// Admin JavaScript for Barber Shop Booking plugin

jQuery(document).ready(function($) {
    // Confirmation for delete actions
    $(form[method="post"]).on(submit, function(e) {
        if ($(this).find(input[name="action"][value^="delete"]).length) {
            return confirm(Вы уверены, что хотите выполнить это действие?);
        }
    });
    
    // Form validation
    $(form[method="post"]).on(submit, function(e) {
        var form = $(this);
        var action = form.find(input[name="action"]).val();
        
        // Validation for master form
        if (action === add_master || action === edit_master) {
            var name = form.find(#name).val();
            if (!name.trim()) {
                alert(Пожалуйста, введите имя мастера.);
                form.find(#name).focus();
                return false;
            }
        }
        
        // Validation for service form
        if (action === add_service || action === edit_service) {
            var name = form.find(#name).val();
            var duration = form.find(#duration_min).val();
            var price = form.find(#price).val();
            
            if (!name.trim()) {
                alert(Пожалуйста, введите название услуги.);
                form.find(#name).focus();
                return false;
            }
            
            if (!duration || duration <= 0) {
                alert(Пожалуйста, введите корректную продолжительность услуги.);
                form.find(#duration_min).focus();
                return false;
            }
            
            if (price < 0) {
                alert(Пожалуйста, введите корректную цену услуги.);
                form.find(#price).focus();
                return false;
            }
        }
    });
});
