// API Base URL
const API_URL = 'api/api.php';

// Utility function to show messages
function showMessage(elementId, message, isSuccess) {
    const element = document.getElementById(elementId);
    element.textContent = message;
    element.className = 'message ' + (isSuccess ? 'success' : 'error');
    setTimeout(() => {
        element.className = 'message';
    }, 5000);
}

// Create Event Form Handler
document.getElementById('createEventForm').addEventListener('submit', async function(e) {
    e.preventDefault();
    
    const formData = {
        event_name: document.getElementById('eventName').value,
        total_seats: document.getElementById('totalSeats').value,
        event_date: document.getElementById('eventDate').value
    };
    
    try {
        const response = await fetch(API_URL + '?action=create_event', {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json'
            },
            body: JSON.stringify(formData)
        });
        
        const result = await response.json();
        
        if (result.success) {
            showMessage('createEventMessage', result.message, true);
            this.reset();
            loadEvents(); // Refresh events list
            loadEventSelects(); // Refresh select dropdowns
        } else {
            showMessage('createEventMessage', result.message, false);
        }
    } catch (error) {
        showMessage('createEventMessage', 'Error: ' + error.message, false);
    }
});

// Register Form Handler
document.getElementById('registerForm').addEventListener('submit', async function(e) {
    e.preventDefault();
    
    const formData = {
        user_name: document.getElementById('userName').value,
        event_id: document.getElementById('eventId').value
    };
    
    try {
        const response = await fetch(API_URL + '?action=register', {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json'
            },
            body: JSON.stringify(formData)
        });
        
        const result = await response.json();
        
        if (result.success) {
            showMessage('registerMessage', result.message, true);
            this.reset();
            loadEvents(); // Refresh events list to show updated seat count
        } else {
            showMessage('registerMessage', result.message, false);
        }
    } catch (error) {
        showMessage('registerMessage', 'Error: ' + error.message, false);
    }
});

// Cancel Registration Form Handler
document.getElementById('cancelForm').addEventListener('submit', async function(e) {
    e.preventDefault();
    
    const formData = {
        registration_id: document.getElementById('registrationId').value
    };
    
    try {
        const response = await fetch(API_URL + '?action=cancel_registration', {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json'
            },
            body: JSON.stringify(formData)
        });
        
        const result = await response.json();
        
        if (result.success) {
            showMessage('cancelMessage', result.message, true);
            this.reset();
            loadEvents(); // Refresh events list
        } else {
            showMessage('cancelMessage', result.message, false);
        }
    } catch (error) {
        showMessage('cancelMessage', 'Error: ' + error.message, false);
    }
});

// Load Events Function
async function loadEvents() {
    const upcomingOnly = document.getElementById('upcomingOnly').checked;
    let url = API_URL + '?action=view_events';
    
    if (upcomingOnly) {
        url += '&upcoming=true';
    }
    
    try {
        const response = await fetch(url);
        const result = await response.json();
        
        if (result.success) {
            displayEvents(result.data);
        } else {
            document.getElementById('eventsList').innerHTML = '<p class="no-events">Error loading events: ' + result.message + '</p>';
        }
    } catch (error) {
        document.getElementById('eventsList').innerHTML = '<p class="no-events">Error: ' + error.message + '</p>';
    }
}

// Display Events Function
function displayEvents(events) {
    const container = document.getElementById('eventsList');
    
    if (events.length === 0) {
        container.innerHTML = '<p class="no-events">No events found.</p>';
        return;
    }
    
    let html = '';
    events.forEach(event => {
        html += `
            <div class="event-card">
                <h3>${escapeHtml(event.name)}</h3>
                <p><strong>Event ID:</strong> ${escapeHtml(event.id)}</p>
                <p><strong>Date:</strong> ${escapeHtml(event.event_date)}</p>
                <p><strong>Total Seats:</strong> ${event.total_seats}</p>
                <p class="seats-info"><strong>Available Seats:</strong> ${event.available_seats}</p>
                <p><strong>Total Registrations:</strong> ${event.total_registrations}</p>
            </div>
        `;
    });
    
    container.innerHTML = html;
}

// Load Event Selects Function
async function loadEventSelects() {
    try {
        const response = await fetch(API_URL + '?action=view_events');
        const result = await response.json();
        
        if (result.success) {
            const registerSelect = document.getElementById('eventId');
            const viewSelect = document.getElementById('viewEventId');
            
            let options = '<option value="">Select an event</option>';
            result.data.forEach(event => {
                const availableSeats = event.available_seats;
                const disabled = availableSeats <= 0 ? 'disabled' : '';
                options += `<option value="${escapeHtml(event.id)}" ${disabled}>${escapeHtml(event.name)} (${availableSeats} seats available)</option>`;
            });
            
            registerSelect.innerHTML = options;
            viewSelect.innerHTML = options;
        }
    } catch (error) {
        console.error('Error loading event selects:', error);
    }
}

// View Registrations Function
async function viewRegistrations() {
    const eventId = document.getElementById('viewEventId').value;
    
    if (!eventId) {
        alert('Please select an event first');
        return;
    }
    
    try {
        const response = await fetch(API_URL + '?action=get_registrations&event_id=' + encodeURIComponent(eventId));
        const result = await response.json();
        
        if (result.success) {
            displayRegistrations(result.data);
        } else {
            document.getElementById('registrationsList').innerHTML = '<p class="no-events">Error: ' + result.message + '</p>';
        }
    } catch (error) {
        document.getElementById('registrationsList').innerHTML = '<p class="no-events">Error: ' + error.message + '</p>';
    }
}

// Display Registrations Function
function displayRegistrations(registrations) {
    const container = document.getElementById('registrationsList');
    
    if (registrations.length === 0) {
        container.innerHTML = '<p class="no-events">No registrations found for this event.</p>';
        return;
    }
    
    let html = '<h3>Active Registrations</h3>';
    registrations.forEach(reg => {
        html += `
            <div class="registration-item">
                <p><strong>Registration ID:</strong> ${escapeHtml(reg.id)}</p>
                <p><strong>User Name:</strong> ${escapeHtml(reg.user_name)}</p>
                <p><strong>Registered At:</strong> ${escapeHtml(reg.registered_at)}</p>
            </div>
        `;
    });
    
    container.innerHTML = html;
}

// Utility function to escape HTML (prevent XSS)
function escapeHtml(text) {
    if (!text) return '';
    const div = document.createElement('div');
    div.textContent = text;
    return div.innerHTML;
}

// Event Listeners
document.getElementById('refreshEvents').addEventListener('click', loadEvents);
document.getElementById('upcomingOnly').addEventListener('change', loadEvents);
document.getElementById('viewRegistrations').addEventListener('click', viewRegistrations);

// Initialize on page load
document.addEventListener('DOMContentLoaded', function() {
    loadEvents();
    loadEventSelects();
});
