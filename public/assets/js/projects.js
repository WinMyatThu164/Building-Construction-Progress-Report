'use strict';

document.addEventListener('DOMContentLoaded', () => {
    const form = document.getElementById('projectCreateForm');
    const submitButton = document.getElementById('submitProject');

    if (!form || !submitButton) return;

    form.addEventListener('submit', (event) => {
        if (!form.checkValidity()) {
            event.preventDefault();
            form.reportValidity();
            return;
        }

        submitButton.disabled = true;
        submitButton.textContent = 'သိမ်းဆည်းနေပါသည်...';
    });
});
