<?php
declare(strict_types=1);

require_once __DIR__ . '/../models/ProgressReport.php';
require_once __DIR__ . '/../helpers/csrf.php';

class ProgressReportController
{
    private ProgressReport $reportModel;

    public function __construct(PDO $pdo)
    {
        $this->reportModel = new ProgressReport($pdo);
    }

    public function getProjects(): array
    {
        return $this->reportModel->getProjects();
    }

    public function getBuildings(): array
    {
        return $this->reportModel->getBuildings();
    }

    public function getList(array $filters, int $page, int $pageSize = 15): array
    {
        $page = max(1, $page);
        $total = $this->reportModel->countList($filters);
        $pages = max(1, (int) ceil($total / $pageSize));
        $page = min($page, $pages);

        return [
            'reports' => $this->reportModel->getList(
                $filters,
                $pageSize,
                ($page - 1) * $pageSize
            ),
            'total' => $total,
            'page' => $page,
            'pages' => $pages,
        ];
    }

    public function find(int $id): ?array
    {
        return $id > 0 ? $this->reportModel->findById($id) : null;
    }

    public function isLatest(int $id): bool
    {
        return $id > 0 && $this->reportModel->isLatest($id);
    }

    public function getLatestPercentage(int $projectId, int $buildingId): ?float
    {
        $report = $this->reportModel->getLatestForBuilding($projectId, $buildingId);

        return $report === null ? null : (float) $report['completion_percentage'];
    }

    public function create(array $input, int $adminId, ?string $csrfToken): int
    {
        if (!verifyCsrfToken($csrfToken)) {
            throw new RuntimeException('invalid_csrf_token');
        }

        $data = $this->validateReport($input);
        $data['created_by'] = $adminId;
        $data['submitted_by_name'] = trim(
            (string) ($_SESSION['admin_name'] ?? '')
        ) ?: 'Administrator';

        $previous = $this->reportModel->getPreviousPercentage(
            $data['project_id'],
            $data['building_id'],
            $data['report_date']
        );
        $data['previous_completion_percentage'] = $previous;

        if (
            $previous !== null
            && $data['completion_percentage'] < $previous
            && trim($data['notes']) === ''
        ) {
            throw new InvalidArgumentException('progress_decrease_requires_notes');
        }

        return $this->reportModel->create($data);
    }

    public function update(int $id, array $input, ?string $csrfToken): bool
    {
        if (!verifyCsrfToken($csrfToken)) {
            throw new RuntimeException('invalid_csrf_token');
        }

        $report = $this->reportModel->findById($id);

        if ($report === null) {
            throw new InvalidArgumentException('progress_report_not_found');
        }

        $data = $this->validateReport($input);
        $data['created_by'] = (int) $report['created_by'];
        $data['submitted_by_name'] = (string) (
            $report['submitted_by_name'] ?? ''
        );

        $previous = $this->reportModel->getPreviousPercentage(
            $data['project_id'],
            $data['building_id'],
            $data['report_date'],
            $id
        );
        $data['previous_completion_percentage'] = $previous;

        if (
            $previous !== null
            && $data['completion_percentage'] < $previous
            && trim($data['notes']) === ''
        ) {
            throw new InvalidArgumentException('progress_decrease_requires_notes');
        }

        return $this->reportModel->update($id, $data);
    }

    public function delete(int $id, ?string $csrfToken): bool
    {
        if (!verifyCsrfToken($csrfToken)) {
            throw new RuntimeException('invalid_csrf_token');
        }

        $report = $this->reportModel->findById($id);

        if ($report === null) {
            throw new InvalidArgumentException('progress_report_not_found');
        }

        if ($this->reportModel->isLatest($id)) {
            throw new InvalidArgumentException('cannot_delete_latest_progress_report');
        }

        return $this->reportModel->delete($id);
    }

