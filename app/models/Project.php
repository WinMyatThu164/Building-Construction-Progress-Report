<?php
declare(strict_types=1);

class Project
{
    private PDO $db;

    public function __construct(PDO $db)
    {
        $this->db = $db;
    }

    /**
     * Create Project with Budget and Developer
     * Initial workflow: Collect & Store
     */
    public function create(
        array $project,
        array $budget,
        array $developer,
        int $adminId
    ): int {
        try {
            $this->db->beginTransaction();

            $sql = "
                INSERT INTO projects (
                    project_code,
                    project_name,
                    work_category,
                    construction_type,
                    engineering_type,
                    building_count,
                    floors,
                    area_size,
                    area_unit,
                    building_style,
                    ministry_org,
                    executing_body,
                    fiscal_year,
                    completion_percentage,
                    location,
                    longitude,
                    latitude,
                    remarks,
                    project_status,
                    workflow_status,
                    created_by
                ) VALUES (
                    :project_code,
                    :project_name,
                    :work_category,
                    :construction_type,
                    :engineering_type,
                    :building_count,
                    :floors,
                    :area_size,
                    :area_unit,
                    :building_style,
                    :ministry_org,
                    :executing_body,
                    :fiscal_year,
                    :completion_percentage,
                    :location,
                    :longitude,
                    :latitude,
                    :remarks,
                    :project_status,
                    :workflow_status,
                    :created_by
                )
            ";

            $stmt = $this->db->prepare($sql);

            $stmt->execute([
                'project_code' => $project['project_code'],
                'project_name' => $project['project_name'],
                'work_category' => $project['work_category'],
                'construction_type' => $project['construction_type'],
                'engineering_type' => $project['engineering_type'],
                'building_count' => $project['building_count'],
                'floors' => $project['floors'],
                'area_size' => $project['area_size'],
                'area_unit' => $project['area_unit'],
                'building_style' => $project['building_style'],
                'ministry_org' => $project['ministry_org'],
                'executing_body' => $project['executing_body'],
                'fiscal_year' => $project['fiscal_year'],
                'completion_percentage' => $project['completion_percentage'],
                'location' => $project['location'],
                'longitude' => $project['longitude'],
                'latitude' => $project['latitude'],
                'remarks' => $project['remarks'],
                'project_status' => $project['project_status'],

                // STEP 1: COLLECT & STORE
                'workflow_status' => 'collect_store',

                'created_by' => $adminId
            ]);

            $projectId = (int) $this->db->lastInsertId();

            // Save Budget
            $budgetSql = "
                INSERT INTO project_budgets (
                    project_id,
                    approval_order,
                    estimated_cost_millions,
                    work_value,
                    budget_type,
                    fund_type,
                    tender_system,
                    compliance_checked
                ) VALUES (
                    :project_id,
                    :approval_order,
                    :estimated_cost_millions,
                    :work_value,
                    :budget_type,
                    :fund_type,
                    :tender_system,
                    :compliance_checked
                )
            ";

            $budgetStmt = $this->db->prepare($budgetSql);

            $budgetStmt->execute([
                'project_id' => $projectId,
                'approval_order' => $budget['approval_order'],
                'estimated_cost_millions' => $budget['estimated_cost_millions'],
                'work_value' => $budget['work_value'],
                'budget_type' => $budget['budget_type'],
                'fund_type' => $budget['fund_type'],
                'tender_system' => $budget['tender_system'],
                'compliance_checked' => $budget['compliance_checked']
            ]);

            // Save Developer
            $developerSql = "
                INSERT INTO project_developers (
                    project_id,
                    developer_type,
                    developer_name,
                    pic_name,
                    pic_position,
                    pic_address,
                    pic_phone
                ) VALUES (
                    :project_id,
                    :developer_type,
                    :developer_name,
                    :pic_name,
                    :pic_position,
                    :pic_address,
                    :pic_phone
                )
            ";

            $developerStmt = $this->db->prepare($developerSql);

            $developerStmt->execute([
                'project_id' => $projectId,
                'developer_type' => $developer['developer_type'],
                'developer_name' => $developer['developer_name'],
                'pic_name' => $developer['pic_name'],
                'pic_position' => $developer['pic_position'],
                'pic_address' => $developer['pic_address'],
                'pic_phone' => $developer['pic_phone']
            ]);

            $this->db->commit();

            return $projectId;

        } catch (Throwable $e) {

            if ($this->db->inTransaction()) {
                $this->db->rollBack();
            }

            throw $e;
        }
    }

