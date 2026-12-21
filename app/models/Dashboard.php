<?php
declare(strict_types=1);

class Dashboard
{
    private PDO $pdo;

    public function __construct(PDO $pdo)
    {
        $this->pdo = $pdo;
    }

    public function getProjectStats(): array
    {
        $row = $this->pdo->query(
            "SELECT
                COUNT(*) AS total,
                SUM(project_status = 'planning') AS planning,
                SUM(project_status = 'ongoing') AS ongoing,
                SUM(project_status = 'completed') AS completed
             FROM projects"
        )->fetch(PDO::FETCH_ASSOC);

        return [
            'total' => (int) ($row['total'] ?? 0),
            'planning' => (int) ($row['planning'] ?? 0),
            'ongoing' => (int) ($row['ongoing'] ?? 0),
            'completed' => (int) ($row['completed'] ?? 0),
        ];
    }

    public function getEntityStats(): array
    {
        $row = $this->pdo->query(
            'SELECT
                (SELECT COUNT(*) FROM buildings) AS buildings,
                (SELECT COUNT(*) FROM building_floors) AS floors,
                (SELECT COUNT(*) FROM building_rooms) AS rooms'
        )->fetch(PDO::FETCH_ASSOC);

        return [
            'buildings' => (int) ($row['buildings'] ?? 0),
            'floors' => (int) ($row['floors'] ?? 0),
            'rooms' => (int) ($row['rooms'] ?? 0),
        ];
    }

    public function getOverallProgress(): float
    {
        // Average the latest report of each building and treat buildings
        // without a report as 0%. Historical reports are counted once only.
        $row = $this->pdo->query(
            'SELECT COALESCE(AVG(COALESCE(latest.completion_percentage, 0)), 0)
                    AS overall_progress
             FROM buildings b
             LEFT JOIN progress_reports latest
                ON latest.id = (
                    SELECT pr.id
                    FROM progress_reports pr
                    WHERE pr.building_id = b.id
                      AND pr.project_id = b.project_id
                    ORDER BY pr.report_date DESC, pr.id DESC
                    LIMIT 1
                )'
        )->fetch(PDO::FETCH_ASSOC);

        $progress = (float) ($row['overall_progress'] ?? 0);

        return round(max(0, min(100, $progress)), 2);
    }

    public function getProjectStatusDistribution(): array
    {
        $rows = $this->pdo->query(
            'SELECT project_status, COUNT(*) AS total
             FROM projects
             GROUP BY project_status
             ORDER BY project_status ASC'
        )->fetchAll(PDO::FETCH_ASSOC);
        $distribution = [
            'planning' => 0,
            'ongoing' => 0,
            'completed' => 0,
            'on_hold' => 0,
            'cancelled' => 0,
        ];

        foreach ($rows as $row) {
            $status = (string) $row['project_status'];

            if (isset($distribution[$status])) {
                $distribution[$status] = (int) $row['total'];
            }
        }

        return $distribution;
    }

    public function getMonthlyProgressTrend(int $months = 12): array
    {
        $months = max(1, min(60, $months));
        $stmt = $this->pdo->prepare(
            'SELECT
                DATE_FORMAT(report_date, "%Y-%m") AS month_key,
                AVG(completion_percentage) AS average_progress
             FROM progress_reports
             WHERE report_date >= DATE_SUB(CURDATE(), INTERVAL :months MONTH)
             GROUP BY DATE_FORMAT(report_date, "%Y-%m")
             ORDER BY month_key ASC'
        );
        $stmt->bindValue(':months', $months, PDO::PARAM_INT);
        $stmt->execute();
        $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);

        return array_map(static function (array $row): array {
            return [
                'month' => (string) $row['month_key'],
                'progress' => round((float) $row['average_progress'], 2),
            ];
        }, $rows);
    }

    public function getRecentProgressReports(int $limit = 5): array
    {
        $limit = max(1, min(50, $limit));
        $stmt = $this->pdo->prepare(
            'SELECT
                pr.id,
                pr.report_type,
                pr.report_date,
                pr.previous_completion_percentage,
                pr.completion_percentage,
                p.project_name,
                b.building_name
             FROM progress_reports pr
             INNER JOIN projects p ON p.id = pr.project_id
             INNER JOIN buildings b
                ON b.id = pr.building_id AND b.project_id = pr.project_id
             ORDER BY pr.report_date DESC, pr.id DESC
             LIMIT :limit'
        );
        $stmt->bindValue(':limit', $limit, PDO::PARAM_INT);
        $stmt->execute();

        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    public function getRecentProjects(int $limit = 5): array
    {
        $limit = max(1, min(50, $limit));
        $stmt = $this->pdo->prepare(
            'SELECT
                p.id,
                p.project_name,
                p.project_status,
                p.location,
                p.state_region,
                p.district,
                p.township,
                COUNT(DISTINCT b.id) AS building_count,
                (
                    SELECT AVG(COALESCE(latest.completion_percentage, 0))
                    FROM buildings pb
                    LEFT JOIN progress_reports latest
                        ON latest.id = (
                            SELECT pr.id
                            FROM progress_reports pr
                            WHERE pr.project_id = p.id
                              AND pr.building_id = pb.id
                            ORDER BY pr.report_date DESC, pr.id DESC
                            LIMIT 1
                        )
                    WHERE pb.project_id = p.id
                ) AS latest_progress
             FROM projects p
             LEFT JOIN buildings b ON b.project_id = p.id
             GROUP BY p.id, p.project_name, p.project_status, p.location,
                      p.state_region, p.district, p.township
             ORDER BY p.created_at DESC, p.id DESC
             LIMIT :limit'
        );
        $stmt->bindValue(':limit', $limit, PDO::PARAM_INT);
        $stmt->execute();

        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    public function getRecentActivities(int $limit = 5): array
    {
        $stmt = $this->pdo->prepare(
            'SELECT
                al.id,
                al.action,
                al.table_name,
                al.record_id,
                al.description,
                al.created_at,
                a.full_name AS admin_name
             FROM audit_logs al
             INNER JOIN admins a ON a.id = al.admin_id
             ORDER BY al.created_at DESC, al.id DESC
             LIMIT :limit'
        );
        $stmt->bindValue(':limit', $limit, PDO::PARAM_INT);
        $stmt->execute();

        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }
}
