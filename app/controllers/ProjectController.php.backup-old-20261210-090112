<?php
declare(strict_types=1);

require_once __DIR__ . '/../config/app.php';
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../models/Project.php';
require_once __DIR__ . '/../middleware/AuthMiddleware.php';
require_once __DIR__ . '/../helpers/csrf.php';

class ProjectController
{
    private Project $projectModel;

    public function __construct(PDO $pdo)
    {
        $this->projectModel = new Project($pdo);
    }

    /**
     * Create project with budget and developer information.
     */
    public function create(array $data, int $adminId): int
    {
        $project = $this->normalizeProject($data);
        $budget = $this->normalizeBudget($data);
        $developer = $this->normalizeDeveloper($data);

        $this->validate($project);
        $this->validateRelatedData($budget, $developer);

        return $this->projectModel->create(
            $project,
            $budget,
            $developer,
            $adminId
        );
    }

    /**
     * Update project with related information.
     */
    public function update(int $id, array $data): bool
    {
        if ($id <= 0) {
            throw new InvalidArgumentException('Invalid project ID.');
        }

        $project = $this->normalizeProject($data);
        $budget = $this->normalizeBudget($data);
        $developer = $this->normalizeDeveloper($data);

        $this->validate($project);
        $this->validateRelatedData($budget, $developer);

        return $this->projectModel->update(
            $id,
            $project,
            $budget,
            $developer
        );
    }

    /**
     * Update only a project's budget information.
     */
    public function updateBudget(int $id, array $data): bool
    {
        if ($id <= 0) {
            throw new InvalidArgumentException('Invalid project ID.');
        }

        $existing = $this->find($id);

        if ($existing === null) {
            throw new InvalidArgumentException('Project not found.');
        }

        if (!array_key_exists('returned_to_department', $data)) {
            $data['returned_to_department'] = 0;
        }

        $budget = $this->normalizeBudget(array_replace($existing, $data));
        $this->validateBudget($budget, false);

        return $this->projectModel->updateBudget($id, $budget);
    }

    /**
     * Update only a project's developer information.
     */
    public function updateDeveloper(int $id, array $data): bool
    {
        if ($id <= 0) {
            throw new InvalidArgumentException('Invalid project ID.');
        }

        $existing = $this->find($id);

        if ($existing === null) {
            throw new InvalidArgumentException('Project not found.');
        }

        $developer = $this->normalizeDeveloper(
            array_replace($existing, $data)
        );
        $this->validateDeveloper($developer);

        return $this->projectModel->updateDeveloper($id, $developer);
    }

    /**
     * Delete project.
     */
    public function delete(int $id): bool
    {
        if ($id <= 0) {
            throw new InvalidArgumentException('Invalid project ID.');
        }

        return $this->projectModel->delete($id);
    }

    /**
     * Get one project.
     */
    public function find(int $id): ?array
    {
        if ($id <= 0) {
            return null;
        }

        return $this->projectModel->findById($id);
    }

