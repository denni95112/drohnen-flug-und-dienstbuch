// Flight locations: list, create, edit (admin), delete, attached file

const MAX_FILE_SIZE = 10 * 1024 * 1024; // Same limit as in api/locations.php
let locationsData = [];

function locationRowHtml(location) {
    const name = escapeHtml(location.location_name);
    const position = `${Number(location.latitude)}, ${Number(location.longitude)}`;
    const file = location.file_path
        ? `<a class="btn btn-small" href="${window.basePath || ''}pages/manage_locations.php?download_file=true&location_id=${location.id}" aria-label="Datei herunterladen: ${name}">${icon('download')}Datei herunterladen</a>`
        : `<form class="upload-file-form" data-location-id="${location.id}">
                <label class="btn btn-small file-button">${icon('upload')}<span>Datei hochladen</span>
                    <input type="file" name="location_file" accept=".pdf,.jpg,.jpeg,.png,.gif,.doc,.docx" aria-label="Datei hochladen: ${name}">
                </label>
            </form>`;
    
    return `
        <div class="row record" data-location-id="${location.id}">
            <div>
                <strong>${name}</strong> ${location.training ? '<span class="state">Übung</span>' : '<span class="state state-air">Einsatz</span>'}
                ${location.description ? `<p>${escapeHtml(location.description)}</p>` : ''}
                <p class="sub">${formatDateTime(location.created_at)}, Position ${position}, ID ${location.id}</p>
            </div>
            <div class="actions">
                <a class="btn btn-small" href="https://www.google.com/maps?q=${encodeURIComponent(position)}" target="_blank" rel="noopener noreferrer" aria-label="Auf der Karte zeigen: ${name}">${icon('map')}Karte</a>
                ${file}
                ${window.isAdmin ? `<button type="button" class="btn btn-small edit-location-btn" data-key="edit-${location.id}" data-location-id="${location.id}" aria-label="Bearbeiten: ${name}">Bearbeiten</button>` : ''}
                <button type="button" class="btn btn-small btn-danger delete-location-btn" data-location-id="${location.id}" aria-label="Löschen: ${name}">Löschen</button>
            </div>
        </div>`;
}

function renderLocations() {
    const missions = locationsData.filter(location => !location.training);
    const visible = document.getElementById('filter_training').checked ? missions : locationsData;
    const trainings = locationsData.length - missions.length;
    document.getElementById('location-summary').textContent = locationsData.length
        ? `${missions.length} ${missions.length === 1 ? 'Einsatz' : 'Einsätze'}, ${trainings} ${trainings === 1 ? 'Übung' : 'Übungen'}`
        : 'Noch keine Standorte angelegt';
    
    const list = document.getElementById('locations-list');
    list.hidden = false;
    list.innerHTML = visible.map(locationRowHtml).join('') || `<p class="empty">${locationsData.length
        ? 'Bisher gibt es nur Standorte von Übungen.'
        : 'Lege vor dem Flug einen Standort an. Beim Start stehen die Standorte der letzten 7 Tage zur Auswahl.'}</p>`;
}

async function fetchLocations() {
    try {
        locationsData = (await apiRequest('locations.php?action=list')).locations;
        renderLocations();
    } catch (error) {
        document.getElementById('location-summary').textContent = 'Standorte nicht geladen';
        showMessage(error.message, 'error');
    }
}

// Accepts the German decimal comma too; parseFloat("52,16") would silently return 52
function readCoordinate(id, limit) {
    const text = document.getElementById(id).value.trim().replace(',', '.');
    const value = Number(text);
    return text !== '' && Math.abs(value) <= limit ? value : null;
}

async function addLocation() {
    const name = document.getElementById('location_name').value.trim();
    const latitude = readCoordinate('latitude', 90);
    const longitude = readCoordinate('longitude', 180);
    if (!name) throw new Error('Bitte gib einen Namen für den Standort ein.');
    if (latitude === null) throw new Error('Der Breitengrad muss eine Zahl zwischen -90 und 90 sein, zum Beispiel 52.1621.');
    if (longitude === null) throw new Error('Der Längengrad muss eine Zahl zwischen -180 und 180 sein, zum Beispiel 10.5312.');
    
    await apiRequest('locations.php?action=create', 'POST', {
        location_name: name,
        latitude,
        longitude,
        description: document.getElementById('description').value.trim() || null,
        training: document.getElementById('training').checked,
        request_id: generateRequestId()
    });
}

async function updateLocation() {
    const name = document.getElementById('edit_location_name').value.trim();
    if (!name) throw new Error('Bitte gib einen Namen für den Standort ein.');
    
    await apiRequest('locations.php?action=update', 'POST', {
        id: parseInt(document.getElementById('edit_location_id').value),
        location_name: name,
        description: document.getElementById('edit_location_description').value.trim() || null,
        training: document.getElementById('edit_location_training').checked,
        created_at: document.getElementById('edit_location_created_at').value
    });
}

