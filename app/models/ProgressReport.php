<?php
declare(strict_types=1);

class ProgressReport
{
    private PDO $pdo;

    public function __construct(PDO $pdo)
    {
        $this->pdo = $pdo;
    }

    public function getProjects(): array
    {
        return $this->pdo->query(
            'SELECT id, project_code, project_name
             FROM projects
             ORDER BY project_code ASC, id ASC'
        )->fetchAll(PDO::FETCH_ASSOC);
    }

    public function getBuildings(): array
    {
        return $this->pdo->query(
            'SELECT
                b.id,
                b.project_id,
                b.building_code,
                b.building_name,
                p.project_code,
                p.project_name
             FROM buildings b
             INNER JOIN projects p ON p.id = b.project_id
             ORDER BY p.project_code ASC, b.building_code ASC, b.id ASC'
        )->fetchAll(PDO::FETCH_ASSOC);
    }

    public function getList(array $filters, int $limit, int $offset): array
    {
        [$where, $params] = $this->buildFilterQuery($filters);
        $whereSql = $where === [] ? '' : ' WHERE ' . implode(' AND ', $where);
        $sql = "
            SELECT
                pr.*,
                p.project_code,
                p.project_name,
                b.building_code,
                b.building_name
            FROM progress_reports pr
            INNER JOIN projects p ON p.id = pr.project_id
            INNER JOIN buildings b
                ON b.id = pr.building_id AND b.project_id = pr.project_id
            {$whereSql}
            ORDER BY pr.report_date DESC, pr.id DESC
            LIMIT :limit OFFSET :offset
        ";
        $stmt = $this->pdo->prepare($sql);

        foreach ($params as $name => $value) {
            $stmt->bindValue(':' . $name, $value);
        }

        $stmt->bindValue(':limit', $limit, PDO::PARAM_INT);
        $stmt->bindValue(':offset', $offset, PDO::PARAM_INT);
        $stmt->execute();

        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    public function countList(array $filters): int
    {
        [$where, $params] = $this->buildFilterQuery($filters);
        $whereSql = $where === [] ? '' : ' WHERE ' . implode(' AND ', $where);
        $stmt = $this->pdo->prepare(
            "SELECT COUNT(*)
             FROM progress_reports pr
             INNER JOIN projects p ON p.id = pr.project_id
             INNER JOIN buildings b
                ON b.id = pr.building_id AND b.project_id = pr.project_id
             {$whereSql}"
        );
        $stmt->execute($params);

        return (int) $stmt->fetchColumn();
    }

    public function findById(int $id): ?array
    {
        if ($id <= 0) {
            return null;
        }

        $stmt = $this->pdo->prepare(
            'SELECT
                pr.*,
                p.project_code,
                p.project_name,
                b.building_code,
                b.building_name
             FROM progress_reports pr
             INNER JOIN projects p ON p.id = pr.project_id
             INNER JOIN buildings b
                ON b.id = pr.building_id AND b.project_id = pr.project_id
             WHERE pr.id = :id
             LIMIT 1'
        );
        $stmt->execute(['id' => $id]);
        $report = $stmt->fetch(PDO::FETCH_ASSOC);

        return $report ?: null;
    }

    public function buildingBelongsToProject(int $buildingId, int $projectId): bool
    {
        if ($buildingId <= 0 || $projectId <= 0) {
            return false;
        }

        $stmt = $this->pdo->prepare(
            'SELECT 1
             FROM buildings
             WHERE id = :building_id AND project_id = :project_id
             LIMIT 1'
        );
        $stmt->execute([
            'building_id' => $buildingId,
            'project_id' => $projectId,
        ]);

        return $stmt->fetchColumn() !== false;
    }

    public function getPreviousPercentage(
        int $projectId,
        int $buildingId,
        ?string $reportDate = null,
        ?int $excludeId = null
    ): ?float {
        $sql = 'SELECT completion_percentage
                FROM progress_reports
                WHERE project_id = :project_id
                  AND building_id = :building_id';
        $params = [
            'project_id' => $projectId,
            'building_id' => $buildingId,
        ];

        if ($excludeId !== null) {
            $params['report_date'] = $reportDate;
            $params['exclude_id'] = $excludeId;
            $sql .= ' AND (
                report_date < :report_date
                OR (report_date = :report_date AND id < :exclude_id)
            )';
        } elseif ($reportDate !== null) {
            $sql .= ' AND report_date <= :report_date';
            $params['report_date'] = $reportDate;
        }

        $sql .= ' ORDER BY report_date DESC, id DESC LIMIT 1';
        $stmt = $this->pdo->prepare($sql);
        $stmt->execute($params);
        $value = $stmt->fetchColumn();

        return $value === false ? null : (float) $value;
    }