    /**
     * Get All Projects
     */
    public function getAll(
        string $search = '',
        int $limit = 10,
        int $offset = 0
    ): array {

        $limit = max(1, min($limit, 100));
        $offset = max(0, $offset);

        $sql = "
            SELECT
                p.id,
                p.project_code,
                p.project_name,
                p.work_category,
                p.construction_type,
                p.fiscal_year,
                p.completion_percentage,
                p.project_status,
                p.workflow_status,
                p.location,
                p.created_at
            FROM projects p
        ";

        if ($search !== '') {
            $sql .= "
                WHERE
                    p.project_code LIKE :search
                    OR p.project_name LIKE :search
                    OR p.work_category LIKE :search
                    OR p.ministry_org LIKE :search
                    OR p.location LIKE :search
            ";
        }

        $sql .= "
            ORDER BY p.created_at DESC, p.id DESC
            LIMIT :limit OFFSET :offset
        ";

        $stmt = $this->db->prepare($sql);

        if ($search !== '') {
            $stmt->bindValue(
                ':search',
                '%' . $search . '%',
                PDO::PARAM_STR
            );
        }

        $stmt->bindValue(':limit', $limit, PDO::PARAM_INT);
        $stmt->bindValue(':offset', $offset, PDO::PARAM_INT);

        $stmt->execute();

        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    /**
     * Count Projects
     */
    public function countAll(string $search = ''): int
    {
        $sql = "SELECT COUNT(*) FROM projects";

        if ($search !== '') {
            $sql .= "
                WHERE
                    project_code LIKE :search
                    OR project_name LIKE :search
                    OR work_category LIKE :search
                    OR ministry_org LIKE :search
                    OR location LIKE :search
            ";
        }

        $stmt = $this->db->prepare($sql);

        $stmt->execute(
            $search !== ''
                ? ['search' => '%' . $search . '%']
                : []
        );

        return (int) $stmt->fetchColumn();
    }

    /**
     * Find Project Details
     */
    public function findById(int $id): ?array
    {
        $sql = "
            SELECT
                p.*,

                b.id AS budget_id,
                b.approval_order,
                b.estimated_cost_millions,
                b.work_value,
                b.budget_type,
                b.fund_type,
                b.tender_system,
                b.compliance_checked,

                d.id AS developer_id,
                d.developer_type,
                d.developer_name,
                d.pic_name,
                d.pic_position,
                d.pic_address,
                d.pic_phone

            FROM projects p

            LEFT JOIN project_budgets b
                ON b.project_id = p.id

            LEFT JOIN project_developers d
                ON d.project_id = p.id

            WHERE p.id = :id
            LIMIT 1
        ";

        $stmt = $this->db->prepare($sql);

        $stmt->execute(['id' => $id]);

        $result = $stmt->fetch(PDO::FETCH_ASSOC);

        return $result ?: null;
    }

    /**
     * Update Project, Budget and Developer
     */
    public function update(
        int $id,
        array $project,
        array $budget,
        array $developer
    ): bool {

        try {
            $this->db->beginTransaction();

            // Update Project
            $sql = "
                UPDATE projects SET
                    project_code = :project_code,
                    project_name = :project_name,
                    work_category = :work_category,
                    construction_type = :construction_type,
                    engineering_type = :engineering_type,
                    building_count = :building_count,
                    floors = :floors,
                    area_size = :area_size,
                    area_unit = :area_unit,
                    building_style = :building_style,
                    ministry_org = :ministry_org,
                    executing_body = :executing_body,
                    fiscal_year = :fiscal_year,
                    completion_percentage = :completion_percentage,
                    location = :location,
                    longitude = :longitude,
                    latitude = :latitude,
                    remarks = :remarks,
                    project_status = :project_status
                WHERE id = :id
            ";

            $stmt = $this->db->prepare($sql);

            $stmt->execute([
                'project_code' => $project['project_code'],
                'project_name' => $project['project_name'],
                'work_category' => $project['work_category'],
                'construction_type' => $project['construction_type'],
                'engineering_type' => $project['engineering_type'],
                'building_count' => $project['building_count'],
                'floors' => $project['floors'],
                'area_size' => $project['area_size'],
                'area_unit' => $project['area_unit'],
                'building_style' => $project['building_style'],
                'ministry_org' => $project['ministry_org'],
                'executing_body' => $project['executing_body'],
                'fiscal_year' => $project['fiscal_year'],
                'completion_percentage' => $project['completion_percentage'],
                'location' => $project['location'],
                'longitude' => $project['longitude'],
                'latitude' => $project['latitude'],
                'remarks' => $project['remarks'],
                'project_status' => $project['project_status'],
                'id' => $id
            ]);

            // Update Budget
            $budgetSql = "
                UPDATE project_budgets SET
                    approval_order = :approval_order,
                    estimated_cost_millions = :estimated_cost_millions,
                    work_value = :work_value,
                    budget_type = :budget_type,
                    fund_type = :fund_type,
                    tender_system = :tender_system,
                    compliance_checked = :compliance_checked
                WHERE project_id = :project_id
            ";

            $budgetStmt = $this->db->prepare($budgetSql);

            $budgetStmt->execute([
                'approval_order' => $budget['approval_order'],
                'estimated_cost_millions' => $budget['estimated_cost_millions'],
                'work_value' => $budget['work_value'],
                'budget_type' => $budget['budget_type'],
                'fund_type' => $budget['fund_type'],
                'tender_system' => $budget['tender_system'],
                'compliance_checked' => $budget['compliance_checked'],
                'project_id' => $id
            ]);

            // Update Developer
            $developerSql = "
                UPDATE project_developers SET
                    developer_type = :developer_type,
                    developer_name = :developer_name,
                    pic_name = :pic_name,
                    pic_position = :pic_position,
                    pic_address = :pic_address,
                    pic_phone = :pic_phone
                WHERE project_id = :project_id
            ";

            $developerStmt = $this->db->prepare($developerSql);

            $developerStmt->execute([
                'developer_type' => $developer['developer_type'],
                'developer_name' => $developer['developer_name'],
                'pic_name' => $developer['pic_name'],
                'pic_position' => $developer['pic_position'],
                'pic_address' => $developer['pic_address'],
                'pic_phone' => $developer['pic_phone'],
                'project_id' => $id
            ]);

            $this->db->commit();

            return true;

        } catch (Throwable $e) {

            if ($this->db->inTransaction()) {
                $this->db->rollBack();
            }

            throw $e;
        }
    }

    /**
     * Update Workflow Stage
     */
    public function updateWorkflowStatus(
        int $id,
        string $status
    ): bool {

        $allowedStatuses = [
            'collect_store',
            'refine',
            'report_analyze',
            'make_decision',
            'pending_review',
            'under_review',
            'needs_correction',
            'approved',
            'rejected'
        ];

        if (!in_array($status, $allowedStatuses, true)) {
            throw new InvalidArgumentException(
                'Invalid workflow status.'
            );
        }

        $stmt = $this->db->prepare("
            UPDATE projects
            SET workflow_status = :status
            WHERE id = :id
        ");

        $stmt->execute([
            'status' => $status,
            'id' => $id
        ]);

        return $stmt->rowCount() > 0;
    }

    /**
     * Delete Project
     */
    public function delete(int $id): bool
    {
        $stmt = $this->db->prepare(
            "DELETE FROM projects WHERE id = :id"
        );

        $stmt->execute(['id' => $id]);

        return $stmt->rowCount() > 0;
    }
}
