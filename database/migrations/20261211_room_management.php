<?php
declare(strict_types=1);

require_once __DIR__ . '/../../app/config/database.php';

$schema = $pdo->query('SELECT DATABASE()')->fetchColumn();

if (!is_string($schema) || $schema === '') {
    throw new RuntimeException('Unable to determine the active database.');
}

$columnCheck = $pdo->prepare(
    'SELECT COLUMN_TYPE, IS_NULLABLE
     FROM information_schema.COLUMNS
     WHERE TABLE_SCHEMA = :schema
       AND TABLE_NAME = :table
       AND COLUMN_NAME = :column'
);
$columnCheck->execute([
    'schema' => $schema,
    'table' => 'buildings',
    'column' => 'planned_room_count',
]);
$plannedRoomCountColumn = $columnCheck->fetch(PDO::FETCH_ASSOC);

if ($plannedRoomCountColumn === false) {
    $pdo->exec(
        'ALTER TABLE buildings
         ADD COLUMN planned_room_count SMALLINT UNSIGNED NULL
         AFTER floor_height'
    );
} elseif (
    strtolower((string) $plannedRoomCountColumn['COLUMN_TYPE']) !== 'smallint unsigned'
    || $plannedRoomCountColumn['IS_NULLABLE'] !== 'YES'
) {
    throw new RuntimeException(
        'The existing planned_room_count column has an incompatible definition.'
    );
}

$floorIndexes = $pdo->prepare(
    'SELECT INDEX_NAME, NON_UNIQUE,
            GROUP_CONCAT(COLUMN_NAME ORDER BY SEQ_IN_INDEX SEPARATOR \',\') AS columns_list
     FROM information_schema.STATISTICS
     WHERE TABLE_SCHEMA = :schema
       AND TABLE_NAME = :table
     GROUP BY INDEX_NAME, NON_UNIQUE'
);
$floorIndexes->execute([
    'schema' => $schema,
    'table' => 'building_floors',
]);
$hasBuildingFloorUniqueIndex = false;

foreach ($floorIndexes->fetchAll(PDO::FETCH_ASSOC) as $index) {
    if (
        (int) $index['NON_UNIQUE'] === 0
        && $index['columns_list'] === 'building_id,id'
    ) {
        $hasBuildingFloorUniqueIndex = true;
        break;
    }

    if ($index['INDEX_NAME'] === 'uq_building_floors_building_id_id') {
        throw new RuntimeException(
            'The existing building/floor index has an incompatible definition.'
        );
    }
}

if (!$hasBuildingFloorUniqueIndex) {
    $pdo->exec(
        'ALTER TABLE building_floors
         ADD UNIQUE KEY uq_building_floors_building_id_id (building_id, id)'
    );
}

$roomTableCheck = $pdo->prepare(
    'SELECT COUNT(*)
     FROM information_schema.TABLES
     WHERE TABLE_SCHEMA = :schema
       AND TABLE_NAME = :table'
);
$roomTableCheck->execute([
    'schema' => $schema,
    'table' => 'building_rooms',
]);

if ((int) $roomTableCheck->fetchColumn() === 0) {
    $pdo->exec(
        "CREATE TABLE building_rooms (
            id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
            building_id BIGINT UNSIGNED NOT NULL,
            floor_id BIGINT UNSIGNED NOT NULL,
            room_number VARCHAR(50) NOT NULL,
            room_name VARCHAR(150) NULL,
            room_type ENUM(
                'office',
                'bedroom',
                'living_room',
                'kitchen',
                'bathroom',
                'meeting_room',
                'storage',
                'other'
            ) NOT NULL DEFAULT 'other',
            room_area DECIMAL(10, 2) NULL,
            room_status ENUM(
                'available',
                'occupied',
                'under_maintenance'
            ) NOT NULL DEFAULT 'available',
            created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
            updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP
                ON UPDATE CURRENT_TIMESTAMP,
            PRIMARY KEY (id),
            UNIQUE KEY uq_room_floor_number (floor_id, room_number),
            KEY idx_room_building_floor (building_id, floor_id),
            KEY idx_room_status (room_status),
            CONSTRAINT fk_room_building
                FOREIGN KEY (building_id) REFERENCES buildings (id)
                ON DELETE RESTRICT ON UPDATE CASCADE,
            CONSTRAINT fk_room_building_floor
                FOREIGN KEY (building_id, floor_id)
                REFERENCES building_floors (building_id, id)
                ON DELETE RESTRICT ON UPDATE CASCADE,
            CONSTRAINT chk_room_area_positive
                CHECK (room_area IS NULL OR room_area > 0)
        ) ENGINE=InnoDB
          DEFAULT CHARSET=utf8mb4
          COLLATE=utf8mb4_unicode_ci"
    );
}

$roomNameCheck = $pdo->prepare(
    'SELECT COLUMN_TYPE, IS_NULLABLE
     FROM information_schema.COLUMNS
     WHERE TABLE_SCHEMA = :schema
       AND TABLE_NAME = :table
       AND COLUMN_NAME = :column'
);
$roomNameCheck->execute([
    'schema' => $schema,
    'table' => 'building_rooms',
    'column' => 'room_name',
]);
$roomNameColumn = $roomNameCheck->fetch(PDO::FETCH_ASSOC);

if (
    $roomNameColumn === false
    || strtolower((string) $roomNameColumn['COLUMN_TYPE']) !== 'varchar(150)'
) {
    throw new RuntimeException(
        'The existing room_name column has an incompatible definition.'
    );
}

if ($roomNameColumn['IS_NULLABLE'] !== 'YES') {
    $pdo->exec(
        'ALTER TABLE building_rooms
         MODIFY COLUMN room_name VARCHAR(150)
             CHARACTER SET utf8mb4
             COLLATE utf8mb4_unicode_ci
             NULL'
    );
}

$requiredRoomColumns = [
    'id',
    'building_id',
    'floor_id',
    'room_number',
    'room_name',
    'room_type',
    'room_area',
    'room_status',
    'created_at',
    'updated_at',
];
$roomColumnsCheck = $pdo->prepare(
    'SELECT COLUMN_NAME
     FROM information_schema.COLUMNS
     WHERE TABLE_SCHEMA = :schema
       AND TABLE_NAME = :table'
);
$roomColumnsCheck->execute([
    'schema' => $schema,
    'table' => 'building_rooms',
]);
$roomColumns = $roomColumnsCheck->fetchAll(PDO::FETCH_COLUMN);
$missingRoomColumns = array_diff($requiredRoomColumns, $roomColumns);

if ($missingRoomColumns !== []) {
    throw new RuntimeException(
        'The existing building_rooms table is missing required columns.'
    );
}

echo "Room management migration applied successfully.\n";
