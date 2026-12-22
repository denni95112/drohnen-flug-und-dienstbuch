// Add Simulator Hours JavaScript with API integration

// Get CSRF token
function getCsrfToken() {
    const csrfInput = document.querySelector('input[name="csrf_token"]');
    return csrfInput ? csrfInput.value : '';
}

// Generate unique request ID
function generateRequestId() {
    return Date.now().toString(36) + Math.random().toString(36).substring(2);
}

// Show message
function showMessage(message, type = 'success') {
    const container = document.getElementById(type === 'success' ? 'success-container' : 'error-container');
    if (container) {
        container.textContent = message;
        container.style.display = 'block';
        setTimeout(() => {
            container.style.display = 'none';
        }, 5000);
    }
}

// Escape HTML
function escapeHtml(text) {
    const div = document.createElement('div');
    div.textContent = text;
    return div.innerHTML;
}

// Load active pilots (the API leaves out disabled pilots by default)
async function loadPilots() {
    const container = document.getElementById('pilots-checkbox-container');
    const loading = document.getElementById('loading-pilots');
    
    if (loading) loading.style.display = 'block';
    
    try {
        const basePath = window.basePath || '';
        const response = await fetch(`${basePath}api/pilots.php?action=list`);
        const data = await response.json();
        
        if (data.success && container) {
            container.innerHTML = '';
            data.data.pilots.forEach(pilot => {
                const div = document.createElement('div');
                div.className = 'checkbox-group';
                div.innerHTML = `
                    <label for="pilot_${pilot.id}">${escapeHtml(pilot.name)}</label>
                    <input type="checkbox" id="pilot_${pilot.id}" name="pilot_ids[]" value="${pilot.id}">
                `;
                container.appendChild(div);
            });
        } else {
            showMessage(data.error || 'Fehler beim Laden der Piloten', 'error');
        }
    } catch (error) {
        console.error('Error loading pilots:', error);
        showMessage('Fehler beim Laden der Piloten', 'error');
    } finally {
        if (loading) loading.style.display = 'none';
    }
}

// Submit simulator session
async function submitSimHours(e) {
    e.preventDefault();
    
    const simStartDate = document.getElementById('sim_start_date').value;
    const durationMinutes = parseInt(document.getElementById('duration_minutes').value);
    const pilotCheckboxes = document.querySelectorAll('input[name="pilot_ids[]"]:checked');
    const pilotIds = Array.from(pilotCheckboxes).map(cb => parseInt(cb.value));
    
    // Hide messages from the previous attempt
    document.getElementById('error-container').style.display = 'none';
    document.getElementById('success-container').style.display = 'none';
    
    // Validation
    if (!simStartDate || !durationMinutes || durationMinutes <= 0) {
        showMessage('Bitte füllen Sie alle erforderlichen Felder aus.', 'error');
        return;
    }
    
    if (pilotIds.length === 0) {
        showMessage('Bitte mindestens einen Piloten auswählen.', 'error');
        return;
    }
    
    const submitBtn = document.querySelector('#add-sim-form button[type="submit"]');
    const originalText = submitBtn.textContent;
    submitBtn.disabled = true;
    submitBtn.textContent = 'Wird gespeichert...';
    
    try {
        const basePath = window.basePath || '';
        const response = await fetch(`${basePath}api/flights.php?action=create_sim`, {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
            },
            body: JSON.stringify({
                sim_start_date: simStartDate,
                duration_minutes: durationMinutes,
                pilot_ids: pilotIds,
                request_id: generateRequestId(),
                csrf_token: getCsrfToken()
            })
        });
        
        const data = await response.json();
        
        if (data.success) {
            showMessage(data.message, 'success');
            // Also unchecks all pilots
            document.getElementById('add-sim-form').reset();
        } else {
            showMessage(data.error || 'Fehler beim Speichern der Simulatorzeit.', 'error');
        }
    } catch (error) {
        console.error('Error submitting simulator hours:', error);
        showMessage('Fehler beim Speichern der Simulatorzeit: ' + error.message, 'error');
    } finally {
        submitBtn.disabled = false;
        submitBtn.textContent = originalText;
    }
}

// Initialize
document.addEventListener('DOMContentLoaded', function() {
    loadPilots();
    
    const form = document.getElementById('add-sim-form');
    if (form) {
        form.addEventListener('submit', submitSimHours);
    }
});
