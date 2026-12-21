document.addEventListener('DOMContentLoaded', () => {
    const attachmentInput = document.querySelector('[data-progress-attachments]');
    const selectedFiles = document.querySelector('[data-progress-selected-files]');

    if (attachmentInput && selectedFiles) {
        const renderSelectedFiles = () => {
            selectedFiles.replaceChildren();

            if (attachmentInput.files.length === 0) {
                return;
            }

            const heading = document.createElement('strong');
            heading.textContent = selectedFiles.dataset.label || '';
            selectedFiles.appendChild(heading);

            Array.from(attachmentInput.files).forEach((file, index) => {
                const row = document.createElement('div');
                row.className = 'progress-selected-file';

                const name = document.createElement('span');
                name.textContent = `${file.name} (${formatFileSize(file.size)})`;

                const remove = document.createElement('button');
                remove.type = 'button';
                remove.textContent = selectedFiles.dataset.removeLabel || 'Remove';
                remove.addEventListener('click', () => {
                    const transfer = new DataTransfer();

                    Array.from(attachmentInput.files).forEach((currentFile, currentIndex) => {
                        if (currentIndex !== index) {
                            transfer.items.add(currentFile);
                        }
                    });

                    attachmentInput.files = transfer.files;
                    renderSelectedFiles();
                });

                row.append(name, remove);
                selectedFiles.appendChild(row);
            });
        };

        const formatFileSize = (bytes) => {
            if (bytes < 1024) {
                return `${bytes} B`;
            }
            if (bytes < 1048576) {
                return `${(bytes / 1024).toFixed(1)} KB`;
            }
            return `${(bytes / 1048576).toFixed(2)} MB`;
        };

        attachmentInput.addEventListener('change', renderSelectedFiles);
    }

    document.querySelectorAll('[data-progress-project]').forEach((projectSelect) => {
        const form = projectSelect.closest('[data-progress-form], [data-progress-filter]');
        const buildingSelect = form?.querySelector('[data-progress-building]');
        if (!buildingSelect) {
            return;
        }

        const updateBuildings = (resetSelection) => {
            const projectId = projectSelect.value;
            const options = Array.from(buildingSelect.options).filter((option) => option.value !== '');
            let visibleCount = 0;

            options.forEach((option) => {
                const matches = projectId === '' || option.dataset.projectId === projectId;
                option.hidden = !matches;
                option.disabled = !matches;
                if (matches) {
                    visibleCount++;
                }
            });

            if (resetSelection) {
                buildingSelect.value = '';
            }

            buildingSelect.disabled = projectId !== '' && visibleCount === 0;
        };

        projectSelect.addEventListener('change', () => updateBuildings(true));
        updateBuildings(false);
    });

    const deleteButton = document.querySelector('[data-progress-delete]');
    const modal = document.getElementById('progressDeleteModal');
    const cancelButton = document.querySelector('[data-progress-cancel]');

    if (!deleteButton || !modal) {
        return;
    }

    const closeModal = () => {
        modal.hidden = true;
        modal.setAttribute('aria-hidden', 'true');
        deleteButton.focus();
    };

    deleteButton.addEventListener('click', () => {
        modal.hidden = false;
        modal.setAttribute('aria-hidden', 'false');
        cancelButton?.focus();
    });
    cancelButton?.addEventListener('click', closeModal);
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
