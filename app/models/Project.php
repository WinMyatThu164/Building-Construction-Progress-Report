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
                    state_region,
                    district,
                    township,
                    town,
                    village,
                    foundation_type,
                    project_width,
                    project_length,
                    project_height,
                    floor_height,
                    room_layout,
                    awarding_ministry,
                    awarding_department,
                    fiscal_year,
                    start_date,
                    end_date,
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
                    :state_region,
                    :district,
                    :township,
                    :town,
                    :village,
                    :foundation_type,
                    :project_width,
                    :project_length,
                    :project_height,
                    :floor_height,
                    :room_layout,
                    :awarding_ministry,
                    :awarding_department,
                    :fiscal_year,
                    :start_date,
                    :end_date,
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
                'state_region' => $project['state_region'],
                'district' => $project['district'],
                'township' => $project['township'],
                'town' => $project['town'],
                'village' => $project['village'],
                'foundation_type' => $project['foundation_type'],
                'project_width' => $project['project_width'],
                'project_length' => $project['project_length'],
                'project_height' => $project['project_height'],
                'floor_height' => $project['floor_height'],
                'room_layout' => $project['room_layout'],
                'awarding_ministry' => $project['awarding_ministry'],
                'awarding_department' => $project['awarding_department'],
                'fiscal_year' => $project['fiscal_year'],
                'start_date' => $project['start_date'],
                'end_date' => $project['end_date'],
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
                    proposed_fund,
                    approved_amount_millions,
                    funding_organization,
                    fund_title,
                    budget_type,
                    fund_type,
                    tender_system,
                    compliance_checked,
                    returned_to_department
                ) VALUES (
                    :project_id,
                    :approval_order,
                    :estimated_cost_millions,
                    :work_value,
                    :proposed_fund,
                    :approved_amount_millions,
                    :funding_organization,
                    :fund_title,
                    :budget_type,
                    :fund_type,
                    :tender_system,
                    :compliance_checked,
                    :returned_to_department
                )
            ";

            $budgetStmt = $this->db->prepare($budgetSql);

            $budgetStmt->execute([
                'project_id' => $projectId,
                'approval_order' => $budget['approval_order'],
                'estimated_cost_millions' => $budget['estimated_cost_millions'],
                'work_value' => $budget['work_value'],
                'proposed_fund' => $budget['proposed_fund'],
                'approved_amount_millions' => $budget['approved_amount_millions'],
                'funding_organization' => $budget['funding_organization'],
                'fund_title' => $budget['fund_title'],
                'budget_type' => $budget['budget_type'],
                'fund_type' => $budget['fund_type'],
                'tender_system' => $budget['tender_system'],
                'compliance_checked' => $budget['compliance_checked'],
                'returned_to_department' => $budget['returned_to_department']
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
                    pic_phone,
                    pic_email
                ) VALUES (
                    :project_id,
                    :developer_type,
                    :developer_name,
                    :pic_name,
                    :pic_position,
                    :pic_address,
                    :pic_phone,
                    :pic_email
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
                'pic_phone' => $developer['pic_phone'],
                'pic_email' => $developer['pic_email']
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
     * Get All Projects with Valid Coordinates for Google Maps
     */
    public function getAllWithCoordinates(): array
    {
        $sql = "
            SELECT
                id,
                project_code,
                project_name,
                location,
                latitude,
                longitude,
                project_status,
                completion_percentage
            FROM projects
            WHERE
                latitude IS NOT NULL
                AND longitude IS NOT NULL
                AND latitude BETWEEN -90 AND 90
                AND longitude BETWEEN -180 AND 180
            ORDER BY created_at DESC, id DESC
        ";

        $stmt = $this->db->prepare($sql);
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

    public function getBudgetProjects(
        string $search = '',
        int $limit = 10,
        int $offset = 0
    ): array {
        return $this->getInformationProjects(
            'budget',
            $search,
            $limit,
            $offset
        );
    }

    public function countBudgetProjects(string $search = ''): int
    {
        return $this->countInformationProjects('budget', $search);
    }

    public function getDeveloperProjects(
        string $search = '',
        int $limit = 10,
        int $offset = 0
    ): array {
        return $this->getInformationProjects(
            'developer',
            $search,
            $limit,
            $offset
        );
    }

    public function countDeveloperProjects(string $search = ''): int
    {
        return $this->countInformationProjects('developer', $search);
    }

    private function getInformationProjects(
        string $section,
        string $search,
        int $limit,
        int $offset
    ): array {
        $limit = max(1, min($limit, 100));
        $offset = max(0, $offset);

        if ($section === 'budget') {
            $fields = '
                b.proposed_fund,
                b.approved_amount_millions,
                b.work_value,
                b.fund_type,
                b.budget_type,
                b.fund_title,
                b.returned_to_department
            ';
            $table = 'project_budgets';
            $searchField = 'b.funding_organization';
        } elseif ($section === 'developer') {
            $fields = '
                d.developer_type,
                d.developer_name,
                d.pic_name,
                d.pic_phone,
                d.pic_email
            ';
            $table = 'project_developers';
            $searchField = 'd.developer_name';
        } else {
            throw new InvalidArgumentException('Invalid project information section.');
        }

        $sql = "
            SELECT
                p.id,
                p.project_code,
                p.project_name,
                p.fiscal_year,
                {$fields}
            FROM projects p
            INNER JOIN {$table} " . ($section === 'budget' ? 'b' : 'd') . "
                ON " . ($section === 'budget' ? 'b' : 'd') . ".project_id = p.id
        ";

        if ($search !== '') {
            $sql .= "
                WHERE p.project_code LIKE :code_search
                    OR p.project_name LIKE :name_search
                    OR {$searchField} LIKE :related_search
            ";
        }

        $sql .= "
            ORDER BY p.created_at DESC, p.id DESC
            LIMIT :limit OFFSET :offset
        ";

        $stmt = $this->db->prepare($sql);

        if ($search !== '') {
            $searchTerm = '%' . $search . '%';
            $stmt->bindValue(':code_search', $searchTerm, PDO::PARAM_STR);
            $stmt->bindValue(':name_search', $searchTerm, PDO::PARAM_STR);
            $stmt->bindValue(':related_search', $searchTerm, PDO::PARAM_STR);
        }

        $stmt->bindValue(':limit', $limit, PDO::PARAM_INT);
        $stmt->bindValue(':offset', $offset, PDO::PARAM_INT);
        $stmt->execute();

        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    private function countInformationProjects(
        string $section,
        string $search
    ): int {
        if ($section === 'budget') {
            $table = 'project_budgets';
            $alias = 'b';
            $searchField = 'b.funding_organization';
        } elseif ($section === 'developer') {
            $table = 'project_developers';
            $alias = 'd';
            $searchField = 'd.developer_name';
        } else {
            throw new InvalidArgumentException('Invalid project information section.');
        }

        $sql = "
            SELECT COUNT(*)
            FROM projects p
            INNER JOIN {$table} {$alias}
                ON {$alias}.project_id = p.id
        ";

        if ($search !== '') {
            $sql .= "
                WHERE p.project_code LIKE :code_search
                    OR p.project_name LIKE :name_search
                    OR {$searchField} LIKE :related_search
            ";
        }

        $stmt = $this->db->prepare($sql);
        if ($search !== '') {
            $searchTerm = '%' . $search . '%';
            $stmt->execute([
                'code_search' => $searchTerm,
                'name_search' => $searchTerm,
                'related_search' => $searchTerm,
            ]);
        } else {
            $stmt->execute();
        }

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
                b.proposed_fund,
                b.approved_amount_millions,
                b.funding_organization,
                b.fund_title,
                b.budget_type,
                b.fund_type,
                b.tender_system,
                b.compliance_checked,
                b.returned_to_department,

                d.id AS developer_id,
                d.developer_type,
                d.developer_name,
                d.pic_name,
                d.pic_position,
                d.pic_address,
                d.pic_phone,
                d.pic_email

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
                    state_region = :state_region,
                    district = :district,
                    township = :township,
                    town = :town,
                    village = :village,
                    foundation_type = :foundation_type,
                    project_width = :project_width,
                    project_length = :project_length,
                    project_height = :project_height,
                    floor_height = :floor_height,
                    room_layout = :room_layout,
                    awarding_ministry = :awarding_ministry,
                    awarding_department = :awarding_department,
                    fiscal_year = :fiscal_year,
                    start_date = :start_date,
                    end_date = :end_date,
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
                'state_region' => $project['state_region'],
                'district' => $project['district'],
                'township' => $project['township'],
                'town' => $project['town'],
                'village' => $project['village'],
                'foundation_type' => $project['foundation_type'],
                'project_width' => $project['project_width'],
                'project_length' => $project['project_length'],
                'project_height' => $project['project_height'],
                'floor_height' => $project['floor_height'],
                'room_layout' => $project['room_layout'],
                'awarding_ministry' => $project['awarding_ministry'],
                'awarding_department' => $project['awarding_department'],
                'fiscal_year' => $project['fiscal_year'],
                'start_date' => $project['start_date'],
                'end_date' => $project['end_date'],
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
                    proposed_fund = :proposed_fund,
                    approved_amount_millions = :approved_amount_millions,
                    funding_organization = :funding_organization,
                    fund_title = :fund_title,
                    budget_type = :budget_type,
                    fund_type = :fund_type,
                    tender_system = :tender_system,
                    compliance_checked = :compliance_checked,
                    returned_to_department = :returned_to_department
                WHERE project_id = :project_id
            ";

            $budgetStmt = $this->db->prepare($budgetSql);

            $budgetStmt->execute([
                'approval_order' => $budget['approval_order'],
                'estimated_cost_millions' => $budget['estimated_cost_millions'],
                'work_value' => $budget['work_value'],
                'proposed_fund' => $budget['proposed_fund'],
                'approved_amount_millions' => $budget['approved_amount_millions'],
                'funding_organization' => $budget['funding_organization'],
                'fund_title' => $budget['fund_title'],
                'budget_type' => $budget['budget_type'],
                'fund_type' => $budget['fund_type'],
                'tender_system' => $budget['tender_system'],
                'compliance_checked' => $budget['compliance_checked'],
                'returned_to_department' => $budget['returned_to_department'],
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
                    pic_phone = :pic_phone,
                    pic_email = :pic_email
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
                'pic_email' => $developer['pic_email'],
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
     * Update only budget information for a project.
     */
    public function updateBudget(int $id, array $budget): bool
    {
        $stmt = $this->db->prepare("
            UPDATE project_budgets SET
                work_value = :work_value,
                proposed_fund = :proposed_fund,
                approved_amount_millions = :approved_amount_millions,
                funding_organization = :funding_organization,
                fund_title = :fund_title,
                budget_type = :budget_type,
                fund_type = :fund_type,
                returned_to_department = :returned_to_department
            WHERE project_id = :project_id
        ");

        $stmt->execute([
            'work_value' => $budget['work_value'],
            'proposed_fund' => $budget['proposed_fund'],
            'approved_amount_millions' => $budget['approved_amount_millions'],
            'funding_organization' => $budget['funding_organization'],
            'fund_title' => $budget['fund_title'],
            'budget_type' => $budget['budget_type'],
            'fund_type' => $budget['fund_type'],
            'returned_to_department' => $budget['returned_to_department'],
            'project_id' => $id,
        ]);

        if ($stmt->rowCount() === 0) {
            $exists = $this->db->prepare(
                'SELECT 1 FROM project_budgets WHERE project_id = :project_id'
            );
            $exists->execute(['project_id' => $id]);

            if (!$exists->fetchColumn()) {
                throw new RuntimeException(
                    'Budget information record not found.'
                );
            }
        }

        return true;
    }

    /**
     * Update only developer information for a project.
     */
    public function updateDeveloper(int $id, array $developer): bool
    {
        $stmt = $this->db->prepare("
            UPDATE project_developers SET
                developer_type = :developer_type,
                developer_name = :developer_name,
                pic_name = :pic_name,
                pic_position = :pic_position,
                pic_address = :pic_address,
                pic_phone = :pic_phone,
                pic_email = :pic_email
            WHERE project_id = :project_id
        ");

        $stmt->execute([
            'developer_type' => $developer['developer_type'],
            'developer_name' => $developer['developer_name'],
            'pic_name' => $developer['pic_name'],
            'pic_position' => $developer['pic_position'],
            'pic_address' => $developer['pic_address'],
            'pic_phone' => $developer['pic_phone'],
            'pic_email' => $developer['pic_email'],
            'project_id' => $id,
        ]);

        if ($stmt->rowCount() === 0) {
            $exists = $this->db->prepare(
                'SELECT 1 FROM project_developers WHERE project_id = :project_id'
            );
            $exists->execute(['project_id' => $id]);

            if (!$exists->fetchColumn()) {
                throw new RuntimeException(
                    'Developer information record not found.'
                );
            }
        }

        return true;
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
            'make_decision'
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
