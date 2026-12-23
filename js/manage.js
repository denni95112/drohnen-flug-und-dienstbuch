// Shared by the pages for pilots, drones, locations and documents:
// messages, API requests and dialogs

function getCsrfToken() {
    const csrfInput = document.querySelector('input[name="csrf_token"]');
    return csrfInput ? csrfInput.value : '';
}

// Lets the API recognise a request that was sent twice
function generateRequestId() {
    return Date.now().toString(36) + Math.random().toString(36).substring(2);
}

function escapeHtml(text) {
    const div = document.createElement('div');
    div.textContent = text;
    return div.innerHTML;
}

function icon(name) {
    return `<svg class="icon" aria-hidden="true"><use href="#i-${name}"/></svg>`;
}

// "2026-12-21 14:41:00" (local time); the T is required by older Safari versions
function formatDateTime(dateString) {
    if (!dateString) return '';
    return new Date(dateString.replace(' ', 'T')).toLocaleString('de-DE', {
        day: '2-digit', month: '2-digit', year: 'numeric', hour: '2-digit', minute: '2-digit'
    });
}

// ---- Messages on the page ----
let messageTimer = null;

function showMessage(message, type = 'success') {
    clearTimeout(messageTimer);
    document.getElementById('message-container').innerHTML = '';
    document.getElementById('error-container').innerHTML = '';
    
    const container = document.getElementById(type === 'success' ? 'message-container' : 'error-container');
    container.innerHTML = `<p class="${type}">${escapeHtml(message)}</p>`;
    container.firstElementChild.scrollIntoView({ block: 'nearest' });
    // Errors stay until the next message, so that nobody misses them
    if (type === 'success') messageTimer = setTimeout(() => { container.innerHTML = ''; }, 5000);
}

// ---- API ----
/**
 * Send a request and return its data. Throws an Error with a text for the user.
 * body: FormData or an object that is sent as JSON
 */
async function apiRequest(path, method = 'GET', body = null) {
    const options = { method };
    if (body instanceof FormData) {
        body.append('csrf_token', getCsrfToken());
        options.body = body;
    } else if (body) {
        options.headers = { 'Content-Type': 'application/json' };
        options.body = JSON.stringify({ ...body, csrf_token: getCsrfToken() });
    }
    
    let result;
    try {
        const response = await fetch(`${window.basePath || ''}api/${path}`, options);
        result = await response.json();
    } catch (error) {
        console.error('Request failed:', path, error);
        throw new Error('Der Server antwortet nicht richtig. Prüfe die Verbindung und lade die Seite neu.');
    }
    if (!result.success) throw new Error(result.error || 'Der Server hat die Anfrage abgelehnt. Lade die Seite neu und versuche es noch einmal.');
    return result.data;
}

// ---- Dialogs ----
let dialogOpener = null;

function openDialog(id) {
    const dialog = document.getElementById(id);
    dialogOpener = document.activeElement;
    showDialogError(dialog, '');
    dialog.style.display = 'block';
    dialog.scrollTop = 0;
    const firstField = dialog.querySelector('form input:not([type="hidden"])');
    if (firstField) firstField.focus();
}

function closeDialog(dialog) {
    dialog.style.display = 'none';
    // A reloaded list contains a new copy of the button
    const opener = dialogOpener && !dialogOpener.isConnected && dialogOpener.dataset.key
        ? document.querySelector(`[data-key="${dialogOpener.dataset.key}"]`) : dialogOpener;
    dialogOpener = null;
    if (opener) opener.focus();
}

function showDialogError(dialog, message) {
    const box = dialog.querySelector('.error-message');
    box.textContent = message;
    box.hidden = message === '';
    if (message) box.scrollIntoView({ block: 'nearest' });
}

/**
 * Save the form of a dialog. The dialog stays open with the message if save() throws.
 * @param {Function} save Sends the data
 * @param {Function} reload Updates the list behind the dialog
 */
function handleDialogForm(formId, save, reload, successMessage) {
    const form = document.getElementById(formId);
    if (!form) return;
    const dialog = form.closest('.modal');
    const button = form.querySelector('button[type="submit"]');
    
    form.addEventListener('submit', async event => {
        event.preventDefault();
        if (button.disabled) return;
        showDialogError(dialog, '');
        const label = button.textContent;
        button.disabled = true;
        button.textContent = 'Wird gespeichert…';
        try {
            await save();
            await reload();
            closeDialog(dialog);
            form.reset();
            showMessage(successMessage);
        } catch (error) {
            showDialogError(dialog, error.message);
        } finally {
            button.disabled = false;
            button.textContent = label;
        }
    });
}

document.addEventListener('click', event => {
    const opener = event.target.closest('[data-open-dialog]');
    if (opener) openDialog(opener.dataset.openDialog);
    
    const dialog = event.target.closest('.modal[data-dialog]');
    if (dialog && (event.target === dialog || event.target.closest('[data-close-dialog]'))) closeDialog(dialog);
});
document.addEventListener('keydown', event => {
    if (event.key !== 'Escape') return;
    document.querySelectorAll('.modal[data-dialog]').forEach(dialog => {
        if (dialog.style.display === 'block') closeDialog(dialog);
    });
});
