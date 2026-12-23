/**
 * Updater JavaScript
 * Handles update checking and execution
 */

(function() {
    'use strict';
    
    const config = window.updaterConfig || {};
    const apiUrl = config.basePath + 'updater/updater_api.php';
    let isUpdating = false;
    let updateCheckInProgress = false;
    
    // DOM elements
    const checkBtn = document.getElementById('check-updates-btn');
    const updateBtn = document.getElementById('update-now-btn');
    const reloadBtn = document.getElementById('reload-page-btn');
    const errorContainer = document.getElementById('error-message-container');
    const successContainer = document.getElementById('success-message-container');
    const updateAvailableSection = document.getElementById('update-available-section');
    const noUpdateSection = document.getElementById('no-update-section');
    const updateProgressSection = document.getElementById('update-progress-section');
    const updateCompleteSection = document.getElementById('update-complete-section');
    const progressBarFill = document.getElementById('progress-bar-fill');
    const progressText = document.getElementById('progress-text');
    const newVersionBadge = document.getElementById('new-version-badge');
    const releaseNotes = document.getElementById('release-notes');
    const releaseUrl = document.getElementById('release-url');
    const updateResults = document.getElementById('update-results');
    
    // Initialize on page load
    document.addEventListener('DOMContentLoaded', function() {
        // Check if we have initial update info
        if (config.updateInfo) {
            handleUpdateCheckResult(config.updateInfo);
        }
        
        // Setup event listeners
        if (checkBtn) {
            checkBtn.addEventListener('click', handleCheckUpdates);
        }
        
        if (updateBtn) {
            updateBtn.addEventListener('click', handleUpdateNow);
        }
        
        if (reloadBtn) {
            reloadBtn.addEventListener('click', function() {
                window.location.reload();
            });
        }
    });
    
    /**
     * Handle check for updates button click
     */
    function handleCheckUpdates() {
        if (updateCheckInProgress) {
            return;
        }
        
        updateCheckInProgress = true;
        setButtonLoading(checkBtn, true);
        hideMessages();
        
        fetch(apiUrl, {
            method: 'POST',
            headers: {
                'Content-Type': 'application/x-www-form-urlencoded',
            },
            body: new URLSearchParams({
                action: 'check',
                csrf_token: config.csrfToken
            })
        })
        .then(response => response.json())
        .then(data => {
            updateCheckInProgress = false;
            setButtonLoading(checkBtn, false);
            
            if (data.success && data.data) {
                handleUpdateCheckResult(data.data);
            } else {
                showError(data.error || 'Die Suche nach Updates hat nicht geklappt.');
            }
        })
        .catch(error => {
            updateCheckInProgress = false;
            setButtonLoading(checkBtn, false);
            showError('Keine Antwort vom Server: ' + error.message);
        });
    }
    
    /**
     * Handle update check result
     */
    function handleUpdateCheckResult(result) {
        hideAllSections();
        
        if (result.error) {
            showError('Die Suche nach Updates hat nicht geklappt: ' + result.error);
            return;
        }
        
        if (result.available) {
            // Show update available section
            if (updateAvailableSection) {
                updateAvailableSection.style.display = '';
            }
            
            // Set new version
            if (newVersionBadge) {
                newVersionBadge.textContent = result.latest_version;
            }
            
            // Set release notes
            if (result.release_notes && releaseNotes) {
                releaseNotes.innerHTML = formatReleaseNotes(result.release_notes);
                releaseNotes.style.display = 'block';
            }
            
            // Set release URL
            if (result.release_url && releaseUrl) {
                releaseUrl.href = result.release_url;
                releaseUrl.style.display = '';
            }
        } else {
            // Show no update section
            if (noUpdateSection) {
                noUpdateSection.style.display = 'block';
            }
        }
    }
    
    /**
     * Format release notes (convert markdown-like text to HTML)
     */
    function formatReleaseNotes(notes) {
        if (!notes) return '';
        
        // Simple markdown-like formatting
        const div = document.createElement('div');
        div.textContent = notes;
        let html = div.innerHTML
            .replace(/\*\*(.*?)\*\*/g, '<strong>$1</strong>')
            .replace(/\*(.*?)\*/g, '<em>$1</em>')
            .replace(/\r/g, '')
            .replace(/^#{1,3} (.*)$/gm, '<h3>$1</h3>')
            .replace(/^[-*] (.*)$/gm, '<li>$1</li>')
            .replace(/(?:<li>.*<\/li>\n?)+/g, '<ul>$&</ul>')
            .replace(/(<\/h3>|<\/li>|<\/ul>)\n+/g, '$1')
            .replace(/\n/g, '<br>');
        
        return html;
    }
    
    /**
     * Handle update now button click
     */
    function handleUpdateNow() {
        if (isUpdating) {
            return;
        }
        
        const version = newVersionBadge ? newVersionBadge.textContent : '';
        if (!version) {
            showError('Die neue Version ist nicht bekannt. Prüfe noch einmal auf Updates.');
            return;
        }
        
        const betaWarning = version.includes('-beta') ? 'Das ist eine Beta-Version zum Testen. Lade vorher die Datenbank herunter.\n\n' : '';
        if (!confirm('Jetzt auf Version ' + version + ' aktualisieren?\n\n' + betaWarning + 'Das Update kann einige Minuten dauern. Lass diese Seite so lange offen.')) {
            return;
        }
        
        isUpdating = true;
        hideMessages();
        hideAllSections();
        if (updateProgressSection) {
            updateProgressSection.style.display = 'block';
        }
        
        setProgress(0, 'Dateien werden heruntergeladen und ersetzt');
        
        // Perform update
        performUpdate(version);
    }
    
    /**
     * Perform the update
     */
    function performUpdate(version) {
        fetch(apiUrl, {
            method: 'POST',
            headers: {
                'Content-Type': 'application/x-www-form-urlencoded',
            },
            body: new URLSearchParams({
                action: 'update',
                version: version,
                csrf_token: config.csrfToken
            })
        })
        .then(response => response.json())
        .then(data => {
            isUpdating = false;
            
            if (data.success) {
                setProgress(100, 'Update abgeschlossen');
                
                // Show completion section
                setTimeout(() => {
                    if (updateProgressSection) {
                        updateProgressSection.style.display = 'none';
                    }
                    if (updateCompleteSection) {
                        updateCompleteSection.style.display = '';
                    }
                    
                    // Show results
                    if (updateResults) {
                        let resultsHtml = '<p>Lade die Seite neu, um die neue Version zu verwenden.</p><ul>';
                        resultsHtml += '<li>Aktualisierte Dateien: ' + Number(data.files_updated || 0) + '</li>';
                        resultsHtml += '<li>Entfernte Dateien: ' + Number(data.files_removed || 0) + '</li>';
                        if (data.backup_path) {
                            resultsHtml += '<li>Backup: <code>' + escapeHtml(data.backup_path) + '</code></li>';
                        }
                        resultsHtml += '</ul>';
                        updateResults.innerHTML = resultsHtml;
                    }
                }, 1000);
            } else {
                setProgress(0, 'Update fehlgeschlagen');
                
                let errorMsg = data.error || 'Das Update ist fehlgeschlagen.';
                if (data.missing_extensions && data.missing_extensions.length > 0) {
                    errorMsg = 'Fehlende PHP-Erweiterungen: ' + data.missing_extensions.join(', ') + '\n' + errorMsg;
                }
                if (data.rollback) {
                    errorMsg += '\nDer alte Stand wurde wiederhergestellt. Versuche es später noch einmal.';
                }
                showError(errorMsg);
                
                // Show update available section again
                setTimeout(() => {
                    if (updateProgressSection) {
                        updateProgressSection.style.display = 'none';
                    }
                    if (updateAvailableSection) {
                        updateAvailableSection.style.display = '';
                    }
                }, 5000);
            }
        })
        .catch(error => {
            isUpdating = false;
            setProgress(0, 'Fehler aufgetreten');
            showError('Keine Antwort vom Server: ' + error.message);
            
            // Show update available section again
            setTimeout(() => {
                if (updateProgressSection) {
                    updateProgressSection.style.display = 'none';
                }
                if (updateAvailableSection) {
                    updateAvailableSection.style.display = '';
                }
            }, 3000);
        });
    }
    
    /**
     * Set progress bar and text
     */
    function setProgress(percent, text) {
        if (progressBarFill) {
            progressBarFill.style.width = percent + '%';
        }
        if (progressText) {
            progressText.textContent = text || '';
        }
    }
    
    /**
     * Set button loading state
     */
    function setButtonLoading(button, loading) {
        if (!button) return;
        
        button.disabled = loading;
        button.textContent = loading ? 'Suche nach Updates…' : 'Auf Updates prüfen';
    }
    
    function escapeHtml(text) {
        const div = document.createElement('div');
        div.textContent = text;
        return div.innerHTML;
    }
    
    /**
     * Show error message
     */
    function showError(message) {
        hideMessages();
        if (errorContainer) {
            errorContainer.textContent = message;
            errorContainer.style.display = 'block';
        }
    }
    
    /**
     * Show success message
     */
    function showSuccess(message) {
        hideMessages();
        if (successContainer) {
            successContainer.textContent = message;
            successContainer.style.display = 'block';
        }
    }
    
    /**
     * Hide all messages
     */
    function hideMessages() {
        if (errorContainer) errorContainer.style.display = 'none';
        if (successContainer) successContainer.style.display = 'none';
    }
    
    /**
     * Hide all sections
     */
    function hideAllSections() {
        if (updateAvailableSection) updateAvailableSection.style.display = 'none';
        if (noUpdateSection) noUpdateSection.style.display = 'none';
        if (updateProgressSection) updateProgressSection.style.display = 'none';
        if (updateCompleteSection) updateCompleteSection.style.display = 'none';
    }
})();
