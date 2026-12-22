// Modern Navigation JavaScript
function htmlEscape(text) {
    const div = document.createElement('div');
    div.textContent = text;
    return div.innerHTML;
}

function openAdminModal(isLogout = false) {
    const modal = document.getElementById('admin-modal');
    const loginContent = document.getElementById('admin-login-content');
    const logoutContent = document.getElementById('admin-logout-content');
    const modalTitle = document.getElementById('admin-modal-title');
    const messageContainer = document.getElementById('admin-message-container');
    const logoutMessageContainer = document.getElementById('admin-logout-message-container');
    
    // Clear any previous messages
    if (messageContainer) messageContainer.innerHTML = '';
    if (logoutMessageContainer) logoutMessageContainer.innerHTML = '';
    
    if (isLogout) {
        // Show logout content
        if (loginContent) loginContent.style.display = 'none';
        if (logoutContent) logoutContent.style.display = '';
        if (modalTitle) modalTitle.textContent = 'Admin-Modus beenden';
    } else {
        // Show login content
        if (loginContent) loginContent.style.display = '';
        if (logoutContent) logoutContent.style.display = 'none';
        if (modalTitle) modalTitle.textContent = 'Als Admin anmelden';
    }
    
    modal.style.display = 'block';
    if (!isLogout) document.getElementById('admin_password').focus();
}

function closeAdminModal() {
    const modal = document.getElementById('admin-modal');
    const messageContainer = document.getElementById('admin-message-container');
    const logoutMessageContainer = document.getElementById('admin-logout-message-container');
    
    // Clear messages when closing
    if (messageContainer) messageContainer.innerHTML = '';
    if (logoutMessageContainer) logoutMessageContainer.innerHTML = '';
    
    modal.style.display = 'none';
}

// Close modal on outside click
document.addEventListener('click', event => {
    if (event.target === document.getElementById('admin-modal')) closeAdminModal();
});

