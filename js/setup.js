// Extracted JavaScript from setup.php
document.addEventListener('DOMContentLoaded', function() {
    const dropdown = document.getElementById('database_path_dropdown');
    const customInput = document.getElementById('database_path_custom');
    const customField = document.getElementById('database_path_custom_field');
    
    function toggleCustomInput() {
        if (dropdown.value === 'custom') {
            customField.style.display = '';
            customInput.required = true;
        } else {
            customField.style.display = 'none';
            customInput.required = false;
            customInput.value = '';
        }
    }
    
    dropdown.addEventListener('change', toggleCustomInput);
    toggleCustomInput(); // Initialize on page load
});