    /**
     * Normalize project fields.
     */
    private function normalizeProject(array $data): array
    {
        $nullable = static function ($value): ?string {
            $value = trim((string) ($value ?? ''));
            return $value === '' ? null : $value;
        };

        $numericOrNull = static function ($value, string $field): ?float {
            $value = trim((string) ($value ?? ''));

            if ($value === '') {
                return null;
            }

            if (!is_numeric($value)) {
                throw new InvalidArgumentException(
                    $field . ' must be a number.'
                );
            }

            return (float) $value;
        };

        $locationParts = [];

        foreach (['state_region', 'district', 'township', 'town', 'village'] as $field) {
            $value = trim((string) ($data[$field] ?? ''));

            if ($value !== '') {
                $locationParts[] = $value;
            }
        }

        $structuredLocation = implode(', ', $locationParts);

        return [
            'project_code' => trim((string) ($data['project_code'] ?? '')),
            'project_name' => trim((string) ($data['project_name'] ?? '')),
            'work_category' => trim((string) ($data['work_category'] ?? '')),
            'construction_type' => trim((string) ($data['construction_type'] ?? '')),
            'engineering_type' => $nullable($data['engineering_type'] ?? null),

            'building_count' => (int) ($data['building_count'] ?? 1),
            'floors' => ($data['floors'] ?? '') === ''
                ? null
                : (int) $data['floors'],

            'area_size' => ($data['area_size'] ?? '') === ''
                ? null
                : (float) $data['area_size'],

            'area_unit' => $nullable($data['area_unit'] ?? null),
            'building_style' => $nullable($data['building_style'] ?? null),

            'ministry_org' => trim((string) ($data['ministry_org'] ?? '')),
            'executing_body' => $nullable($data['executing_body'] ?? null),
            'state_region' => $nullable($data['state_region'] ?? null),
            'district' => $nullable($data['district'] ?? null),
            'township' => $nullable($data['township'] ?? null),
            'town' => $nullable($data['town'] ?? null),
            'village' => $nullable($data['village'] ?? null),
            'foundation_type' => $nullable($data['foundation_type'] ?? null),
            'project_width' => $numericOrNull(
                $data['project_width'] ?? null,
                'Project width'
            ),
            'project_length' => $numericOrNull(
                $data['project_length'] ?? null,
                'Project length'
            ),
            'project_height' => $numericOrNull(
                $data['project_height'] ?? null,
                'Project height'
            ),
            'floor_height' => $numericOrNull(
                $data['floor_height'] ?? null,
                'Floor height'
            ),
            'room_layout' => $nullable($data['room_layout'] ?? null),
            'awarding_ministry' => $nullable(
                $data['awarding_ministry'] ?? null
            ),
            'awarding_department' => $nullable(
                $data['awarding_department'] ?? null
            ),
            'fiscal_year' => trim((string) ($data['fiscal_year'] ?? '')),
            'start_date' => $nullable($data['start_date'] ?? null),
            'end_date' => $nullable($data['end_date'] ?? null),

            'completion_percentage' =>
                (float) ($data['completion_percentage'] ?? 0),

            'location' => $structuredLocation !== ''
                ? $structuredLocation
                : trim((string) ($data['location'] ?? '')),

            'longitude' => ($data['longitude'] ?? '') === ''
                ? null
                : (float) $data['longitude'],

            'latitude' => ($data['latitude'] ?? '') === ''
                ? null
                : (float) $data['latitude'],

            'remarks' => $nullable($data['remarks'] ?? null),

            'project_status' =>
                trim((string) ($data['project_status'] ?? 'planned')),
        ];
    }

    /**
     * Normalize budget fields.
     */
    private function normalizeBudget(array $data): array
    {
        $numericOrNull = static function ($value, string $field): ?float {
            $value = trim((string) ($value ?? ''));

            if ($value === '') {
                return null;
            }

            if (!is_numeric($value)) {
                throw new InvalidArgumentException(
                    $field . ' must be a number.'
                );
            }

            return (float) $value;
        };

        return [
            'approval_order' => trim(
                (string) ($data['approval_order'] ?? '')
            ) ?: null,

            'estimated_cost_millions' => $numericOrNull(
                $data['estimated_cost_millions'] ?? null,
                'Estimated cost'
            ) ?? 0,

            'work_value' => $numericOrNull(
                $data['work_value'] ?? null,
                'Project value'
            ) ?? 0,

            'proposed_fund' => $numericOrNull(
                $data['proposed_fund'] ?? null,
                'Proposed fund'
            ),

            'approved_amount_millions' => $numericOrNull(
                $data['approved_amount_millions'] ?? null,
                'Approved amount'
            ),

            'funding_organization' => trim(
                (string) ($data['funding_organization'] ?? '')
            ) ?: null,

            'fund_title' => trim(
                (string) ($data['fund_title'] ?? '')
            ) ?: null,

            'budget_type' =>
                trim((string) ($data['budget_type'] ?? '')),

            'fund_type' =>
                trim((string) ($data['fund_type'] ?? '')),

            'tender_system' =>
                trim((string) ($data['tender_system'] ?? '')),

            'compliance_checked' =>
                !empty($data['compliance_checked']) ? 1 : 0,

            'returned_to_department' =>
                !empty($data['returned_to_department']) ? 1 : 0,
        ];
    }

