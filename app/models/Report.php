<?php
declare(strict_types=1);

class Report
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
             ORDER BY project_name ASC, id ASC'
        )->fetchAll(PDO::FETCH_ASSOC);
    }

    public function getBuildings(int $projectId = 0): array
    {
        $sql = 'SELECT
                    b.id,
                    b.project_id,
                    b.building_code,
                    b.building_name,
                    p.project_code,
                    p.project_name
                FROM buildings b
                INNER JOIN projects p ON p.id = b.project_id';

        if ($projectId > 0) {
            $sql .= ' WHERE b.project_id = :project_id';
        }

        $sql .= ' ORDER BY p.project_name ASC, b.building_name ASC';

        $stmt = $this->pdo->prepare($sql);

        if ($projectId > 0) {
            $stmt->bindValue(':project_id', $projectId, PDO::PARAM_INT);
        }

        $stmt->execute();

        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    /**
     * Get overall progress using only the latest report per building.
     * Buildings without a matching report are counted as 0%.
     */
    public function getSummary(array $filters = []): array
    {
        [$reportWhere, $reportParams] = $this->buildReportWhere(
            $filters,
            'pr',
            'r'
        );

        [$buildingWhere, $buildingParams] = $this->buildBuildingWhere(
            $filters,
            'b',
            'p',
            'b'
        );

        $sql = "
            WITH ranked_reports AS (
                SELECT
                    pr.id,
                    pr.project_id,
                    pr.building_id,
                    pr.completion_percentage,
                    pr.report_date,
                    ROW_NUMBER() OVER (
                        PARTITION BY pr.building_id
                        ORDER BY pr.report_date DESC, pr.id DESC
                    ) AS rn
                FROM progress_reports pr
                WHERE {$reportWhere}
            )
            SELECT
                COUNT(b.id) AS total_buildings,
                SUM(latest.id IS NOT NULL) AS reported_buildings,
                COALESCE(
                    AVG(COALESCE(latest.completion_percentage, 0)),
                    0
                ) AS overall_progress
            FROM buildings b
            INNER JOIN projects p ON p.id = b.project_id
            LEFT JOIN ranked_reports latest
                ON latest.building_id = b.id
                AND latest.project_id = b.project_id
                AND latest.rn = 1
            WHERE {$buildingWhere}
        ";

        $stmt = $this->pdo->prepare($sql);
        $stmt->execute(array_merge($reportParams, $buildingParams));
        $row = $stmt->fetch(PDO::FETCH_ASSOC) ?: [];

        [$countWhere, $countParams] = $this->buildReportWhere(
            $filters,
            'pr',
            'c'
        );

        $countStmt = $this->pdo->prepare(
            "SELECT COUNT(*) FROM progress_reports pr WHERE {$countWhere}"
        );
        $countStmt->execute($countParams);

        return [
            'total_buildings' => (int) ($row['total_buildings'] ?? 0),
            'reported_buildings' => (int) ($row['reported_buildings'] ?? 0),
            'overall_progress' => round(
                max(0, min(100, (float) ($row['overall_progress'] ?? 0))),
                2
            ),
            'total_reports' => (int) $countStmt->fetchColumn(),
        ];
    }

    /**
     * Get the latest matching report for each building.
     */
    public function getBuildingProgress(array $filters = []): array
    {
        [$reportWhere, $reportParams] = $this->buildReportWhere(
            $filters,
            'pr',
            'r'
        );

        [$buildingWhere, $buildingParams] = $this->buildBuildingWhere(
            $filters,
            'b',
            'p',
            'b'
        );

        $sql = "
            WITH ranked_reports AS (
                SELECT
                    pr.id,
                    pr.project_id,
                    pr.building_id,
                    pr.report_type,
                    pr.report_date,
                    pr.completion_percentage,
                    pr.previous_completion_percentage,
                    pr.work_description,
                    pr.issues,
                    pr.recommendations,
                    pr.remarks,
                    pr.notes,
                    pr.submitted_by_name,
                    COUNT(*) OVER (
                        PARTITION BY pr.building_id
                    ) AS report_count,
                    ROW_NUMBER() OVER (
                        PARTITION BY pr.building_id
                        ORDER BY pr.report_date DESC, pr.id DESC
                    ) AS rn
                FROM progress_reports pr
                WHERE {$reportWhere}
            )
            SELECT
                p.id AS project_id,
                p.project_code,
                p.project_name,
                b.id AS building_id,
                b.building_code,
                b.building_name,
                latest.id AS report_id,
                latest.report_type,
                latest.report_date,
                latest.completion_percentage,
                latest.previous_completion_percentage,
                latest.work_description,
                latest.issues,
                latest.recommendations,
                latest.remarks,
                latest.notes,
                latest.submitted_by_name,
                COALESCE(latest.report_count, 0) AS report_count
            FROM buildings b
            INNER JOIN projects p ON p.id = b.project_id
            LEFT JOIN ranked_reports latest
                ON latest.building_id = b.id
                AND latest.project_id = b.project_id
                AND latest.rn = 1
            WHERE {$buildingWhere}
            ORDER BY p.project_name ASC, b.building_name ASC
        ";

        $stmt = $this->pdo->prepare($sql);
        $stmt->execute(array_merge($reportParams, $buildingParams));

        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    /**
     * Get historical reports for the detailed report table and exports.
     */
    public function getReportRows(
        array $filters = [],
        int $limit = 500
    ): array {
        [$where, $params] = $this->buildReportWhere(
            $filters,
            'pr',
            'l'
        );

        $limit = max(1, min(5000, $limit));

        $sql = "
            SELECT
                pr.id,
                pr.report_type,
                pr.report_date,
                pr.period_start,
                pr.period_end,
                pr.completion_percentage,
                pr.previous_completion_percentage,
                pr.work_description,
                pr.issues,
                pr.recommendations,
                pr.remarks,
                pr.notes,
                pr.submitted_by_name,
                p.id AS project_id,
                p.project_code,
                p.project_name,
                b.id AS building_id,
                b.building_code,
                b.building_name
            FROM progress_reports pr
            INNER JOIN projects p ON p.id = pr.project_id
            INNER JOIN buildings b
                ON b.id = pr.building_id
                AND b.project_id = pr.project_id
            WHERE {$where}
            ORDER BY pr.report_date DESC, pr.id DESC
            LIMIT {$limit}
        ";

        $stmt = $this->pdo->prepare($sql);
        $stmt->execute($params);

        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    /**
     * Group historical reports by their report dates.
     * Average completion is the average of reports submitted in each period,
     * not a cumulative sum of historical progress.
     */
    public function getPeriodAnalysis(
        array $filters = [],
        string $period = 'monthly'
    ): array {
        if (!in_array($period, ['weekly', 'monthly'], true)) {
            $period = 'monthly';
        }

        [$where, $params] = $this->buildReportWhere(
            $filters,
            'pr',
            'a'
        );

        if ($period === 'weekly') {
            $periodKey = "DATE_FORMAT(
                MIN(pr.report_date), '%x-W%v'
            )";
            $groupBy = 'YEARWEEK(pr.report_date, 3)';
        } else {
            $periodKey = "DATE_FORMAT(pr.report_date, '%Y-%m')";
            $groupBy = "DATE_FORMAT(pr.report_date, '%Y-%m')";
        }

        $sql = "
            SELECT
                {$periodKey} AS period_key,
                COUNT(*) AS report_count,
                COUNT(DISTINCT pr.building_id) AS building_count,
                ROUND(AVG(pr.completion_percentage), 2)
                    AS average_progress,
                ROUND(
                    AVG(
                        CASE
                            WHEN pr.previous_completion_percentage IS NULL
                                THEN NULL
                            ELSE pr.completion_percentage
                                - pr.previous_completion_percentage
                        END
                    ),
                    2
                ) AS average_progress_change
            FROM progress_reports pr
            WHERE {$where}
            GROUP BY {$groupBy}
            ORDER BY MIN(pr.report_date) ASC
        ";

        $stmt = $this->pdo->prepare($sql);
        $stmt->execute($params);

        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    private function buildReportWhere(
        array $filters,
        string $alias,
        string $prefix
    ): array {
        $conditions = ['1 = 1'];
        $params = [];

        $projectId = (int) ($filters['project_id'] ?? 0);
        if ($projectId > 0) {
            $key = $prefix . '_project_id';
            $conditions[] = "{$alias}.project_id = :{$key}";
            $params[$key] = $projectId;
        }

        $buildingId = (int) ($filters['building_id'] ?? 0);
        if ($buildingId > 0) {
            $key = $prefix . '_building_id';
            $conditions[] = "{$alias}.building_id = :{$key}";
            $params[$key] = $buildingId;
        }

        $reportType = (string) ($filters['report_type'] ?? '');
        if (in_array($reportType, ['weekly', 'monthly'], true)) {
            $key = $prefix . '_report_type';
            $conditions[] = "{$alias}.report_type = :{$key}";
            $params[$key] = $reportType;
        }

        foreach (['start_date', 'end_date'] as $dateField) {
            $date = (string) ($filters[$dateField] ?? '');

            if (!$this->isValidDate($date)) {
                continue;
            }

            $key = $prefix . '_' . $dateField;

            if ($dateField === 'start_date') {
                $conditions[] = "{$alias}.report_date >= :{$key}";
            } else {
                $conditions[] = "{$alias}.report_date <= :{$key}";
            }

            $params[$key] = $date;
        }

        return [
            implode(' AND ', $conditions),
            $params,
        ];
    }

    private function buildBuildingWhere(
        array $filters,
        string $buildingAlias,
        string $projectAlias,
        string $prefix
    ): array {
        $conditions = ['1 = 1'];
        $params = [];

        $projectId = (int) ($filters['project_id'] ?? 0);
        if ($projectId > 0) {
            $key = $prefix . '_project_id';
            $conditions[] = "{$projectAlias}.id = :{$key}";
            $params[$key] = $projectId;
        }

        $buildingId = (int) ($filters['building_id'] ?? 0);
        if ($buildingId > 0) {
            $key = $prefix . '_building_id';
            $conditions[] = "{$buildingAlias}.id = :{$key}";
            $params[$key] = $buildingId;
        }

        return [
            implode(' AND ', $conditions),
            $params,
        ];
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
