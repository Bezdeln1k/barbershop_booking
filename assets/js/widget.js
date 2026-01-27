document.addEventListener('DOMContentLoaded', function() {
    // DOM elements
    const mastersList = document.getElementById('masters-list');
    const bookingDate = document.getElementById('booking-date');
    const timeSlots = document.getElementById('time-slots');
    const bookingForm = document.getElementById('booking-form');
    const bsbMessage = document.getElementById('bsb-message');
    const bsbLoader = document.getElementById('bsb-loader');
    const step1 = document.getElementById('step1');
    const step2 = document.getElementById('step2');
    const step3 = document.getElementById('step3');

    // Selected values
    let selectedMasterId = null;
    let selectedSlot = null;

    // Initialize widget
    initWidget();

    function initWidget() {
        loadMasters();
        setupEventListeners();
    }

    function setupEventListeners() {
        // Date change event
        bookingDate.addEventListener('change', function() {
            if (selectedMasterId) {
                loadTimeSlots(selectedMasterId, this.value);
            }
        });

        // Form submission
        bookingForm.addEventListener('submit', function(e) {
            e.preventDefault();
            submitBooking();
        });
    }

    // Load masters from API
    function loadMasters() {
        showLoader();

        fetch(bsb_ajax.ajax_url + 'masters', {
            method: 'GET',
            headers: {
                'X-WP-Nonce': bsb_ajax.nonce,
                'Content-Type': 'application/json'
            }
        })
        .then(response => response.json())
        .then(data => {
            hideLoader();
            
            if (data && data.length > 0) {
                mastersList.innerHTML = '';
                
                data.forEach(master => {
                    const masterDiv = document.createElement('div');
                    masterDiv.className = 'master-option';
                    masterDiv.dataset.id = master.id;
                    masterDiv.innerHTML = `
                        <strong>${master.name}</strong>
                        ${master.bio ? `<br><small>${master.bio}</small>` : ''}
                    `;
                    
                    masterDiv.addEventListener('click', function() {
                        // Remove selected class from all masters
                        document.querySelectorAll('.master-option').forEach(el => {
                            el.classList.remove('selected');
                        });
                        
                        // Add selected class to clicked master
                        this.classList.add('selected');
                        
                        // Set selected master ID
                        selectedMasterId = parseInt(this.dataset.id);
                        
                        // Move to next step
                        step1.classList.add('hidden');
                        step2.classList.remove('hidden');
                        
                        // Set min date to today
                        const today = new Date().toISOString().split('T')[0];
                        bookingDate.min = today;
                    });
                    
                    mastersList.appendChild(masterDiv);
                });
            } else {
                showMessage('Нет доступных мастеров', 'error');
            }
        })
        .catch(error => {
            hideLoader();
            console.error('Error loading masters:', error);
            showMessage('Ошибка загрузки мастеров', 'error');
        });
    }

    // Load time slots from API
    function loadTimeSlots(masterId, date) {
        if (!masterId || !date) {
            showMessage('Выберите мастера и дату', 'error');
            return;
        }

        showLoader();

        fetch(`${bsb_ajax.ajax_url}slots?master_id=${masterId}&date=${date}`, {
            method: 'GET',
            headers: {
                'X-WP-Nonce': bsb_ajax.nonce,
                'Content-Type': 'application/json'
            }
        })
        .then(response => response.json())
        .then(data => {
            hideLoader();
            
            timeSlots.innerHTML = '';
            
            if (data && data.length > 0) {
                data.forEach(slot => {
                    const slotDiv = document.createElement('div');
                    slotDiv.className = slot.available ? 'time-slot' : 'time-slot booked';
                    slotDiv.dataset.time = slot.time;
                    slotDiv.textContent = slot.time;
                    
                    if (slot.available) {
                        slotDiv.addEventListener('click', function() {
                            // Remove selected class from all slots
                            document.querySelectorAll('.time-slot:not(.booked)').forEach(el => {
                                el.classList.remove('selected');
                            });
                            
                            // Add selected class to clicked slot
                            this.classList.add('selected');
                            
                            // Set selected slot
                            selectedSlot = this.dataset.time;
                        });
                    }
                    
                    timeSlots.appendChild(slotDiv);
                });
            } else {
                showMessage('Нет доступных слотов на выбранную дату', 'error');
            }
        })
        .catch(error => {
            hideLoader();
            console.error('Error loading time slots:', error);
            showMessage('Ошибка загрузки временных слотов', 'error');
        });
    }

    // Submit booking to API
    function submitBooking() {
        const clientName = document.getElementById('client-name').value.trim();
        const clientPhone = document.getElementById('client-phone').value.trim();

        if (!selectedMasterId || !bookingDate.value || !selectedSlot) {
            showMessage('Пожалуйста, заполните все поля и выберите мастера, дату и время', 'error');
            return;
        }

        if (!clientName || !clientPhone) {
            showMessage('Пожалуйста, введите ваше имя и телефон', 'error');
            return;
        }

        showLoader();

        const bookingData = {
            master_id: selectedMasterId,
            service_id: 1, // Using default service ID for now
            client_name: clientName,
            client_phone: clientPhone,
            datetime: `${bookingDate.value} ${selectedSlot}`
        };

        fetch(bsb_ajax.ajax_url + 'book', {
            method: 'POST',
            headers: {
                'X-WP-Nonce': bsb_ajax.nonce,
                'Content-Type': 'application/json'
            },
            body: JSON.stringify(bookingData)
        })
        .then(response => response.json())
        .then(data => {
            hideLoader();
            
            if (data.success) {
                showMessage('Бронирование успешно создано!', 'success');
                
                // Reset form and go back to first step after delay
                setTimeout(() => {
                    resetWidget();
                }, 3000);
            } else {
                if (data.data && data.data.message) {
                    showMessage(data.data.message, 'error');
                } else {
                    showMessage('Ошибка при создании бронирования', 'error');
                }
            }
        })
        .catch(error => {
            hideLoader();
            console.error('Error submitting booking:', error);
            showMessage('Ошибка при отправке запроса', 'error');
        });
    }

    // Show loader
    function showLoader() {
        bsbLoader.classList.remove('hidden');
    }

    // Hide loader
    function hideLoader() {
        bsbLoader.classList.add('hidden');
    }

    // Show message
    function showMessage(message, type) {
        bsbMessage.textContent = message;
        bsbMessage.className = type; // 'success' or 'error'
        
        // Auto-hide success messages after 5 seconds
        if (type === 'success') {
            setTimeout(() => {
                bsbMessage.classList.add('hidden');
            }, 5000);
        }
    }

    // Reset widget to initial state
    function resetWidget() {
        // Clear selections
        selectedMasterId = null;
        selectedSlot = null;
        
        // Reset forms
        bookingForm.reset();
        
        // Clear displayed elements
        mastersList.innerHTML = '';
        timeSlots.innerHTML = '';
        
        // Reset visibility
        step1.classList.remove('hidden');
        step2.classList.add('hidden');
        step3.classList.add('hidden');
        
        // Clear message
        bsbMessage.classList.add('hidden');
    }
});