document.addEventListener('DOMContentLoaded', () => {
    const buildingSelect = document.querySelector('[data-room-building]');
    const floorSelect = document.querySelector('[data-room-floor]');

    if (buildingSelect && floorSelect) {
        const isForm = Boolean(buildingSelect.closest('[data-room-form]'));
        const floorOptions = Array.from(floorSelect.options).filter(
            (option) => option.value !== ''
        );
        const floorPlaceholder = floorSelect.options[0];
        const summary = document.getElementById('selectedRoomFloor');
        const floorHelp = document.querySelector('[data-room-floor-help]');

        const updateFloors = (resetSelection) => {
            const buildingId = buildingSelect.value;

            floorOptions.forEach((option) => {
                const matches = isForm
                    ? buildingId !== '' && option.dataset.buildingId === buildingId
                    : buildingId === '' || option.dataset.buildingId === buildingId;

                option.hidden = !matches;
                option.disabled = !matches;
            });

            const availableFloors = floorOptions.filter(
                (option) => !option.disabled
            ).length;

            if (isForm) {
                const hasBuilding = buildingId !== '';
                const hasFloors = availableFloors > 0;
                floorSelect.disabled = !hasBuilding || !hasFloors;
                floorPlaceholder.textContent = !hasBuilding
                    ? floorSelect.dataset.waitingLabel || ''
                    : floorSelect.dataset.emptyLabel || '';
            }

            if (floorHelp) {
                floorHelp.textContent = isForm && buildingId !== '' && availableFloors === 0
                    ? floorHelp.dataset.noFloors || ''
                    : '';
            }

            const selectedOption = floorSelect.selectedOptions[0];
            if (
                resetSelection
                || (
                    selectedOption
                    && selectedOption.value !== ''
                    && selectedOption.disabled
                )
            ) {
                floorSelect.value = '';
            }

            if (summary) {
                const currentOption = floorSelect.selectedOptions[0];
                summary.textContent = currentOption && currentOption.value !== ''
                    ? `${summary.dataset.selectedPrefix || ''}: ${currentOption.dataset.floorLabel || ''}`
                    : '';
            }
        };

        buildingSelect.addEventListener('change', () => updateFloors(true));
        floorSelect.addEventListener('change', () => updateFloors(false));
        updateFloors(false);
    }

    const modal = document.getElementById('roomDeleteModal');
    if (!modal) {
        return;
    }

    const idField = document.getElementById('roomDeleteId');
    const target = document.getElementById('roomDeleteTarget');
    const cancelButton = modal.querySelector('.room-cancel-delete');
    let activeTrigger = null;

    const closeModal = () => {
        modal.hidden = true;
        modal.setAttribute('aria-hidden', 'true');
        if (activeTrigger) {
            activeTrigger.focus();
        }
    };

    document.querySelectorAll('.room-delete-trigger').forEach((trigger) => {
        trigger.addEventListener('click', () => {
            activeTrigger = trigger;
            idField.value = trigger.dataset.roomId || '';
            target.textContent = trigger.dataset.roomLabel || '';
            modal.hidden = false;
            modal.setAttribute('aria-hidden', 'false');
            cancelButton.focus();
        });
    });

    cancelButton.addEventListener('click', closeModal);
    modal.addEventListener('click', (event) => {
        if (event.target === modal) {
            closeModal();
        }
    });
    document.addEventListener('keydown', (event) => {
        if (event.key === 'Escape' && !modal.hidden) {
            closeModal();
        }
    });
});
