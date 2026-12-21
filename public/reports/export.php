<?php
declare(strict_types=1);

require_once __DIR__ . '/../../app/config/app.php';
require_once __DIR__ . '/../../app/config/database.php';
require_once __DIR__ . '/../../app/middleware/AuthMiddleware.php';
require_once __DIR__ . '/../../app/controllers/ReportController.php';

AuthMiddleware::check();

$format = is_scalar($_GET['format'] ?? null)
    ? strtolower((string) $_GET['format'])
    : 'csv';

if (!in_array($format, ['csv', 'xls'], true)) {
    http_response_code(400);
    exit('Invalid export format.');
}

$readId = static function (string $key): int {
    $value = $_GET[$key] ?? null;
    if (!is_scalar($value)) {
        return 0;
    }
    $id = filter_var((string) $value, FILTER_VALIDATE_INT);
    return $id !== false && $id > 0 ? $id : 0;
};

$readDate = static function (string $key): string {
    $value = $_GET[$key] ?? '';
    if (!is_scalar($value)) {
        return '';
    }

    $date = trim((string) $value);
    $parsed = DateTimeImmutable::createFromFormat('!Y-m-d', $date);
    $errors = DateTimeImmutable::getLastErrors();

    if (
        $date === ''
        || $parsed === false
        || $parsed->format('Y-m-d') !== $date
        || (
            $errors !== false
            && ($errors['warning_count'] !== 0 || $errors['error_count'] !== 0)
        )
    ) {
        return '';
    }

    return $date;
};

$projectId = $readId('project_id');
$buildingId = $readId('building_id');
$reportType = is_scalar($_GET['report_type'] ?? null)
    ? (string) $_GET['report_type']
    : '';

if (!in_array($reportType, ['weekly', 'monthly'], true)) {
    $reportType = '';
}

$startDate = $readDate('start_date');
$endDate = $readDate('end_date');

if ($startDate !== '' && $endDate !== '' && $startDate > $endDate) {
    [$startDate, $endDate] = [$endDate, $startDate];
}

$controller = new ReportController($pdo);
$filters = [
    'project_id' => $projectId,
    'building_id' => $buildingId,
    'report_type' => $reportType,
    'start_date' => $startDate,
    'end_date' => $endDate,
];

$rows = $controller->getReportRows($filters, 5000);

$headers = [
    'Report Date',
    'Project Code',
    'Project Name',
    'Building Code',
    'Building Name',
    'Report Type',
    'Period Start',
    'Period End',
    'Previous Progress (%)',
    'Current Progress (%)',
    'Progress Change (%)',
    'Work Description',
    'Issues',
    'Recommendations',
    'Remarks',
    'Notes',
    'Submitted By',
];

$exportRows = [];

foreach ($rows as $row) {
    $previous = $row['previous_completion_percentage'] === null
        ? null
        : (float) $row['previous_completion_percentage'];
    $current = (float) $row['completion_percentage'];

    $exportRows[] = [
        $row['report_date'],
        $row['project_code'],
        $row['project_name'],
        $row['building_code'],
        $row['building_name'],
        ucfirst((string) $row['report_type']),
        $row['period_start'],
        $row['period_end'],
        $previous === null ? '' : number_format($previous, 2, '.', ''),
        number_format($current, 2, '.', ''),
        $previous === null ? '' : number_format($current - $previous, 2, '.', ''),
        $row['work_description'],
        $row['issues'],
        $row['recommendations'],
        $row['remarks'],
        $row['notes'],
        $row['submitted_by_name'],
    ];
}

$filename = 'bcms-progress-reports-' . date('Ymd-His');

if ($format === 'csv') {
    header('Content-Type: text/csv; charset=UTF-8');
    header('Content-Disposition: attachment; filename="' . $filename . '.csv"');
    header('X-Content-Type-Options: nosniff');

    $output = fopen('php://output', 'wb');
    if ($output === false) {
        http_response_code(500);
        exit('Unable to create export.');
    }

    fwrite($output, "\xEF\xBB\xBF");
    fputcsv($output, $headers);

    foreach ($exportRows as $exportRow) {
        fputcsv($output, $exportRow);
    }

    fclose($output);
    exit;
}

header('Content-Type: application/vnd.ms-excel; charset=UTF-8');
header('Content-Disposition: attachment; filename="' . $filename . '.xls"');
header('X-Content-Type-Options: nosniff');

$escape = static fn (mixed $value): string => htmlspecialchars(
    (string) $value,
    ENT_QUOTES | ENT_SUBSTITUTE,
    'UTF-8'
);

echo "\xEF\xBB\xBF";
echo '<!DOCTYPE html><html><head><meta charset="UTF-8"></head><body>';
echo '<table border="1"><thead><tr>';

foreach ($headers as $header) {
    echo '<th>' . $escape($header) . '</th>';
}

echo '</tr></thead><tbody>';

foreach ($exportRows as $exportRow) {
    echo '<tr>';
    foreach ($exportRow as $value) {
        echo '<td>' . $escape($value) . '</td>';
    }
    echo '</tr>';
}

echo '</tbody></table></body></html>';
