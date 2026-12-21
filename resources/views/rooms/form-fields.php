<?php
$selectedBuildingId = (string) ($formData['building_id'] ?? '');
$floorPlaceholder = $selectedBuildingId === ''
    ? __t('select_building_first')
    : __t('select_floor');
?>
<div class="room-form-grid" data-room-form>
    <div class="room-form-field">
        <label for="room_number"><?= roomEscape(__t('room_number')) ?></label>
        <input
            type="text"
            id="room_number"
            name="room_number"
            maxlength="50"
            value="<?= roomEscape($formData['room_number']) ?>"
        >
        <small><?= roomEscape(__t('room_number_auto_hint')) ?></small>
    </div>

    <div class="room-form-field">
        <label for="room_name"><?= roomEscape(__t('room_name')) ?></label>
        <input
            type="text"
            id="room_name"
            name="room_name"
            maxlength="150"
            value="<?= roomEscape($formData['room_name']) ?>"
        >
        <small><?= roomEscape(__t('room_name_optional_help')) ?></small>
    </div>

    <div class="room-form-field">
        <label for="building_id">
            <?= roomEscape(__t('buildings')) ?><span>*</span>
        </label>
        <select id="building_id" name="building_id" required data-room-building>
            <option value=""><?= roomEscape(__t('select_building')) ?></option>
            <?php foreach ($buildings as $building): ?>
                <option
                    value="<?= (int) $building['id'] ?>"
                    <?= (string) $formData['building_id'] === (string) $building['id'] ? 'selected' : '' ?>
                >
                    <?= roomEscape($building['building_code'] . ' - ' . $building['building_name']) ?>
                </option>
            <?php endforeach; ?>
        </select>
    </div>

    <div class="room-form-field">
        <label for="floor_id">
            <?= roomEscape(__t('floor_name')) ?><span>*</span>
        </label>
        <select
            id="floor_id"
            name="floor_id"
            required
            data-room-floor
            data-empty-label="<?= roomEscape(__t('select_floor')) ?>"
            data-waiting-label="<?= roomEscape(__t('select_building_first')) ?>"
        >
            <option value=""><?= roomEscape($floorPlaceholder) ?></option>
            <?php foreach ($floors as $floor): ?>
                <option
                    value="<?= (int) $floor['id'] ?>"
                    data-building-id="<?= (int) $floor['building_id'] ?>"
                    data-floor-label="<?= roomEscape($floor['floor_number'] . ' - ' . $floor['floor_name']) ?>"
                    <?= (string) $formData['floor_id'] === (string) $floor['id'] ? 'selected' : '' ?>
                >
                    <?= roomEscape(
                        $floor['building_code'] . ' - ' . $floor['building_name']
                        . ' / ' . $floor['floor_number'] . ' - ' . $floor['floor_name']
                    ) ?>
                </option>
            <?php endforeach; ?>
        </select>
        <small
            id="selectedRoomFloor"
            class="room-floor-selection"
            aria-live="polite"
            data-selected-prefix="<?= roomEscape(__t('selected_floor')) ?>"
        ></small>
        <small
            class="room-floor-help"
            data-room-floor-help
            data-no-floors="<?= roomEscape(__t('no_floors_for_building')) ?>"
        ></small>
    </div>

    <div class="room-form-field">
        <label for="room_type"><?= roomEscape(__t('room_type')) ?></label>
        <select id="room_type" name="room_type" required>
            <?php foreach ($controller->getTypes() as $type): ?>
                <option
                    value="<?= roomEscape($type) ?>"
                    <?= $formData['room_type'] === $type ? 'selected' : '' ?>
                >
                    <?= roomEscape(roomTypeLabel($type)) ?>
                </option>
            <?php endforeach; ?>
        </select>
    </div>

    <div class="room-form-field">
        <label for="room_area"><?= roomEscape(__t('room_area')) ?></label>
        <input
            type="number"
            id="room_area"
            name="room_area"
            min="0.01"
            max="99999999.99"
            step="0.01"
            value="<?= roomEscape($formData['room_area']) ?>"
        >
    </div>

    <div class="room-form-field">
        <label for="room_status"><?= roomEscape(__t('room_status')) ?></label>
        <select id="room_status" name="room_status" required>
            <?php foreach ($controller->getStatuses() as $status): ?>
                <option
                    value="<?= roomEscape($status) ?>"
                    <?= $formData['room_status'] === $status ? 'selected' : '' ?>
                >
                    <?= roomEscape(roomStatusLabel($status)) ?>
                </option>
            <?php endforeach; ?>
        </select>
    </div>
</div>