    public function isLatest(int $id): bool
    {
        $report = $this->findById($id);

        if ($report === null) {
            return false;
        }

        $latest = $this->getLatestForBuilding(
            (int) $report['project_id'],
            (int) $report['building_id']
        );

        return $latest !== null && (int) $latest['id'] === $id;
    }

    public function getLatestForBuilding(
        int $projectId,
        int $buildingId
    ): ?array {
        $stmt = $this->pdo->prepare(
            'SELECT *
             FROM progress_reports
             WHERE project_id = :project_id
               AND building_id = :building_id
             ORDER BY report_date DESC, id DESC
             LIMIT 1'
        );
        $stmt->execute([
            'project_id' => $projectId,
            'building_id' => $buildingId,
        ]);
        $row = $stmt->fetch(PDO::FETCH_ASSOC);

        return $row ?: null;
    }

    public function create(array $data): int
    {
        $startedTransaction = !$this->pdo->inTransaction();

        if ($startedTransaction) {
            $this->pdo->beginTransaction();
        }

        try {
            $stmt = $this->pdo->prepare(
            'INSERT INTO progress_reports (
                project_id,
                building_id,
                report_type,
                report_date,
                period_start,
                period_end,
                completion_percentage,
                previous_completion_percentage,
                work_description,
                issues,
                recommendations,
                remarks,
                submitted_by_name,
                contact_information,
                notes,
                created_by
             ) VALUES (
                :project_id,
                :building_id,
                :report_type,
                :report_date,
                :period_start,
                :period_end,
                :completion_percentage,
                :previous_completion_percentage,
                :work_description,
                :issues,
                :recommendations,
                :remarks,
                :submitted_by_name,
                :contact_information,
                :notes,
                :created_by
             )'
            );
            $stmt->execute($data);
            $reportId = (int) $this->pdo->lastInsertId();

            if ($startedTransaction) {
                $this->pdo->commit();
            }

            return $reportId;
        } catch (Throwable $exception) {
            if ($startedTransaction && $this->pdo->inTransaction()) {
                $this->pdo->rollBack();
            }

            throw $exception;
        }
    }

    public function update(int $id, array $data): bool
    {
        $stmt = $this->pdo->prepare(
            'UPDATE progress_reports SET
                project_id = :project_id,
                building_id = :building_id,
                report_type = :report_type,
                report_date = :report_date,
                period_start = :period_start,
                period_end = :period_end,
                completion_percentage = :completion_percentage,
                previous_completion_percentage = :previous_completion_percentage,
                work_description = :work_description,
                issues = :issues,
                recommendations = :recommendations,
                remarks = :remarks,
                submitted_by_name = :submitted_by_name,
                contact_information = :contact_information,
                notes = :notes
             WHERE id = :id'
        );
        $data['id'] = $id;
        $stmt->execute($data);

        return $stmt->rowCount() > 0;
    }

    public function delete(int $id): bool
    {
        $stmt = $this->pdo->prepare(
            'DELETE FROM progress_reports WHERE id = :id'
        );
        $stmt->execute(['id' => $id]);

        return $stmt->rowCount() > 0;
    }

    private function buildFilterQuery(array $filters): array
    {
        $where = [];
        $params = [];
        $search = trim((string) ($filters['search'] ?? ''));
        $projectId = (int) ($filters['project_id'] ?? 0);
        $buildingId = (int) ($filters['building_id'] ?? 0);
        $reportType = (string) ($filters['report_type'] ?? '');
        $reportDate = (string) ($filters['report_date'] ?? '');

        if ($search !== '') {
            $pattern = '%' . $search . '%';
            $where[] = '(p.project_name LIKE :search_project
                         OR p.project_code LIKE :search_project_code
                         OR b.building_name LIKE :search_building
                         OR b.building_code LIKE :search_building_code
                         OR pr.notes LIKE :search_notes
                         OR pr.work_description LIKE :search_description)';
            $params['search_project'] = $pattern;
            $params['search_project_code'] = $pattern;
            $params['search_building'] = $pattern;
            $params['search_building_code'] = $pattern;
            $params['search_notes'] = $pattern;
            $params['search_description'] = $pattern;
        }

        if ($projectId > 0) {
            $where[] = 'pr.project_id = :project_id';
            $params['project_id'] = $projectId;
        }

        if ($buildingId > 0) {
            $where[] = 'pr.building_id = :building_id';
            $params['building_id'] = $buildingId;
        }

        if (in_array($reportType, ['weekly', 'monthly'], true)) {
            $where[] = 'pr.report_type = :report_type';
            $params['report_type'] = $reportType;
        }

        if ($reportDate !== '') {
            $where[] = 'pr.report_date = :report_date';
            $params['report_date'] = $reportDate;
        }

        return [$where, $params];
    }
}
