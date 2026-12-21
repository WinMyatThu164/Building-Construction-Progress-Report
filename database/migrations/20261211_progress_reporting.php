<?php
declare(strict_types=1);

require_once __DIR__ . '/../../app/config/database.php';

$schema = $pdo->query('SELECT DATABASE()')->fetchColumn();

if (!is_string($schema) || $schema === '') {
    throw new RuntimeException('Unable to determine the active database.');
}

$requiredColumns = [
    'project_id' => 'BIGINT UNSIGNED NULL AFTER building_id',
    'previous_completion_percentage' => 'DECIMAL(5,2) NULL AFTER completion_percentage',
    'submitted_by_name' => 'VARCHAR(200) NULL AFTER created_by',
    'contact_information' => 'VARCHAR(255) NULL AFTER submitted_by_name',
    'notes' => 'TEXT NULL AFTER remarks',
];

$columnCheck = $pdo->prepare(
    'SELECT COLUMN_NAME
     FROM information_schema.COLUMNS
     WHERE TABLE_SCHEMA = :schema
       AND TABLE_NAME = :table'
);
$columnCheck->execute([
    'schema' => $schema,
    'table' => 'progress_reports',
]);
$existingColumns = $columnCheck->fetchAll(PDO::FETCH_COLUMN);

foreach ($requiredColumns as $column => $definition) {
    if (!in_array($column, $existingColumns, true)) {
        $pdo->exec(
            'ALTER TABLE progress_reports
             ADD COLUMN ' . $column . ' ' . $definition
        );
    }
}

$pdo->exec(
    'UPDATE progress_reports pr
     INNER JOIN buildings b ON b.id = pr.building_id
     SET pr.project_id = b.project_id
     WHERE pr.project_id IS NULL'
);

$pdo->exec(
    'UPDATE progress_reports
     SET submitted_by_name = (
         SELECT full_name
         FROM admins
         WHERE admins.id = progress_reports.created_by
     )
     WHERE submitted_by_name IS NULL'
);

$projectColumn = $pdo->prepare(
    'SELECT IS_NULLABLE
     FROM information_schema.COLUMNS
     WHERE TABLE_SCHEMA = :schema
       AND TABLE_NAME = :table
       AND COLUMN_NAME = :column'
);
$projectColumn->execute([
    'schema' => $schema,
    'table' => 'progress_reports',
    'column' => 'project_id',
]);
$projectColumnRow = $projectColumn->fetch(PDO::FETCH_ASSOC);

if (
    $projectColumnRow === false
    || (string) $projectColumnRow['IS_NULLABLE'] !== 'YES'
) {
    throw new RuntimeException(
        'The existing progress_reports project_id column is incompatible.'
    );
}

$pdo->exec(
    'ALTER TABLE progress_reports
     MODIFY COLUMN project_id BIGINT UNSIGNED NOT NULL'
);

$indexCheck = $pdo->prepare(
    'SELECT INDEX_NAME
     FROM information_schema.STATISTICS
     WHERE TABLE_SCHEMA = :schema
       AND TABLE_NAME = :table
       AND INDEX_NAME = :index_name
     LIMIT 1'
);

$indexCheck->execute([
    'schema' => $schema,
    'table' => 'progress_reports',
    'index_name' => 'idx_progress_project_building_date',
]);

if ($indexCheck->fetchColumn() === false) {
    $pdo->exec(
        'ALTER TABLE progress_reports
         ADD INDEX idx_progress_project_building_date (
             project_id,
             building_id,
             report_date,
             id
         )'
    );
}

$foreignKeyCheck = $pdo->prepare(
    'SELECT COUNT(*)
     FROM information_schema.REFERENTIAL_CONSTRAINTS
     WHERE CONSTRAINT_SCHEMA = :schema
       AND TABLE_NAME = :table
       AND CONSTRAINT_NAME = :constraint_name'
);

$foreignKeyCheck->execute([
    'schema' => $schema,
    'table' => 'progress_reports',
    'constraint_name' => 'fk_progress_project',
]);

if ((int) $foreignKeyCheck->fetchColumn() === 0) {
    $pdo->exec(
        'ALTER TABLE progress_reports
         ADD CONSTRAINT fk_progress_project
         FOREIGN KEY (project_id) REFERENCES projects (id)
         ON DELETE RESTRICT ON UPDATE CASCADE'
    );
}

echo "Progress reporting migration applied successfully.\n";
