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
            'fiscal_year' => trim((string) ($data['fiscal_year'] ?? '')),

            'completion_percentage' =>
                (float) ($data['completion_percentage'] ?? 0),

            'location' => trim((string) ($data['location'] ?? '')),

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
        return [
            'approval_order' => trim(
                (string) ($data['approval_order'] ?? '')
            ) ?: null,

            'estimated_cost_millions' =>
                (float) ($data['estimated_cost_millions'] ?? 0),

            'work_value' =>
                (float) ($data['work_value'] ?? 0),

            'budget_type' =>
                trim((string) ($data['budget_type'] ?? '')),

            'fund_type' =>
                trim((string) ($data['fund_type'] ?? '')),

            'tender_system' =>
                trim((string) ($data['tender_system'] ?? '')),

            'compliance_checked' =>
                !empty($data['compliance_checked']) ? 1 : 0,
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
        $requiredBudgetFields = [
            'budget_type' => 'Budget type',
            'fund_type' => 'Fund type',
            'tender_system' => 'Tender system',
        ];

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