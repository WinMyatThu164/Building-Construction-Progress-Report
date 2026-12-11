<?php
declare(strict_types=1);

require_once __DIR__ . '/../config/app.php';
require_once __DIR__ . '/../models/Project.php';
require_once __DIR__ . '/../helpers/csrf.php';

class ProjectController
{
    private Project $projectModel;

    private const ALLOWED_STATUSES = [
        'planning',
        'ongoing',
        'completed',
        'on_hold',
        'cancelled',
    ];

    public function __construct(PDO $pdo)
    {
        $this->projectModel = new Project($pdo);
    }

    /**
     * Get all projects.
     */
    public function index(): array
    {
        return $this->projectModel->getAll();
    }

    /**
     * Find a project by ID.
     */
    public function find(int $id): ?array
    {
        if ($id <= 0) {
            return null;
        }

        return $this->projectModel->findById($id);
    }

    /**
     * Create a new project.
     */
    public function create(
        array $data,
        int $adminId,
        ?string $csrfToken = null
    ): int {
        if ($adminId <= 0) {
            throw new InvalidArgumentException('Invalid admin ID.');
        }

        if (!verifyCsrfToken($csrfToken)) {
            throw new RuntimeException('Invalid CSRF token.');
        }

        $project = $this->normalizeProject($data);

        $errors = $this->validate($project);

        if ($errors !== []) {
            throw new InvalidArgumentException(
                implode(' ', $errors)
            );
        }

        return $this->projectModel->create($project, $adminId);
    }

    /**
     * Update an existing project.
     */
    public function update(
        int $id,
        array $data,
        ?string $csrfToken = null
    ): bool {
        if ($id <= 0) {
            throw new InvalidArgumentException('Invalid project ID.');
        }

        if (!verifyCsrfToken($csrfToken)) {
            throw new RuntimeException('Invalid CSRF token.');
        }

        $existing = $this->projectModel->findById($id);

        if ($existing === null) {
            throw new RuntimeException('Project not found.');
        }

        $project = $this->normalizeProject($data);

        $errors = $this->validate($project, $id);

        if ($errors !== []) {
            throw new InvalidArgumentException(
                implode(' ', $errors)
            );
        }

        $updated = $this->projectModel->update($id, $project);

        if (!$updated) {
            // An unchanged record is still a successful update.
            return $this->projectModel->findById($id) !== null;
        }

        return true;
    }

    /**
     * Delete a project.
     */
    public function delete(
        int $id,
        ?string $csrfToken = null
    ): bool {
        if ($id <= 0) {
            throw new InvalidArgumentException('Invalid project ID.');
        }

        if (!verifyCsrfToken($csrfToken)) {
            throw new RuntimeException('Invalid CSRF token.');
        }

        if ($this->projectModel->findById($id) === null) {
            throw new RuntimeException('Project not found.');
        }

        try {
            return $this->projectModel->delete($id);
        } catch (PDOException $e) {
            if ($e->getCode() === '23000') {
                throw new RuntimeException(
                    'This project cannot be deleted because related records exist.',
                    0,
                    $e
                );
            }

            throw $e;
        }
    }

    /**
     * Validate normalized project data.
     */
    public function validate(
        array $project,
        ?int $excludeId = null
    ): array {
        $errors = [];

        if ($project['project_name'] === '') {
            $errors[] = 'Project name is required.';
        } elseif (strlen($project['project_name']) > 200) {
            $errors[] = 'Project name must not exceed 200 characters.';
        }

        $lengthLimits = [
            'ministry_name' => 200,
            'department_name' => 200,
            'state_region' => 100,
            'district' => 100,
            'township' => 100,
        ];

        foreach ($lengthLimits as $field => $limit) {
            if (
                $project[$field] !== null &&
                strlen($project[$field]) > $limit
            ) {
                $errors[] = ucfirst(str_replace('_', ' ', $field))
                    . " must not exceed {$limit} characters.";
            }
        }

        if (!in_array(
            $project['project_status'],
            self::ALLOWED_STATUSES,
            true
        )) {
            $errors[] = 'Invalid project status.';
        }

        $latitude = $project['latitude'];
        $longitude = $project['longitude'];

        if (($latitude === null) !== ($longitude === null)) {
            $errors[] = 'Latitude and longitude must both be provided.';
        }

        if ($latitude !== null) {
            if (
                !is_numeric($latitude) ||
                (float) $latitude < -90 ||
                (float) $latitude > 90
            ) {
                $errors[] = 'Latitude must be between -90 and 90.';
            }
        }

        if ($longitude !== null) {
            if (
                !is_numeric($longitude) ||
                (float) $longitude < -180 ||
                (float) $longitude > 180
            ) {
                $errors[] = 'Longitude must be between -180 and 180.';
            }
        }

        $startDate = $project['start_date'];
        $endDate = $project['expected_end_date'];

        if (
            $startDate !== null &&
            !$this->isValidDate($startDate)
        ) {
            $errors[] = 'Invalid project start date.';
        }

        if (
            $endDate !== null &&
            !$this->isValidDate($endDate)
        ) {
            $errors[] = 'Invalid expected end date.';
        }

        if (
            $startDate !== null &&
            $endDate !== null &&
            $this->isValidDate($startDate) &&
            $this->isValidDate($endDate) &&
            $endDate < $startDate
        ) {
            $errors[] = 'Expected end date cannot be before start date.';
        }

        return $errors;
    }

    /**
     * Normalize project input data.
     */
    public function normalizeProject(array $data): array
    {
        $stringFields = [
            'project_code',
            'project_name',
            'description',
            'ministry_name',
            'department_name',
            'state_region',
            'district',
            'township',
            'location',
            'latitude',
            'longitude',
            'start_date',
            'fiscal_year',
            'expected_end_date',
            'project_status',
        ];

        $project = [];

        foreach ($stringFields as $field) {
            $value = $data[$field] ?? null;

            if ($value !== null && !is_scalar($value)) {
                throw new InvalidArgumentException(
                    "Invalid value for {$field}."
                );
            }

            $value = $value === null
                ? ''
                : trim((string) $value);

            if ($field === 'project_code') {
                $value = strtoupper($value);
            }

            if ($field === 'project_status' && $value === '') {
                $value = 'planning';
            }

            $requiredFields = ['project_name'];

            $project[$field] = $value === ''
                ? (in_array($field, $requiredFields, true) ? '' : null)
                : $value;
        }

        $project['project_code'] ??= null;
        $project['project_name'] ??= null;
        $project['project_status'] ??= 'planning';

        return $project;
    }

    /**
     * Validate a YYYY-MM-DD date.
     */
    private function isValidDate(string $date): bool
    {
        $parsed = DateTimeImmutable::createFromFormat('!Y-m-d', $date);
        $errors = DateTimeImmutable::getLastErrors();

        return $parsed !== false
            && $parsed->format('Y-m-d') === $date
            && (
                $errors === false ||
                (
                    $errors['warning_count'] === 0 &&
                    $errors['error_count'] === 0
                )
            );
    }
}
