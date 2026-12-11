'use strict';

document.addEventListener('DOMContentLoaded', function () {
    const totalHeight = document.getElementById('total_height');
    const floorHeight = document.getElementById('floor_height');
    const floorCount = document.getElementById('calculated_floor_count');
    const helpText = document.getElementById('floorCalculationHelp');

    if (!totalHeight || !floorHeight || !floorCount || !helpText) {
        return;
    }

    function toCents(value) {
        if (!/^\d+(?:\.\d{1,2})?$/.test(value)) {
            return null;
        }

        const parts = value.split('.');
        const whole = Number(parts[0]);
        const fraction = Number(((parts[1] || '') + '00').slice(0, 2));

        if (!Number.isSafeInteger(whole) || whole > 99999999) {
            return null;
        }

        return whole * 100 + fraction;
    }

    function updateFloorCount() {
        if (totalHeight.value === '' || floorHeight.value === '') {
            floorCount.value = '';
            helpText.textContent = helpText.dataset.prompt;
            return;
        }

        const total = toCents(totalHeight.value);
        const floor = toCents(floorHeight.value);

        if (total === null || floor === null || total <= 0 || floor <= 0) {
            floorCount.value = '';
            helpText.textContent = helpText.dataset.invalid;
            return;
        }

        const wholeFloors = Math.floor(total / floor);
        const remainder = total % floor;
        const count = Math.max(
            1,
            wholeFloors + (remainder * 2 >= floor ? 1 : 0)
        );
        const maximum = Number(floorCount.dataset.maxCount);

        if (!Number.isSafeInteger(count) || count > maximum) {
            floorCount.value = '';
            helpText.textContent = helpText.dataset.maximum;
            return;
        }

        floorCount.value = String(count);
        helpText.textContent = helpText.dataset.valid;
    }

    totalHeight.addEventListener('input', updateFloorCount);
    floorHeight.addEventListener('input', updateFloorCount);
    updateFloorCount();
});
