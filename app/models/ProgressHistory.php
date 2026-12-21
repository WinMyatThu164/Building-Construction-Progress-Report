<?php
declare(strict_types=1);

class ProgressHistory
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
                pr.id,
                pr.project_id,
                pr.building_id,
                pr.report_type,
                pr.report_date,
                pr.completion_percentage,
                pr.previous_completion_percentage,
                pr.submitted_by_name,
                pr.notes,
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

    public function getBuildingAnalysis(
        int $projectId = 0,
        int $buildingId = 0
    ): array {
        $where = [];
        $params = [];

        if ($buildingId > 0) {
            $where[] = 'b.id = :building_id';
            $params['building_id'] = $buildingId;
        }

        if ($projectId > 0) {
            $where[] = 'b.project_id = :project_id';
            $params['project_id'] = $projectId;
        }

        $whereSql = $where === [] ? '' : ' WHERE ' . implode(' AND ', $where);
        $sql = "
            SELECT
                b.id AS building_id,
                b.building_code,
                b.building_name,
                p.id AS project_id,
                p.project_name,
                COUNT(pr.id) AS report_count,
                latest.completion_percentage AS latest_progress,
                latest.report_date AS last_report_date,
                latest.previous_completion_percentage AS previous_progress,
                latest.completion_percentage -
                    COALESCE(latest.previous_completion_percentage, 0)
                    AS total_progress_change
            FROM buildings b
            INNER JOIN projects p ON p.id = b.project_id
            LEFT JOIN progress_reports pr
                ON pr.building_id = b.id AND pr.project_id = b.project_id
            LEFT JOIN progress_reports latest
                ON latest.id = (
                    SELECT pr_latest.id
                    FROM progress_reports pr_latest
                    WHERE pr_latest.building_id = b.id
                      AND pr_latest.project_id = b.project_id
                    ORDER BY pr_latest.report_date DESC, pr_latest.id DESC
                    LIMIT 1
                )
            {$whereSql}
            GROUP BY
                b.id,
                b.building_code,
                b.building_name,
                p.id,
                p.project_name,
                latest.completion_percentage,
                latest.report_date,
                latest.previous_completion_percentage
            ORDER BY p.project_code ASC, b.building_code ASC, b.id ASC
        ";
        $stmt = $this->pdo->prepare($sql);
        $stmt->execute($params);

        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    public function getTrend(array $filters, int $limit = 100): array
    {
        [$where, $params] = $this->buildFilterQuery($filters);
        $whereSql = $where === [] ? '' : ' WHERE ' . implode(' AND ', $where);
        $limit = max(1, min(500, $limit));
        $sql = "
            SELECT
                pr.report_date,
                pr.id,
                pr.completion_percentage,
                p.project_name,
                b.building_name
            FROM progress_reports pr
            INNER JOIN projects p ON p.id = pr.project_id
            INNER JOIN buildings b
                ON b.id = pr.building_id AND b.project_id = pr.project_id
            {$whereSql}
            ORDER BY pr.report_date ASC, pr.id ASC
            LIMIT :limit
        ";
        $stmt = $this->pdo->prepare($sql);
        foreach ($params as $name => $value) {
            $stmt->bindValue(':' . $name, $value);
        }
        $stmt->bindValue(':limit', $limit, PDO::PARAM_INT);
        $stmt->execute();

        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    private function buildFilterQuery(array $filters): array
    {
        $where = [];
        $params = [];
        $search = trim((string) ($filters['search'] ?? ''));
        $projectId = (int) ($filters['project_id'] ?? 0);
        $buildingId = (int) ($filters['building_id'] ?? 0);
        $reportType = (string) ($filters['report_type'] ?? '');
        $startDate = (string) ($filters['start_date'] ?? '');
        $endDate = (string) ($filters['end_date'] ?? '');

        if ($search !== '') {
            $pattern = '%' . $search . '%';
            $where[] = '(p.project_name LIKE :search_project
                         OR p.project_code LIKE :search_project_code
                         OR b.building_name LIKE :search_building
                         OR b.building_code LIKE :search_building_code
                         OR pr.notes LIKE :search_notes
                         OR pr.submitted_by_name LIKE :search_submitter)';
            $params['search_project'] = $pattern;
            $params['search_project_code'] = $pattern;
            $params['search_building'] = $pattern;
            $params['search_building_code'] = $pattern;
            $params['search_notes'] = $pattern;
            $params['search_submitter'] = $pattern;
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

        if ($this->isValidDate($startDate)) {
            $where[] = 'pr.report_date >= :start_date';
            $params['start_date'] = $startDate;
        }

        if ($this->isValidDate($endDate)) {
            $where[] = 'pr.report_date <= :end_date';
            $params['end_date'] = $endDate;
        }

        return [$where, $params];
    }

    private function isValidDate(string $date): bool
    {
        if ($date === '') {
            return false;
        }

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