    /**
     * Normalize developer fields.
     */
    private function normalizeDeveloper(array $data): array
    {
        $nullable = static function ($value): ?string {
            $value = trim((string) ($value ?? ''));
            return $value === '' ? null : $value;
        };

        return [
            'developer_type' =>
                trim((string) ($data['developer_type'] ?? '')),

            'developer_name' =>
                trim((string) ($data['developer_name'] ?? '')),

            'pic_name' => $nullable($data['pic_name'] ?? null),
            'pic_position' => $nullable($data['pic_position'] ?? null),
            'pic_address' => $nullable($data['pic_address'] ?? null),
            'pic_phone' => $nullable($data['pic_phone'] ?? null),
            'pic_email' => $nullable($data['pic_email'] ?? null),
        ];
    }

    /**
     * Validate main project information.
     */
    private function validate(array $project): void
    {
        $requiredFields = [
            'project_code' => 'Project code',
            'project_name' => 'Project name',
            'work_category' => 'Work category',
            'construction_type' => 'Construction type',
            'ministry_org' => 'Ministry / Organization',
            'fiscal_year' => 'Fiscal year',
            'location' => 'Location',
        ];

        foreach ($requiredFields as $field => $label) {
            if ($project[$field] === '') {
                throw new InvalidArgumentException(
                    $label . ' is required.'
                );
            }
        }

        if (mb_strlen($project['project_code']) > 50) {
            throw new InvalidArgumentException(
                'Project code must not exceed 50 characters.'
            );
        }

        if ($project['building_count'] < 1) {
            throw new InvalidArgumentException(
                'Building count must be at least 1.'
            );
        }

        if (
            $project['floors'] !== null &&
            $project['floors'] < 1
        ) {
            throw new InvalidArgumentException(
                'Floors must be at least 1.'
            );
        }

        if (
            $project['area_size'] !== null &&
            $project['area_size'] < 0
        ) {
            throw new InvalidArgumentException(
                'Area size cannot be negative.'
            );
        }

        if (
            $project['completion_percentage'] < 0 ||
            $project['completion_percentage'] > 100
        ) {
            throw new InvalidArgumentException(
                'Completion percentage must be between 0 and 100.'
            );
        }

        if (
            $project['longitude'] !== null &&
            ($project['longitude'] < -180 ||
             $project['longitude'] > 180)
        ) {
            throw new InvalidArgumentException(
                'Longitude must be between -180 and 180.'
            );
        }

        if (
            $project['latitude'] !== null &&
            ($project['latitude'] < -90 ||
             $project['latitude'] > 90)
        ) {
            throw new InvalidArgumentException(
                'Latitude must be between -90 and 90.'
            );
        }

        foreach ([
            'project_width' => 'Project width',
            'project_length' => 'Project length',
            'project_height' => 'Project height',
            'floor_height' => 'Floor height',
        ] as $field => $label) {
            if ($project[$field] !== null && $project[$field] < 0) {
                throw new InvalidArgumentException(
                    $label . ' cannot be negative.'
                );
            }
        }

        foreach (['start_date', 'end_date'] as $field) {
            if ($project[$field] === null) {
                continue;
            }

            $date = DateTimeImmutable::createFromFormat(
                '!Y-m-d',
                $project[$field]
            );

            if (!$date || $date->format('Y-m-d') !== $project[$field]) {
                throw new InvalidArgumentException(
                    ucfirst(str_replace('_', ' ', $field)) .
                    ' must be a valid date.'
                );
            }
        }

        if (
            $project['start_date'] !== null &&
            $project['end_date'] !== null &&
            $project['start_date'] > $project['end_date']
        ) {
            throw new InvalidArgumentException(
                'Project start date must not be after its end date.'
            );
        }

        $allowedStatuses = [
            'planned',
            'ongoing',
            'completed',
            'on_hold',
            'cancelled',
        ];

        if (!in_array(
            $project['project_status'],
            $allowedStatuses,
            true
        )) {
            throw new InvalidArgumentException(
                'Invalid project status.'
            );
        }
    }

