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
let messageTimer = null;

function showMessage(message, type = 'success') {
    hideMessages();
    const container = document.getElementById(type === 'success' ? 'success-container' : 'error-container');
    container.textContent = message;
    container.style.display = 'block';
    // Errors stay until the next attempt
    if (type === 'success') messageTimer = setTimeout(hideMessages, 5000);
}

function hideMessages() {
    clearTimeout(messageTimer);
    document.getElementById('error-container').style.display = 'none';
    document.getElementById('success-container').style.display = 'none';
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
            container.innerHTML = data.data.pilots.map(pilot => `
                <label class="chip"><input type="checkbox" id="pilot_${pilot.id}" name="pilot_ids[]" value="${pilot.id}"><span>${escapeHtml(pilot.name)}</span></label>`).join('') ||
                '<p class="sub">Noch keine Piloten angelegt. <a href="manage_pilots.php">Pilot anlegen</a></p>';
            updateSubmitButton();
        } else {
            showMessage(data.error || 'Die Piloten konnten nicht geladen werden. Bitte Seite neu laden.', 'error');
        }
    } catch (error) {
        console.error('Error loading pilots:', error);
        showMessage('Die Piloten konnten nicht geladen werden. Bitte Seite neu laden.', 'error');
    } finally {
        if (loading) loading.style.display = 'none';
    }
}

// ---- Start time, duration and button text ----
let startIsPreset = true;

// Sessions are usually entered right after they ended
function presetStart() {
    if (!startIsPreset) return;
    const start = new Date(Date.now() - (getDuration() || 0) * 60000);
    start.setMinutes(Math.floor(start.getMinutes() / 5) * 5);
    const pad = number => String(number).padStart(2, '0');
    document.getElementById('sim_start_date').value =
        `${start.getFullYear()}-${pad(start.getMonth() + 1)}-${pad(start.getDate())}T${pad(start.getHours())}:${pad(start.getMinutes())}`;
}

// Whole minutes from 1 to 1440, otherwise null
function getDuration() {
    const minutes = Number(document.getElementById('duration_minutes').value);
    return Number.isInteger(minutes) && minutes >= 1 && minutes <= 1440 ? minutes : null;
}

function getPilotIds() {
    return Array.from(document.querySelectorAll('input[name="pilot_ids[]"]:checked')).map(cb => parseInt(cb.value));
}

function updateSubmitButton() {
    const button = document.querySelector('#add-sim-form button[type="submit"]');
    const minutes = getDuration();
    const pilots = getPilotIds().length;
    button.disabled = !minutes || !pilots;
    button.textContent = !minutes ? 'Dauer von 1 bis 1440 Minuten angeben'
        : !pilots ? 'Mindestens einen Piloten wählen'
        : `${minutes} ${minutes === 1 ? 'Minute' : 'Minuten'} für ${pilots} Piloten speichern`;
}

function chooseDuration(event) {
    const input = document.getElementById('duration_minutes');
    const other = event.target.value === 'other';
    document.getElementById('duration-other').hidden = !other;
    if (other) {
        input.focus();
        input.select();
    } else {
        input.value = event.target.value;
    }
}

// Submit simulator session
async function submitSimHours(e) {
    e.preventDefault();
    
    const simStartDate = document.getElementById('sim_start_date').value;
    const durationMinutes = getDuration();
    const pilotIds = getPilotIds();
    
    hideMessages();
    
    // Validation
    if (!simStartDate) {
        showMessage('Bitte Datum und Uhrzeit für den Beginn angeben.', 'error');
        return;
    }
    if (!durationMinutes || pilotIds.length === 0) {
        updateSubmitButton();
        return;
    }
    
    const submitBtn = document.querySelector('#add-sim-form button[type="submit"]');
    submitBtn.disabled = true;
    submitBtn.textContent = 'Wird gespeichert…';
    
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
            document.getElementById('duration-other').hidden = true;
            startIsPreset = true;
            presetStart();
        } else {
            showMessage(data.error || 'Die Simulatorzeit konnte nicht gespeichert werden.', 'error');
        }
    } catch (error) {
        console.error('Error submitting simulator hours:', error);
        showMessage('Keine Verbindung zum Server. Die Simulatorzeit wurde nicht gespeichert.', 'error');
    } finally {
        updateSubmitButton();
    }
}

// Initialize
document.addEventListener('DOMContentLoaded', function() {
    const form = document.getElementById('add-sim-form');
    // Browsers may restore old field values after a reload
    form.reset();
    presetStart();
    loadPilots();
    
    document.getElementById('duration-chips').addEventListener('change', chooseDuration);
    document.getElementById('sim_start_date').addEventListener('input', () => { startIsPreset = false; });
    form.addEventListener('input', () => {
        presetStart();
        updateSubmitButton();
    });
    form.addEventListener('change', () => {
        presetStart();
        updateSubmitButton();
    });
    form.addEventListener('submit', submitSimHours);
    
    // The app may have been open in the background for hours
    document.addEventListener('visibilitychange', () => {
        if (!document.hidden) presetStart();
    });
});
