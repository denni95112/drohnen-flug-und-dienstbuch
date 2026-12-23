// Dienstbuch: year filter and edit dialog
let editOpener = null;

document.addEventListener('DOMContentLoaded', function () {
    document.getElementById('year').addEventListener('change', function () {
        this.form.submit();
    });

    const modal = document.getElementById('editEventModal');
    if (!modal) return; // only admins can edit

    document.querySelectorAll('[data-edit-event]').forEach(button => {
        button.addEventListener('click', () => {
            editOpener = button;
            openEditModal(JSON.parse(button.dataset.editEvent));
        });
    });
    modal.addEventListener('click', event => {
        if (event.target === modal || event.target.closest('[data-close-edit]')) closeEditModal();
    });
    document.addEventListener('keydown', event => {
        if (event.key === 'Escape' && modal.style.display === 'block') closeEditModal();
    });
    document.getElementById('editEventForm').addEventListener('submit', event => {
        const problem = findEditProblem();
        if (problem) {
            event.preventDefault();
            showEditError(problem);
        }
    });

    if (modal.dataset.rejected) openEditModal(JSON.parse(modal.dataset.rejected));
});

function pilotCheckboxes() {
    return Array.from(document.querySelectorAll('#editEventForm input[name="pilot_ids[]"]'));
}

// Open edit modal and populate with event data
function openEditModal(eventData) {
    document.getElementById('edit_event_id').value = eventData.id;
    document.getElementById('edit_event_start_date').value = eventData.event_start_date;
    document.getElementById('edit_event_end_date').value = eventData.event_end_date;
    document.getElementById('edit_type_id').value = eventData.type_id;
    document.getElementById('edit_notes').value = eventData.notes;

    pilotCheckboxes().forEach(checkbox => {
        checkbox.checked = eventData.pilot_ids.includes(parseInt(checkbox.value));
        // The server accepts disabled pilots only if they already took part
        const chip = checkbox.closest('.chip');
        chip.hidden = 'disabledPilot' in chip.dataset && !checkbox.checked;
    });

    showEditError(eventData.error || '');
    document.getElementById('editEventModal').style.display = 'block';
    document.getElementById('edit_event_start_date').focus();
}

function closeEditModal() {
    document.getElementById('editEventModal').style.display = 'none';
    if (editOpener) editOpener.focus();
    editOpener = null;
}

function showEditError(message) {
    const box = document.getElementById('edit-error');
    box.textContent = message;
    box.hidden = !message;
}

function findEditProblem() {
    const value = id => document.getElementById(id).value.trim();
    const start = value('edit_event_start_date');
    const end = value('edit_event_end_date');
    const missing = [
        [start, 'Beginn'], [end, 'Ende'], [value('edit_type_id'), 'Typ'],
        [value('edit_notes'), 'Notizen'], [pilotCheckboxes().some(c => c.checked), 'Teilnehmer']
    ].filter(([filled]) => !filled).map(([, label]) => label);
    if (missing.length) return 'Es fehlt noch: ' + missing.join(', ') + '.';
    if (new Date(end) <= new Date(start)) return 'Das Ende muss nach dem Beginn liegen.';
    return '';
}
