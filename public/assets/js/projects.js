
'use strict';

document.addEventListener('DOMContentLoaded', () => {
    const form = document.getElementById('projectWizard');

    if (!form) return;

    const steps = Array.from(
        document.querySelectorAll('.wizard-step[data-step]')
    );

    const panels = Array.from(
        document.querySelectorAll('.wizard-panel[data-panel]')
    );

    const previousButton = document.getElementById('previousStep');
    const nextButton = document.getElementById('nextStep');
    const submitButton = document.getElementById('submitProject');

    if (!steps.length || !panels.length || !previousButton ||
        !nextButton || !submitButton) {
        return;
    }

    let currentStep = 1;
    const totalSteps = panels.length;

    function showStep(stepNumber) {
        if (stepNumber < 1 || stepNumber > totalSteps) return;

        currentStep = stepNumber;

        panels.forEach((panel) => {
            const panelStep = Number(panel.dataset.panel);
            const isCurrent = panelStep === currentStep;
            panel.hidden = !isCurrent;
            panel.classList.toggle('active', isCurrent);
        });

        steps.forEach((step) => {
            const stepNumberValue = Number(step.dataset.step);

            step.classList.toggle(
                'active',
                stepNumberValue === currentStep
            );

            step.classList.toggle(
                'completed',
                stepNumberValue < currentStep
            );
            step.setAttribute(
                'aria-selected',
                String(stepNumberValue === currentStep)
            );
        });

        previousButton.hidden = currentStep === 1;
        nextButton.hidden = currentStep === totalSteps;
        submitButton.hidden = currentStep !== totalSteps;

        window.scrollTo({
            top: form.getBoundingClientRect().top + window.scrollY - 100,
            behavior: 'smooth'
        });
    }

    function validateCurrentStep() {
        const currentPanel = panels.find(
            (panel) => Number(panel.dataset.panel) === currentStep
        );

        if (!currentPanel) return false;

        const fields = Array.from(
            currentPanel.querySelectorAll(
                'input, select, textarea'
            )
        );

        for (const field of fields) {
            if (field.disabled || field.type === 'hidden') {
                continue;
            }

            if (!field.checkValidity()) {
                field.reportValidity();
                field.focus();
                return false;
            }
        }

        return true;
    }

    nextButton.addEventListener('click', () => {
        if (!validateCurrentStep()) return;

        if (currentStep < totalSteps) {
            showStep(currentStep + 1);
        }
    });

    previousButton.addEventListener('click', () => {
        if (currentStep > 1) {
            showStep(currentStep - 1);
        }
    });

    steps.forEach((step) => {
        step.addEventListener('click', () => {
            const targetStep = Number(step.dataset.step);
            showStep(targetStep);
        });

        step.addEventListener('keydown', (event) => {
            if (event.key === 'Enter' || event.key === ' ') {
                event.preventDefault();
                showStep(Number(step.dataset.step));
            }
        });
    });

    form.addEventListener('submit', (event) => {
        if (!validateCurrentStep()) {
            event.preventDefault();
            return;
        }

        if (!form.checkValidity()) {
            event.preventDefault();

            const invalidField = form.querySelector(':invalid');

            if (invalidField) {
                const invalidPanel = invalidField.closest(
                    '.wizard-panel'
                );

                if (invalidPanel) {
                    showStep(Number(invalidPanel.dataset.panel));
                }

                invalidField.reportValidity();
                invalidField.focus();
            }

            return;
        }

        submitButton.disabled = true;
        submitButton.textContent = 'သိမ်းဆည်းနေပါသည်...';
    });

    showStep(1);
});
