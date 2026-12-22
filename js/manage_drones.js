// Drones: list, create, delete

let dronesData = [];

function droneRowHtml(drone) {
    const name = escapeHtml(drone.drone_name);
    return `
        <div class="row record drone-record" data-drone-id="${drone.id}">
            <div><strong>${name}</strong><p class="sub">ID ${drone.id}</p></div>
            <button type="button" class="btn btn-small btn-danger delete-drone-btn" data-drone-id="${drone.id}" aria-label="Löschen: ${name}">Löschen</button>
        </div>`;
}

async function fetchDrones() {
    const summary = document.getElementById('drone-summary');
    try {
        dronesData = (await apiRequest('drones.php?action=list')).drones;
        summary.textContent = dronesData.length === 0 ? 'Noch keine Drohnen angelegt'
            : dronesData.length === 1 ? '1 Drohne' : `${dronesData.length} Drohnen`;
        const list = document.getElementById('drones-list');
        list.hidden = false;
        list.innerHTML = dronesData.map(droneRowHtml).join('') ||
            '<p class="empty">Lege die erste Drohne an, damit ihr Flüge starten könnt.</p>';
    } catch (error) {
        summary.textContent = 'Drohnen nicht geladen';
        showMessage(error.message, 'error');
    }
}

async function addDrone() {
    const droneName = document.getElementById('drone_name').value.trim();
    if (!droneName) throw new Error('Bitte gib einen Namen für die Drohne ein.');
    await apiRequest('drones.php?action=create', 'POST', { drone_name: droneName, request_id: generateRequestId() });
}

async function deleteDrone(drone) {
    if (!confirm(`Drohne „${drone.drone_name}“ wirklich löschen?`)) return;
    try {
        await apiRequest(`drones.php?id=${drone.id}`, 'DELETE', {});
        showMessage('Drohne gelöscht');
        await fetchDrones();
    } catch (error) {
        showMessage(error.message, 'error');
    }
}

document.addEventListener('DOMContentLoaded', function() {
    fetchDrones();
    
    document.getElementById('drones-list').addEventListener('click', event => {
        const button = event.target.closest('.delete-drone-btn');
        const drone = button && dronesData.find(d => String(d.id) === button.dataset.droneId);
        if (drone) deleteDrone(drone);
    });
    handleDialogForm('add-drone-form', addDrone, fetchDrones, 'Drohne angelegt');
});
