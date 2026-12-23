// Add Events JavaScript with API integration

// Get CSRF token
function getCsrfToken() {
    const csrfInput = document.querySelector('input[name="csrf_token"]');
    return csrfInput ? csrfInput.value : '';
}

// Generate unique request ID
function generateRequestId() {
    return Date.now().toString(36) + Math.random().toString(36).substring(2);
}

// Show message next to the submit button; it stays until the next attempt
function showMessage(message, type = 'success') {
    hideMessages();
    const container = document.getElementById(type === 'success' ? 'success-container' : 'error-container');
    container.textContent = message;
    container.style.display = 'block';
}

function hideMessages() {
    ['success-container', 'error-container'].forEach(id => {
        document.getElementById(id).style.display = 'none';
    });
}

// Escape HTML
function escapeHtml(text) {
    const div = document.createElement('div');
    div.textContent = text;
    return div.innerHTML;
}

// Load pilots
async function loadPilots() {
    const container = document.getElementById('pilots-checkbox-container');
    const loading = document.getElementById('loading-pilots');
    
    if (loading) loading.style.display = 'block';
    
    try {
        const basePath = window.basePath || '';
        const response = await fetch(`${basePath}api/pilots.php?action=list`);
        const data = await response.json();
        
        if (!data.success) throw new Error(data.error || 'Unbekannter Fehler');
        container.innerHTML = data.data.pilots.map(pilot => `
            <label class="chip"><input type="checkbox" id="pilot_${pilot.id}" name="pilot_ids[]" value="${pilot.id}"><span>${escapeHtml(pilot.name)}</span></label>`).join('') ||
            '<p class="sub">Noch keine Piloten angelegt. <a href="manage_pilots.php">Pilot anlegen</a></p>';
    } catch (error) {
        console.error('Error loading pilots:', error);
        showMessage('Die Piloten konnten nicht geladen werden. Lade die Seite neu.', 'error');
    } finally {
        if (loading) loading.style.display = 'none';
    }
}

// Submit event form
async function submitEvent(e) {
    e.preventDefault();
    hideMessages();
    
    const eventStartDate = document.getElementById('event_start_date').value;
    const eventEndDate = document.getElementById('event_end_date').value;
    const typeInput = document.querySelector('input[name="type_id"]:checked');
    const typeId = typeInput ? typeInput.value : '';
    const notes = document.getElementById('notes').value.trim();
    
    // Get selected pilot IDs
    const pilotCheckboxes = document.querySelectorAll('input[name="pilot_ids[]"]:checked');
    const pilotIds = Array.from(pilotCheckboxes).map(cb => parseInt(cb.value));
    
    // Validation
    const missing = [
        [eventStartDate, 'Beginn'], [eventEndDate, 'Ende'], [typeId, 'Typ'],
        [notes, 'Notizen'], [pilotIds.length, 'Teilnehmer']
    ].filter(([value]) => !value).map(([, label]) => label);
    if (missing.length) {
        showMessage('Es fehlt noch: ' + missing.join(', ') + '.', 'error');
        return;
    }
    
    if (new Date(eventEndDate) <= new Date(eventStartDate)) {
        showMessage('Das Ende muss nach dem Beginn liegen.', 'error');
        return;
    }
    
    const requestId = generateRequestId();
    const submitBtn = document.querySelector('#add-event-form button[type="submit"]');
    const originalText = submitBtn.textContent;
    submitBtn.disabled = true;
    submitBtn.textContent = 'Wird gespeichert…';
    
    try {
        const basePath = window.basePath || '';
        const response = await fetch(`${basePath}api/events.php?action=create`, {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
            },
            body: JSON.stringify({
                event_start_date: eventStartDate,
                event_end_date: eventEndDate,
                type_id: parseInt(typeId),
                notes: notes,
                pilot_ids: pilotIds,
                request_id: requestId,
                csrf_token: getCsrfToken()
            })
        });
        
        const data = await response.json();
        
        if (data.success) {
            showMessage('Der Dienst ist im Dienstbuch eingetragen.', 'success');
            // Reset form
            document.getElementById('add-event-form').reset();
        } else {
            showMessage(data.error || 'Der Dienst wurde nicht gespeichert. Versuche es noch einmal.', 'error');
        }
    } catch (error) {
        console.error('Error submitting event:', error);
        showMessage('Der Dienst wurde nicht gespeichert. Prüfe die Verbindung und versuche es noch einmal.', 'error');
    } finally {
        submitBtn.disabled = false;
        submitBtn.textContent = originalText;
    }
}

// Initialize
document.addEventListener('DOMContentLoaded', function() {
    // Load pilots
    loadPilots();
    
    // Handle form submission
    const form = document.getElementById('add-event-form');
    if (form) {
        form.addEventListener('submit', submitEvent);
    }
});
