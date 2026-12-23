// Documents: list with search, upload and delete (admin)

const MAX_FILE_SIZE = 10 * 1024 * 1024; // Same limit as in api/documents.php
let allDocuments = [];

function formatFileSize(bytes) {
    const units = ['Byte', 'KB', 'MB', 'GB'];
    let size = Number(bytes) || 0;
    let unit = 0;
    while (size >= 1024 && unit < units.length - 1) {
        size /= 1024;
        unit++;
    }
    return size.toLocaleString('de-DE', { maximumFractionDigits: unit > 1 ? 1 : 0 }) + ' ' + units[unit];
}

function documentRowHtml(doc) {
    const name = escapeHtml(doc.original_filename);
    const url = `${window.basePath || ''}pages/documents.php?document_id=${doc.id}`;
    return `
        <div class="row record" data-document-id="${doc.id}">
            <div>
                <strong>${name}</strong>
                ${doc.description ? `<p>${escapeHtml(doc.description)}</p>` : ''}
                <p class="sub">${formatFileSize(doc.file_size)}, hochgeladen am ${formatDateTime(doc.uploaded_at)}</p>
            </div>
            <div class="actions">
                <a href="${url}&preview_file=true" target="_blank" class="btn btn-small btn-preview" aria-label="Vorschau: ${name}">Vorschau</a>
                <a href="${url}&download_file=true" class="btn btn-small btn-download" aria-label="Herunterladen: ${name}">${icon('download')}Herunterladen</a>
                ${window.isAdmin ? `<button type="button" class="btn btn-small btn-danger delete-document-btn" data-document-id="${doc.id}" aria-label="Löschen: ${name}">Löschen</button>` : ''}
            </div>
        </div>`;
}

function renderDocuments() {
    const query = document.getElementById('search-documents').value.toLowerCase().trim();
    const visible = allDocuments.filter(doc =>
        `${doc.original_filename || ''}\n${doc.description || ''}`.toLowerCase().includes(query));
    
    document.getElementById('document-summary').textContent = allDocuments.length === 0 ? 'Noch keine Dokumente hochgeladen'
        : allDocuments.length === 1 ? '1 Dokument' : `${allDocuments.length} Dokumente`;
    const list = document.getElementById('documents-list');
    list.hidden = false;
    list.innerHTML = visible.map(documentRowHtml).join('') || `<p class="empty">${
        allDocuments.length ? 'Kein Dokument passt zu dieser Suche.'
            : window.isAdmin ? 'Lade zum Beispiel Handbücher oder Checklisten als PDF hoch.'
                : 'Ein Admin kann hier PDF-Dateien für alle bereitstellen.'}</p>`;
}

async function fetchDocuments() {
    try {
        allDocuments = (await apiRequest('documents.php?action=list')).documents;
        renderDocuments();
    } catch (error) {
        document.getElementById('document-summary').textContent = 'Dokumente nicht geladen';
        showMessage(error.message, 'error');
    }
}

async function uploadDocument() {
    const file = document.getElementById('document_file').files[0];
    if (!file) throw new Error('Bitte wähle eine PDF-Datei aus.');
    if (file.type !== 'application/pdf' && !file.name.toLowerCase().endsWith('.pdf')) {
        throw new Error('Nur PDF-Dateien sind erlaubt.');
    }
    if (file.size > MAX_FILE_SIZE) throw new Error('Die Datei ist zu groß. Erlaubt sind höchstens 10 MB.');
    
    const formData = new FormData();
    formData.append('document_file', file);
    const description = document.getElementById('document_description').value.trim();
    if (description) formData.append('description', description);
    await apiRequest('documents.php?action=upload', 'POST', formData);
}

async function deleteDocument(doc) {
    if (!confirm(`Dokument „${doc.original_filename}“ wirklich löschen?`)) return;
    try {
        await apiRequest(`documents.php?id=${doc.id}`, 'DELETE', {});
        showMessage('Dokument gelöscht');
        await fetchDocuments();
    } catch (error) {
        showMessage(error.message, 'error');
    }
}

document.addEventListener('DOMContentLoaded', function() {
    fetchDocuments();
    
    document.getElementById('search-documents').addEventListener('input', renderDocuments);
    document.getElementById('documents-list').addEventListener('click', event => {
        const button = event.target.closest('.delete-document-btn');
        const doc = button && allDocuments.find(d => String(d.id) === button.dataset.documentId);
        if (doc) deleteDocument(doc);
    });
    // Only admins get this dialog
    handleDialogForm('upload-document-form', uploadDocument, fetchDocuments, 'Dokument hochgeladen und verschlüsselt');
});
