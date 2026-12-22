// Dashboard JavaScript with API integration and auto-refresh

// Service Worker registration
if ('serviceWorker' in navigator) {
    const swPath = '../service-worker.js';
    navigator.serviceWorker.register(swPath)
        .then((registration) => {
            console.log('ServiceWorker registered:', registration);
        })
        .catch((error) => {
            if (!error.message.includes('redirect')) {
                console.warn('ServiceWorker registration failed:', error.message);
            }
        });
}

// Global state
let dashboardData = null;
let pilotFilter = 'all';
let isRefreshing = false;

// Get CSRF token from page (if available)
function getCsrfToken() {
    const csrfInput = document.querySelector('input[name="csrf_token"]');
    return csrfInput ? csrfInput.value : '';
}

// Generate unique request ID
function generateRequestId() {
    return Date.now().toString(36) + Math.random().toString(36).substring(2);
}

// Show a message; only its own timer may hide it again
const messageTimers = {};

function showMessage(id, message, duration) {
    const container = document.getElementById(id);
    container.textContent = message;
    container.style.display = 'block';
    clearTimeout(messageTimers[id]);
    messageTimers[id] = setTimeout(() => { container.style.display = 'none'; }, duration);
}

function showError(message) {
    showMessage('error-message-container', message, 8000);
    if (!dashboardData) document.getElementById('pilot-summary').textContent = 'Piloten nicht geladen';
}

function showSuccess(message) {
    showMessage('success-message-container', message, 3000);
}

// Fetch dashboard data from API
async function fetchDashboardData(force = false) {
    if (isRefreshing && !force) {
        return;
    }
    
    isRefreshing = true;
    
    try {
        // Add cache-busting timestamp to ensure fresh data
        const timestamp = new Date().getTime();
        const basePath = window.basePath || '';
        const response = await fetch(`${basePath}api/flights.php?action=dashboard&_t=${timestamp}`);
        const data = await response.json();
        
        if (data.success) {
            dashboardData = data.data;
            renderDashboard(dashboardData);
        } else {
            showError(data.error || 'Die Piloten konnten nicht geladen werden.');
        }
    } catch (error) {
        console.error('Error fetching dashboard data:', error);
        showError('Keine Verbindung zum Server. Die Anzeige ist vielleicht nicht aktuell.');
    } finally {
        isRefreshing = false;
    }
}

// State of a pilot: 'air', 'ready' or 'blocked'
function pilotState(pilot) {
    if (pilot.ongoing_flight) return 'air';
    const enoughMinutes = pilot.flight_count >= pilot.required_minutes;
    return enoughMinutes && !pilot.is_locked_license ? 'ready' : 'blocked';
}

// Render dashboard with data
function renderDashboard(data) {
    const container = document.getElementById('pilots-container');
    const pilots = data.pilots || [];
    const count = state => pilots.filter(p => pilotState(p) === state).length;
    
    document.getElementById('welcome-section').style.display = pilots.length ? 'none' : '';
    document.getElementById('search-container').style.display = pilots.length ? '' : 'none';
    container.hidden = pilots.length === 0;
    document.getElementById('pilot-summary').textContent = pilots.length
        ? `${count('air')} in der Luft, ${count('ready')} startbereit, ${count('blocked')} nicht startbereit`
        : 'Noch keine Piloten angelegt';
    
    const searchTerm = document.getElementById('pilot-search').value.toLowerCase().trim();
    const order = { air: 0, ready: 1, blocked: 2 };
    const visible = pilots
        .filter(p => pilotFilter === 'all' || pilotState(p) === pilotFilter)
        .filter(p => p.name.toLowerCase().includes(searchTerm))
        .sort((a, b) => order[pilotState(a)] - order[pilotState(b)] || a.name.localeCompare(b.name, 'de'));
    
    // Keep the focus when the list is refreshed in the background
    const focused = container.contains(document.activeElement) ? document.activeElement.dataset.key : null;
    container.innerHTML = visible.map(createPilotRow).join('') ||
        '<p class="empty">Kein Pilot passt zu dieser Auswahl.</p>';
    if (focused) {
        const button = container.querySelector(`[data-key="${focused}"]`);
        if (button) button.focus();
    }
    updateClocks();
}

// "2026-12-21 14:41:00" (local time) to Date; the T is required by older Safari versions
function parseLocal(dateString) {
    return new Date(dateString.replace(' ', 'T'));
}

