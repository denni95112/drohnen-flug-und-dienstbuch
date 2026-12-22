// Pilots: list, create, edit, delete

const LICENSE_WARNING_DAYS = 60;
let pilotsData = [];

function isDisabled(pilot) {
    return pilot.disabled == 1;
}

function compareExpiry(field) {
    return (a, b) => {
        const dateA = a[field] || '';
        const dateB = b[field] || '';
        // Pilots without a date go to the end
        if (!dateA || !dateB) return (dateA ? 0 : 1) - (dateB ? 0 : 1);
        return dateA.localeCompare(dateB);
    };
}

function sortPilots(pilots, sortBy) {
    const byName = (a, b) => (a.name || '').localeCompare(b.name || '', 'de');
    const compare = {
        id: (a, b) => a.id - b.id,
        a1_a3_expiry: compareExpiry('a1_a3_license_valid_until'),
        a2_expiry: compareExpiry('a2_license_valid_until')
    }[sortBy] || byName;
    return [...pilots].sort((a, b) => compare(a, b) || byName(a, b));
}

// Validity of a licence ("2027-11-30") as text and state
function licenseHtml(label, number, validUntil) {
    if (!number && !validUntil) {
        return `<dt>${label}</dt><dd class="sub">nicht eingetragen</dd>`;
    }
    const parts = [];
    let state = '';
    if (number) parts.push('Nr. ' + escapeHtml(number));
    if (validUntil) {
        const until = new Date(validUntil + 'T00:00:00');
        const today = new Date();
        today.setHours(0, 0, 0, 0);
        const days = Math.round((until - today) / 86400000);
        parts.push('gültig bis ' + escapeHtml(until.toLocaleDateString('de-DE', { day: '2-digit', month: '2-digit', year: 'numeric' })));
        if (days < 0) {
            state = ' <span class="state state-stop">Abgelaufen</span>';
        } else if (days <= LICENSE_WARNING_DAYS) {
            const when = days === 0 ? 'heute' : days === 1 ? 'morgen' : `in ${days} Tagen`;
            state = ` <span class="state state-air">Läuft ${when} ab</span>`;
        }
    } else {
        parts.push('ohne Ablaufdatum');
    }
    return `<dt>${label}</dt><dd>${parts.join(', ')}${state}</dd>`;
}

function pilotRowHtml(pilot) {
    const name = escapeHtml(pilot.name);
    let state = '<span class="state state-ok">Aktiv</span>';
    if (isDisabled(pilot)) state = '<span class="state">Deaktiviert</span>';
    else if (pilot.is_locked_license) state = '<span class="state state-stop">Gesperrt, kein gültiger Schein</span>';
    
    return `
        <div class="row record pilot-record ${isDisabled(pilot) ? 'record-off' : ''}" data-pilot-id="${pilot.id}">
            <div>
                <strong>${name}</strong> ${state}
                <p class="sub">Benötigt ${escapeHtml(pilot.minutes_of_flights_needed ?? 45)} min in 3 Monaten, ID ${pilot.id}</p>
            </div>
            <dl class="license">
                ${licenseHtml('A1/A3', pilot.a1_a3_license_id, pilot.a1_a3_license_valid_until)}
                ${licenseHtml('A2', pilot.a2_license_id, pilot.a2_license_valid_until)}
            </dl>
            <div class="actions">
                <button type="button" class="btn btn-small edit-pilot-btn" data-key="edit-${pilot.id}" data-pilot-id="${pilot.id}" aria-label="Bearbeiten: ${name}">Bearbeiten</button>
                <button type="button" class="btn btn-small btn-danger delete-pilot-btn" data-pilot-id="${pilot.id}" aria-label="Löschen: ${name}">Löschen</button>
            </div>
        </div>`;
}