    private function validateReport(array $input): array
    {
        $projectId = $this->parsePositiveId($input['project_id'] ?? null);
        $buildingId = $this->parsePositiveId($input['building_id'] ?? null);
        $reportType = $this->readString($input, 'report_type');
        $reportDate = $this->readString($input, 'report_date');
        $percentageText = $this->readString($input, 'completion_percentage');
        $contact = $this->readString($input, 'contact_information');
        $notes = $this->readString($input, 'notes');
        $workDescription = $this->readString($input, 'work_description');
        $issues = $this->readString($input, 'issues');
        $recommendations = $this->readString($input, 'recommendations');

        if (
            $projectId === null
            || $buildingId === null
            || !$this->reportModel->buildingBelongsToProject(
                $buildingId,
                $projectId
            )
        ) {
            throw new InvalidArgumentException('invalid_project_building');
        }

        if (!in_array($reportType, ['weekly', 'monthly'], true)) {
            throw new InvalidArgumentException('invalid_report_type');
        }

        if (!$this->isValidDate($reportDate)) {
            throw new InvalidArgumentException('invalid_report_date');
        }

        if (
            $percentageText === ''
            || !preg_match('/^(?:\d+(?:\.\d{1,2})?|100)$/D', $percentageText)
        ) {
            throw new InvalidArgumentException('invalid_progress_percentage');
        }

        $percentage = (float) $percentageText;

        if ($percentage < 0 || $percentage > 100) {
            throw new InvalidArgumentException('invalid_progress_percentage');
        }

        if (mb_strlen($contact) > 255) {
            throw new InvalidArgumentException('invalid_contact_information');
        }

        [$periodStart, $periodEnd] = $this->getPeriodDates(
            $reportType,
            $reportDate
        );

        return [
            'project_id' => $projectId,
            'building_id' => $buildingId,
            'report_type' => $reportType,
            'report_date' => $reportDate,
            'period_start' => $periodStart,
            'period_end' => $periodEnd,
            'completion_percentage' => number_format($percentage, 2, '.', ''),
            'previous_completion_percentage' => null,
            'work_description' => $workDescription !== '' ? $workDescription : null,
            'issues' => $issues !== '' ? $issues : null,
            'recommendations' => $recommendations !== '' ? $recommendations : null,
            'remarks' => null,
            'submitted_by_name' => '',
            'contact_information' => $contact !== '' ? $contact : null,
            'notes' => $notes !== '' ? $notes : null,
        ];
    }

    private function getPeriodDates(string $reportType, string $reportDate): array
    {
        $date = new DateTimeImmutable($reportDate);

        if ($reportType === 'monthly') {
            $start = $date->modify('first day of this month')->format('Y-m-d');
            $end = $date->modify('last day of this month')->format('Y-m-d');

            return [$start, $end];
        }

        $weekday = (int) $date->format('N');
        $start = $date->modify('-' . ($weekday - 1) . ' days')->format('Y-m-d');
        $end = $date->modify('+' . (7 - $weekday) . ' days')->format('Y-m-d');

        return [$start, $end];
    }

    private function parsePositiveId(mixed $value): ?int
    {
        if (!is_scalar($value)) {
            return null;
        }

        $value = trim((string) $value);

        if (!preg_match('/^[1-9]\d*$/D', $value)) {
            return null;
        }

        $id = filter_var($value, FILTER_VALIDATE_INT);

        return $id !== false && $id > 0 ? $id : null;
    }

    private function readString(array $input, string $key): string
    {
        $value = $input[$key] ?? '';

        if (!is_scalar($value)) {
            throw new InvalidArgumentException('invalid_report_input');
        }

        return trim((string) $value);
    }

    private function isValidDate(string $date): bool
    {
        $parsed = DateTimeImmutable::createFromFormat('!Y-m-d', $date);
        $errors = DateTimeImmutable::getLastErrors();

        return $parsed !== false
            && $parsed->format('Y-m-d') === $date
            && (
                $errors === false
                || (
                    $errors['warning_count'] === 0
                    && $errors['error_count'] === 0
                )
            );
    }
}
