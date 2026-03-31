// SVC Repair - Global JS
'use strict';

// Flash auto-hide (also handled in footer.php inline)
document.addEventListener('DOMContentLoaded', () => {
    setTimeout(() => {
        document.getElementById('flash-msg')?.remove();
    }, 5000);

    // Auto-uppercase inputs with data-uppercase
    document.querySelectorAll('[data-uppercase]').forEach(el => {
        el.addEventListener('input', () => { el.value = el.value.toUpperCase(); });
    });
});