function renderPilots() {
    const list = document.getElementById('pilots-list');
    const pilots = sortPilots(pilotsData, document.getElementById('sort-pilots').value);
    const disabled = pilots.filter(isDisabled).length;
    const locked = pilots.filter(p => !isDisabled(p) && p.is_locked_license).length;
    
    const summary = [`${pilots.length - disabled - locked} aktiv`];
    if (locked) summary.push(`${locked} gesperrt`);
    if (disabled) summary.push(`${disabled} deaktiviert`);
    document.getElementById('pilot-summary').textContent = pilots.length ? summary.join(', ') : 'Noch keine Piloten angelegt';
    
    list.hidden = false;
    list.innerHTML = pilots.map(pilotRowHtml).join('') ||
        '<p class="empty">Lege den ersten Piloten an, damit ihr Flüge starten könnt.</p>';
}

async function fetchPilots() {
    try {
        pilotsData = (await apiRequest('pilots.php?action=list&include_disabled=1')).pilots;
        renderPilots();
    } catch (error) {
        document.getElementById('pilot-summary').textContent = 'Piloten nicht geladen';
        showMessage(error.message, 'error');
    }
}

// Values of the dialog; the fields for editing have the prefix "edit_"
function readPilotForm(prefix) {
    const value = id => document.getElementById(id).value.trim();
    const name = value(prefix ? 'edit_pilot_name' : 'name');
    if (!name) throw new Error('Bitte gib einen Namen ein.');
    return {
        name,
        minutes_of_flights_needed: parseInt(value(prefix ? 'edit_pilot_minutes' : 'minutes_of_flights_needed')) || 45,
        a1_a3_license_id: value(prefix + 'a1_a3_license_id') || null,
        a1_a3_license_valid_until: value(prefix + 'a1_a3_license_valid_until') || null,
        a2_license_id: value(prefix + 'a2_license_id') || null,
        a2_license_valid_until: value(prefix + 'a2_license_valid_until') || null,
        lock_on_invalid_license: document.getElementById(prefix + 'lock_on_invalid_license').checked ? '1' : '0',
        disabled: document.getElementById(prefix + 'disabled').checked ? '1' : '0'
    };
}

function openEditPilotDialog(pilot) {
    const set = (id, value) => { document.getElementById(id).value = value; };
    set('edit_pilot_id', pilot.id);
    set('edit_pilot_name', pilot.name || '');
    set('edit_pilot_minutes', pilot.minutes_of_flights_needed || 45);
    set('edit_a1_a3_license_id', pilot.a1_a3_license_id || '');
    set('edit_a1_a3_license_valid_until', pilot.a1_a3_license_valid_until || '');
    set('edit_a2_license_id', pilot.a2_license_id || '');
    set('edit_a2_license_valid_until', pilot.a2_license_valid_until || '');
    document.getElementById('edit_lock_on_invalid_license').checked = pilot.lock_on_invalid_license == 1;
    document.getElementById('edit_disabled').checked = isDisabled(pilot);
    openDialog('editPilotModal');
}

async function deletePilot(pilot) {
    if (!confirm(`Pilot „${pilot.name}“ wirklich löschen?`)) return;
    try {
        await apiRequest(`pilots.php?id=${pilot.id}`, 'DELETE', {});
        showMessage('Pilot gelöscht');
        await fetchPilots();
    } catch (error) {
        showMessage(error.message, 'error');
    }
}

document.addEventListener('DOMContentLoaded', function() {
    fetchPilots();
    
    document.getElementById('sort-pilots').addEventListener('change', renderPilots);
    document.getElementById('pilots-list').addEventListener('click', event => {
        const button = event.target.closest('button[data-pilot-id]');
        const pilot = button && pilotsData.find(p => String(p.id) === button.dataset.pilotId);
        if (!pilot) return;
        if (button.classList.contains('edit-pilot-btn')) openEditPilotDialog(pilot);
        else deletePilot(pilot);
    });
    
    handleDialogForm('add-pilot-form',
        () => apiRequest('pilots.php?action=create', 'POST', { ...readPilotForm(''), request_id: generateRequestId() }),
        fetchPilots, 'Pilot angelegt');
    handleDialogForm('editPilotForm',
        () => apiRequest(`pilots.php?id=${document.getElementById('edit_pilot_id').value}&action=update`, 'POST', readPilotForm('edit_')),
        fetchPilots, 'Pilot gespeichert');
});