    /**
     * Validate budget and developer information.
     */
    private function validateRelatedData(
        array $budget,
        array $developer
    ): void {
        $this->validateBudget($budget);
        $this->validateDeveloper($developer);
    }

    private function validateBudget(
        array $budget,
        bool $requireTenderSystem = true
    ): void
    {
        $requiredBudgetFields = [
            'budget_type' => 'Budget type',
            'fund_type' => 'Fund type',
        ];

        if ($requireTenderSystem) {
            $requiredBudgetFields['tender_system'] = 'Tender system';
        }

        foreach ($requiredBudgetFields as $field => $label) {
            if ($budget[$field] === '') {
                throw new InvalidArgumentException(
                    $label . ' is required.'
                );
            }
        }

        if ($budget['estimated_cost_millions'] < 0) {
            throw new InvalidArgumentException(
                'Estimated cost cannot be negative.'
            );
        }

        if ($budget['work_value'] < 0) {
            throw new InvalidArgumentException(
                'Work value cannot be negative.'
            );
        }

        foreach (['proposed_fund', 'approved_amount_millions'] as $field) {
            if ($budget[$field] !== null && $budget[$field] < 0) {
                throw new InvalidArgumentException(
                    ucfirst(str_replace('_', ' ', $field)) .
                    ' cannot be negative.'
                );
            }
        }
    }

    private function validateDeveloper(array $developer): void
    {
        if ($developer['developer_type'] === '') {
            throw new InvalidArgumentException(
                'Developer type is required.'
            );
        }

        if ($developer['developer_name'] === '') {
            throw new InvalidArgumentException(
                'Developer name is required.'
            );
        }

        if (mb_strlen($developer['developer_name']) > 255) {
            throw new InvalidArgumentException(
                'Developer name must not exceed 255 characters.'
            );
        }

        if (
            $developer['pic_phone'] !== null &&
            mb_strlen($developer['pic_phone']) > 30
        ) {
            throw new InvalidArgumentException(
                'PIC phone must not exceed 30 characters.'
            );
        }

        if (
            $developer['pic_email'] !== null &&
            filter_var($developer['pic_email'], FILTER_VALIDATE_EMAIL) === false
        ) {
            throw new InvalidArgumentException(
                'Contact email is invalid.'
            );
        }
    }
    public function advanceWorkflow(int $projectId): bool
    {
        if ($projectId <= 0) {
            throw new InvalidArgumentException('Invalid project ID.');
        }

        $project = $this->projectModel->findById($projectId);

        if (!$project) {
            throw new InvalidArgumentException('Project not found.');
        }

        $currentStatus = $project['workflow_status'] ?? 'collect_store';
        if ($currentStatus === 'draft') {
            $currentStatus = 'collect_store';
        }

        $workflowSteps = [
            'collect_store' => 'refine',
            'refine' => 'report_analyze',
            'report_analyze' => 'make_decision',
        ];

        if (!isset($workflowSteps[$currentStatus])) {
            throw new InvalidArgumentException(
                'This project has already completed the workflow or has an invalid workflow status.'
            );
        }

        return $this->projectModel->updateWorkflowStatus(
            $projectId,
            $workflowSteps[$currentStatus]
        );
    }
}