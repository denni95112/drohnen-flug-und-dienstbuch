// Flights: search in the page and edit dialog for admins

// Get CSRF token
function getCsrfToken() {
    const csrfInput = document.querySelector('input[name="csrf_token"]');
    return csrfInput ? csrfInput.value : '';
}

// Seconds as "21 min" or "1:32 h" (same rule as formatDuration in view_flights.php)
function formatDuration(seconds) {
    const minutes = Math.floor(seconds / 60);
    return minutes < 60 ? `${minutes} min` : `${Math.floor(minutes / 60)}:${String(minutes % 60).padStart(2, '0')} h`;
}

// Every word must occur, so "jana mavic" finds Jana's flights with the Mavic
function filterFlights() {
    const words = document.getElementById('flight-search').value.toLowerCase().split(/\s+/).filter(Boolean);
    let anyVisible = false;
    
    document.querySelectorAll('.flight-day').forEach(day => {
        let seconds = 0;
        let dayVisible = false;
        day.querySelectorAll('.flight-row').forEach(row => {
            const text = row.dataset.search.toLowerCase();
            row.hidden = !words.every(word => text.includes(word));
            if (row.hidden) return;
            dayVisible = true;
            seconds += Number(row.dataset.seconds);
        });
        day.hidden = !dayVisible;
        day.querySelector('.day-total').textContent = seconds > 0 ? formatDuration(seconds) : '';
        anyVisible = anyVisible || dayVisible;
    });
    document.getElementById('no-match').hidden = anyVisible || words.length === 0 || !document.querySelector('.flight-day');
}

// ---- Edit dialog ----
let editOpener = null;

function showEditError(message) {
    const box = document.getElementById('edit-error');
    box.textContent = message;
    box.hidden = !message;
}

function openEditFlightModal(button) {
    editOpener = button;
    showEditError('');
    document.getElementById('edit_flight_id').value = button.dataset.flightId;
    document.getElementById('edit_flight_end_date').value = button.dataset.flightEndDate;
    
    // Simulator sessions are stored with battery number 0 (no battery)
    const hasBattery = button.dataset.batteryNumber !== '0';
    const batteryInput = document.getElementById('edit_battery_number');
    batteryInput.value = hasBattery ? button.dataset.batteryNumber : '';
    batteryInput.disabled = !hasBattery;
    document.getElementById('edit_battery_group').style.display = hasBattery ? '' : 'none';
    
    document.getElementById('editFlightModal').style.display = 'block';
    document.getElementById('edit_flight_end_date').focus();
}

function closeEditFlightModal() {
    document.getElementById('editFlightModal').style.display = 'none';
    if (editOpener) editOpener.focus();
    editOpener = null;
}

async function updateFlight(event) {
    event.preventDefault();
    const flightEndDate = document.getElementById('edit_flight_end_date').value;
    const batteryInput = document.getElementById('edit_battery_number');
    const batteryNumber = batteryInput.disabled ? null : parseInt(batteryInput.value);
    
    if (!flightEndDate) {
        showEditError('Bitte Datum und Uhrzeit für das Ende angeben.');
        return;
    }
    if (batteryNumber !== null && !(batteryNumber > 0)) {
        showEditError('Bitte eine Akku-Nummer ab 1 angeben.');
        return;
    }
    
    const submitBtn = document.querySelector('#editFlightForm button[type="submit"]');
    submitBtn.disabled = true;
    try {
        const response = await fetch(`${window.basePath || ''}api/flights.php?action=update`, {
            method: 'POST',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify({
                id: parseInt(document.getElementById('edit_flight_id').value),
                flight_end_date: flightEndDate,
                battery_number: batteryNumber,
                csrf_token: getCsrfToken()
            })
        });
        const data = await response.json();
        
        if (data.success) {
            window.location.reload();
        } else {
            showEditError(data.error || 'Der Flug konnte nicht gespeichert werden.');
        }
    } catch (error) {
        console.error('Error updating flight:', error);
        showEditError('Keine Verbindung zum Server. Der Flug wurde nicht geändert.');
    } finally {
        submitBtn.disabled = false;
    }
}

document.addEventListener('DOMContentLoaded', function() {
    document.getElementById('flight-search').addEventListener('input', filterFlights);
    document.getElementById('year').addEventListener('change', event => event.target.form.submit());
    
    const modal = document.getElementById('editFlightModal');
    if (!window.isAdmin || !modal) return;
    
    document.querySelectorAll('.edit-flight-btn').forEach(button => {
        button.addEventListener('click', () => openEditFlightModal(button));
    });
    document.getElementById('editFlightForm').addEventListener('submit', updateFlight);
    modal.addEventListener('click', event => {
        if (event.target === modal || event.target.closest('[data-close-edit]')) closeEditFlightModal();
    });
    document.addEventListener('keydown', event => {
        if (event.key === 'Escape' && modal.style.display === 'block') closeEditFlightModal();
    });
});