function openEditLocationDialog(location) {
    document.getElementById('edit_location_id').value = location.id;
    document.getElementById('edit_location_name').value = location.location_name || '';
    document.getElementById('edit_location_description').value = location.description || '';
    // "2026-12-21 14:41:00" to "2026-12-21T14:41"
    document.getElementById('edit_location_created_at').value = (location.created_at || '').replace(' ', 'T').substring(0, 16);
    document.getElementById('edit_location_training').checked = location.training;
    document.getElementById('edit_location_latitude').value = location.latitude;
    document.getElementById('edit_location_longitude').value = location.longitude;
    openDialog('editLocationModal');
}

async function deleteLocation(location) {
    if (!confirm(`Standort „${location.location_name}“ wirklich löschen?`)) return;
    try {
        await apiRequest(`locations.php?id=${location.id}`, 'DELETE', {});
        showMessage('Standort gelöscht');
        await fetchLocations();
    } catch (error) {
        showMessage(error.message, 'error');
    }
}

async function uploadFile(location, input) {
    const file = input.files[0];
    if (!file) return;
    if (file.size > MAX_FILE_SIZE) {
        input.value = '';
        showMessage('Die Datei ist zu groß. Erlaubt sind höchstens 10 MB.', 'error');
        return;
    }
    // An uploaded file cannot be replaced later
    if (!confirm(`„${file.name}“ bei „${location.location_name}“ hochladen? Die Datei lässt sich danach nicht mehr ersetzen.`)) {
        input.value = '';
        return;
    }
    
    const formData = new FormData();
    formData.append('location_file', file);
    formData.append('location_id', location.id);
    const label = input.closest('label').querySelector('span');
    label.textContent = 'Wird hochgeladen…';
    input.disabled = true;
    try {
        await apiRequest('locations.php?action=upload', 'POST', formData);
        showMessage('Datei hochgeladen und verschlüsselt');
        await fetchLocations();
    } catch (error) {
        showMessage(error.message, 'error');
        label.textContent = 'Datei hochladen';
        input.disabled = false;
        input.value = '';
    }
}

// ---- Position from the device ----
function showPositionStatus(message, isError = false) {
    const status = document.getElementById('set-location-status');
    status.textContent = message;
    status.className = isError ? 'note note-stop' : 'hint';
    status.hidden = message === '';
}

function setLocation() {
    if (!window.isSecureContext || !navigator.geolocation) {
        showPositionStatus('Dieser Browser gibt die Position nur über HTTPS frei. Trage die Koordinaten von Hand ein.', true);
        return;
    }
    const button = document.getElementById('set-location-btn');
    const label = document.getElementById('set-location-text');
    const idleText = label.textContent;
    const done = () => {
        button.disabled = false;
        label.textContent = idleText;
    };
    button.disabled = true;
    label.textContent = 'Position wird gesucht…';
    showPositionStatus('Das kann bis zu 30 Sekunden dauern.');
    
    navigator.geolocation.getCurrentPosition(position => {
        document.getElementById('latitude').value = position.coords.latitude;
        document.getElementById('longitude').value = position.coords.longitude;
        showPositionStatus(`Position übernommen, Genauigkeit etwa ${Math.round(position.coords.accuracy)} m.`);
        done();
    }, error => {
        showPositionStatus({
            1: 'Der Zugriff auf die Position ist nicht erlaubt. Gib ihn in den Browser-Einstellungen frei oder trage die Koordinaten von Hand ein.',
            3: 'Die Position wurde nicht rechtzeitig gefunden. Versuche es im Freien noch einmal oder trage die Koordinaten von Hand ein.'
        }[error.code] || 'Das Gerät kann die Position gerade nicht bestimmen. Schalte die Ortung ein oder trage die Koordinaten von Hand ein.', true);
        done();
    }, { enableHighAccuracy: true, timeout: 30000 });
}

document.addEventListener('DOMContentLoaded', function() {
    fetchLocations();
    
    document.getElementById('filter_training').addEventListener('change', renderLocations);
    
    const list = document.getElementById('locations-list');
    const findLocation = element => locationsData.find(l => String(l.id) === element.closest('.record').dataset.locationId);
    list.addEventListener('click', event => {
        const button = event.target.closest('button[data-location-id]');
        const location = button && findLocation(button);
        if (!location) return;
        if (button.classList.contains('edit-location-btn')) openEditLocationDialog(location);
        else deleteLocation(location);
    });
    list.addEventListener('change', event => {
        if (event.target.name === 'location_file') uploadFile(findLocation(event.target), event.target);
    });
    
    document.getElementById('set-location-btn').addEventListener('click', setLocation);
    document.getElementById('add-location-form').addEventListener('reset', () => showPositionStatus(''));
    handleDialogForm('add-location-form', addLocation, fetchLocations, 'Standort angelegt');
    // Only admins get this dialog
    handleDialogForm('editLocationForm', updateLocation, fetchLocations, 'Standort gespeichert');
});