function createPilotRow(pilot) {
    const state = pilotState(pilot);
    const name = escapeHtml(pilot.name);
    
    if (state === 'air') {
        const start = parseLocal(pilot.ongoing_flight.flight_date);
        const time = start.toLocaleTimeString('de-DE', { hour: '2-digit', minute: '2-digit' });
        return `
            <div class="row pilot-row" data-pilot-id="${pilot.id}">
                <div><strong>${name}</strong><div><span class="state state-air">In der Luft</span></div></div>
                <div class="pilot-progress"><span class="clock" data-since="${start.getTime()}"></span><div class="sub">Gestartet um ${time} Uhr</div></div>
                <button type="button" class="btn btn-air" data-key="end-${pilot.ongoing_flight.id}" data-end-flight="${pilot.ongoing_flight.id}" aria-label="Landen: ${name}">Landen</button>
            </div>`;
    }
    
    const minutes = Number(pilot.flight_count) || 0;
    const required = Number(pilot.required_minutes) || 45;
    const enough = minutes >= required;
    // The scale ends at twice the requirement, so the mark is always in the middle
    const width = Math.min(100, minutes / (required * 2) * 100);
    const label = state === 'ready' ? '<span class="state state-ok">Startbereit</span>'
        : [pilot.is_locked_license ? '<span class="state state-stop">Fernpilotenschein ungültig</span>' : '',
            enough ? '' : '<span class="state state-stop">Flugzeit fehlt</span>'].join(' ');
    const due = state === 'ready' && pilot.next_flight_due
        ? `, nächster Flug bis ${new Date(pilot.next_flight_due + 'T00:00:00').toLocaleDateString('de-DE', { day: '2-digit', month: '2-digit', year: 'numeric' })}` : '';
    return `
        <div class="row pilot-row" data-pilot-id="${pilot.id}">
            <div><strong>${name}</strong><div>${label}</div></div>
            <div class="pilot-progress">
                <div class="meter ${enough ? '' : 'low'}" aria-hidden="true"><i style="width:${width}%"></i><u style="left:50%"></u></div>
                <div class="sub"><span class="num pilot-minutes">${minutes} von ${required} min</span>${due}</div>
            </div>
            <button type="button" class="btn ${state === 'ready' ? 'btn-primary' : ''}" data-key="start-${pilot.id}" data-start-flight="${pilot.id}" aria-label="Flug starten: ${name}" ${pilot.is_locked_license ? 'disabled' : ''}>Flug starten</button>
        </div>`;
}

// Running flight times
function updateClocks() {
    document.querySelectorAll('[data-since]').forEach(clock => {
        const seconds = Math.max(0, Math.floor((Date.now() - Number(clock.dataset.since)) / 1000));
        const hours = Math.floor(seconds / 3600);
        const rest = `${String(Math.floor(seconds / 60) % 60).padStart(hours ? 2 : 1, '0')}:${String(seconds % 60).padStart(2, '0')}`;
        clock.textContent = hours ? `${hours}:${rest}` : rest;
    });
}

// ---- Start dialog ----
let startPilotId = null;

function fillSelect(select, items, valueKey, textKey) {
    select.innerHTML = '<option value="">Bitte wählen</option>' +
        items.map(item => `<option value="${item[valueKey]}">${escapeHtml(item[textKey])}</option>`).join('');
    if (items.length === 1) select.value = items[0][valueKey];
}

function openStartDialog(pilotId) {
    const pilot = dashboardData.pilots.find(p => String(p.id) === String(pilotId));
    if (!pilot) return;
    startPilotId = pilot.id;
    document.getElementById('start-title').textContent = 'Flug starten: ' + pilot.name;
    fillSelect(document.getElementById('start-location'), dashboardData.locations || [], 'id', 'location_name');
    // Simulator hours have their own page
    const drones = (dashboardData.drones || []).filter(drone => drone.drone_name.toLowerCase() !== 'simulator');
    fillSelect(document.getElementById('start-drone'), drones, 'id', 'drone_name');
    document.getElementById('start-battery').value = '';
    document.getElementById('start-no-location').hidden = (dashboardData.locations || []).length > 0;
    document.getElementById('start-error').hidden = true;
    document.getElementById('start-modal').style.display = 'block';
    document.getElementById('start-location').focus();
}