// Attach event listeners when DOM is ready
document.addEventListener('DOMContentLoaded', function() {
    document.querySelectorAll('[data-admin-login]').forEach(button => {
        button.addEventListener('click', () => openAdminModal());
    });
    document.querySelectorAll('[data-admin-logout]').forEach(button => {
        button.addEventListener('click', () => openAdminModal(true));
    });
    const adminModalClose = document.getElementById('admin-modal-close');
    if (adminModalClose) {
        adminModalClose.addEventListener('click', closeAdminModal);
    }
    document.addEventListener('keydown', event => {
        if (event.key === 'Escape' && document.getElementById('admin-modal').style.display === 'block') closeAdminModal();
    });
    
    // Handle admin logout form submission via AJAX
    const adminLogoutConfirm = document.getElementById('admin-logout-confirm');
    if (adminLogoutConfirm) {
        adminLogoutConfirm.addEventListener('click', async function(e) {
            e.preventDefault();
            
            const logoutMessageContainer = document.getElementById('admin-logout-message-container');
            const logoutButton = adminLogoutConfirm;
            
            // Clear previous messages
            if (logoutMessageContainer) {
                logoutMessageContainer.innerHTML = '';
            }
            
            // Disable button during request
            if (logoutButton) {
                logoutButton.disabled = true;
                logoutButton.textContent = 'Wird verarbeitet...';
            }
            
            try {
                const formData = new FormData();
                formData.append('admin_logout', '1');
                
                // Get CSRF token from the form (it should be in the admin-login-form)
                const csrfInput = document.querySelector('#admin-login-form input[name="csrf_token"]');
                if (!csrfInput) {
                    throw new Error('CSRF-Token nicht gefunden. Bitte Seite neu laden.');
                }
                formData.append('csrf_token', csrfInput.value);
                
                const basePath = window.basePath || '';
                const response = await fetch(`${basePath}api/admin.php`, {
                    method: 'POST',
                    headers: {
                        'X-Requested-With': 'XMLHttpRequest'
                    },
                    body: formData
                });
                
                // Get response text first (can only read once)
                const responseText = await response.text();
                
                // Check if response is OK
                if (!response.ok) {
                    throw new Error(responseText || `HTTP Fehler: ${response.status}`);
                }
                
                // Check content type before parsing JSON
                const contentType = response.headers.get('content-type');
                if (!contentType || !contentType.includes('application/json')) {
                    // If we got HTML, it means the page output HTML before processing the request
                    throw new Error('Server hat HTML statt JSON zurückgegeben. Möglicherweise wurde die Seite vor der Verarbeitung der Anfrage ausgegeben.');
                }
                
                // Parse JSON
                let data;
                try {
                    data = JSON.parse(responseText);
                } catch (parseError) {
                    throw new Error('Ungültige JSON-Antwort vom Server: ' + responseText.substring(0, 100));
                }
                
                if (data.success) {
                    // Show success message
                    if (logoutMessageContainer) {
                        logoutMessageContainer.innerHTML = '<p class="success-message">' + 
                            htmlEscape(data.message || 'Erfolgreich zu normalem Benutzer zurückgewechselt!') + 
                            '</p>';
                    }
                    
                    // Close modal after a short delay to show success message
                    setTimeout(() => {
                        closeAdminModal();
                        // Reload page to update admin status
                        window.location.reload();
                    }, 1500);
                } else {
                    // Show error message
                    if (logoutMessageContainer) {
                        logoutMessageContainer.innerHTML = '<p class="error-message">' + 
                            htmlEscape(data.error || 'Ein Fehler ist aufgetreten.') + 
                            '</p>';
                    }
                    
                    // Re-enable button
                    if (logoutButton) {
                        logoutButton.disabled = false;
                        logoutButton.textContent = 'Admin-Modus beenden';
                    }
                }
            } catch (error) {
                // Show error message with actual error details
                let errorMessage = 'Ein Fehler ist aufgetreten. Bitte versuchen Sie es erneut.';
                if (error.message) {
                    errorMessage = error.message;
                }
                
                if (logoutMessageContainer) {
                    logoutMessageContainer.innerHTML = '<p class="error-message">' + 
                        htmlEscape(errorMessage) + 
                        '</p>';
                }
                
                // Re-enable button
                if (logoutButton) {
                    logoutButton.disabled = false;
                    logoutButton.textContent = 'Admin-Modus beenden';
                }
                
                console.error('Admin logout error:', error);
            }
        });
    }
    
    // Handle admin login form submission via AJAX
    const adminLoginForm = document.getElementById('admin-login-form');
    if (adminLoginForm) {
        adminLoginForm.addEventListener('submit', async function(e) {
            e.preventDefault();
            
            // Only process if login content is visible (not logout)
            const loginContent = document.getElementById('admin-login-content');
            if (loginContent && loginContent.style.display === 'none') {
                return;
            }
            
            const formData = new FormData(adminLoginForm);
            const messageContainer = document.getElementById('admin-message-container');
            const submitButton = adminLoginForm.querySelector('button[type="submit"]');
            const passwordInput = document.getElementById('admin_password');
            
            // Clear previous messages
            if (messageContainer) {
                messageContainer.innerHTML = '';
            }
            
            // Disable submit button during request
            if (submitButton) {
                submitButton.disabled = true;
                submitButton.textContent = 'Wird verarbeitet...';
            }
            
            try {
                const basePath = window.basePath || '';
                const response = await fetch(`${basePath}api/admin.php`, {
                    method: 'POST',
                    headers: {
                        'X-Requested-With': 'XMLHttpRequest'
                    },
                    body: formData
                });
                
                // Get response text first (can only read once)
                const responseText = await response.text();
                
                // Parse JSON response
                let data;
                try {
                    data = JSON.parse(responseText);
                } catch (parseError) {
                    // If JSON parsing fails, show generic error
                    throw new Error('Ungültige Antwort vom Server: ' + responseText.substring(0, 100));
                }
                
                // Check if response is OK or if data indicates success
                if (!response.ok || !data.success) {
                    // Extract error message from response
                    const errorMessage = data.error || `HTTP Fehler: ${response.status}`;
                    
                    // Show error message
                    if (messageContainer) {
                        messageContainer.innerHTML = '<p class="error-message">' + 
                            htmlEscape(errorMessage) + 
                            '</p>';
                    }
                    
                    // Re-enable submit button
                    if (submitButton) {
                        submitButton.disabled = false;
                        submitButton.textContent = 'Als Admin anmelden';
                    }
                    
                    // Keep modal open - don't close it
                    return;
                }
                
                // Success case
                if (data.success) {
                    // Show success message
                    if (messageContainer) {
                        messageContainer.innerHTML = '<p class="success-message">' + 
                            htmlEscape(data.message || 'Erfolgreich als Admin angemeldet!') + 
                            '</p>';
                    }
                    
                    // Clear password field
                    if (passwordInput) {
                        passwordInput.value = '';
                    }
                    
                    // Close modal after a short delay to show success message
                    setTimeout(() => {
                        closeAdminModal();
                        // Reload page to update admin status
                        window.location.reload();
                    }, 1500);
                }
            } catch (error) {
                // Show error message with actual error details
                let errorMessage = 'Ein Fehler ist aufgetreten. Bitte versuchen Sie es erneut.';
                if (error.message) {
                    errorMessage = error.message;
                }
                
                if (messageContainer) {
                    messageContainer.innerHTML = '<p class="error-message">' + 
                        htmlEscape(errorMessage) + 
                        '</p>';
                }
                
                // Re-enable submit button
                if (submitButton) {
                    submitButton.disabled = false;
                    submitButton.textContent = 'Als Admin anmelden';
                }
                
                console.error('Admin login error:', error);
            }
        });
    }
});