function closeStartDialog() {
    document.getElementById('start-modal').style.display = 'none';
    const opener = document.querySelector(`[data-key="start-${startPilotId}"]`);
    startPilotId = null;
    if (opener) opener.focus();
}

function showStartError(message) {
    const box = document.getElementById('start-error');
    box.textContent = message;
    box.hidden = false;
}

async function startFlight(event) {
    event.preventDefault();
    const locationId = document.getElementById('start-location').value;
    const droneId = document.getElementById('start-drone').value;
    const batteryNumber = parseInt(document.getElementById('start-battery').value);
    
    if (!locationId || !droneId || !(batteryNumber > 0)) {
        showStartError('Bitte Standort, Drohne und Akku-Nummer angeben.');
        return;
    }
    
    const button = document.querySelector('#start-form button[type="submit"]');
    button.disabled = true;
    try {
        const response = await fetch(`${window.basePath || ''}api/flights.php?action=start`, {
            method: 'POST',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify({
                pilot_id: startPilotId,
                drone_id: parseInt(droneId),
                location_id: parseInt(locationId),
                battery_number: batteryNumber,
                request_id: generateRequestId(),
                csrf_token: getCsrfToken()
            })
        });
        const data = await response.json();
        
        if (data.success || data.error_code === 'FLIGHT_ALREADY_STARTED') {
            closeStartDialog();
            if (data.success) showSuccess('Flug gestartet');
            else showError('Dieser Pilot ist schon in der Luft.');
            await fetchDashboardData(true);
        } else {
            showStartError(data.error || 'Der Flug konnte nicht gestartet werden.');
        }
    } catch (error) {
        console.error('Error starting flight:', error);
        showStartError('Keine Verbindung zum Server. Der Flug wurde nicht gestartet.');
    } finally {
        button.disabled = false;
    }
}

async function endFlight(button) {
    if (!confirm('Flug beenden?')) return;
    
    button.disabled = true;
    try {
        const response = await fetch(`${window.basePath || ''}api/flights.php?action=end`, {
            method: 'POST',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify({
                flight_id: parseInt(button.dataset.endFlight),
                request_id: generateRequestId(),
                csrf_token: getCsrfToken()
            })
        });
        const data = await response.json();
        
        if (data.success) {
            showSuccess('Flug beendet');
        } else {
            showError(data.error || 'Der Flug konnte nicht beendet werden.');
        }
        await fetchDashboardData(true);
    } catch (error) {
        console.error('Error ending flight:', error);
        showError('Keine Verbindung zum Server. Der Flug läuft weiter.');
    } finally {
        button.disabled = false;
    }
}

// Escape HTML
function escapeHtml(text) {
    const div = document.createElement('div');
    div.textContent = text;
    return div.innerHTML;
}

// Initialize dashboard
document.addEventListener('DOMContentLoaded', function() {
    fetchDashboardData();
    
    document.getElementById('pilot-search').addEventListener('input', () => {
        if (dashboardData) renderDashboard(dashboardData);
    });
    document.getElementById('pilot-filter').addEventListener('click', event => {
        const button = event.target.closest('[data-filter]');
        if (!button) return;
        pilotFilter = button.dataset.filter;
        document.querySelectorAll('#pilot-filter button').forEach(b => b.setAttribute('aria-pressed', String(b === button)));
        if (dashboardData) renderDashboard(dashboardData);
    });
    document.getElementById('pilots-container').addEventListener('click', event => {
        const start = event.target.closest('[data-start-flight]');
        const end = event.target.closest('[data-end-flight]');
        if (start) openStartDialog(start.dataset.startFlight);
        if (end) endFlight(end);
    });
    
    document.getElementById('start-form').addEventListener('submit', startFlight);
    document.getElementById('start-modal').addEventListener('click', event => {
        if (event.target.id === 'start-modal' || event.target.closest('[data-close-start]')) closeStartDialog();
    });
    document.addEventListener('keydown', event => {
        if (event.key === 'Escape' && startPilotId !== null) closeStartDialog();
    });
    
    setInterval(updateClocks, 1000);
    // Other devices may start and end flights too
    setInterval(() => {
        if (!document.hidden && !isRefreshing) fetchDashboardData();
    }, 30000);
    document.addEventListener('visibilitychange', () => {
        if (!document.hidden) fetchDashboardData();
    });
});
