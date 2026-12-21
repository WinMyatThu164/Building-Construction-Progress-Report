<?php
declare(strict_types=1);

class Attachment
{
    private PDO $pdo;

    public function __construct(PDO $pdo)
    {
        $this->pdo = $pdo;
    }

    public function getReports(): array
    {
        return $this->pdo->query(
            'SELECT
                pr.id,
                pr.project_id,
                pr.building_id,
                pr.report_date,
                pr.report_type,
                p.project_code,
                p.project_name,
                b.building_code,
                b.building_name
             FROM progress_reports pr
             INNER JOIN projects p ON p.id = pr.project_id
             INNER JOIN buildings b
                ON b.id = pr.building_id AND b.project_id = pr.project_id
             ORDER BY pr.report_date DESC, pr.id DESC'
        )->fetchAll(PDO::FETCH_ASSOC);
    }

    public function getList(array $filters, int $limit, int $offset): array
    {
        [$where, $params] = $this->buildFilterQuery($filters);
        $whereSql = $where === [] ? '' : ' WHERE ' . implode(' AND ', $where);
        $sql = "
            SELECT
                a.*,
                pr.report_date,
                pr.report_type,
                pr.project_id,
                pr.building_id,
                p.project_code,
                p.project_name,
                b.building_code,
                b.building_name
            FROM attachments a
            INNER JOIN progress_reports pr ON pr.id = a.progress_report_id
            INNER JOIN projects p ON p.id = pr.project_id
            INNER JOIN buildings b
                ON b.id = pr.building_id AND b.project_id = pr.project_id
            {$whereSql}
            ORDER BY a.uploaded_at DESC, a.id DESC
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
             FROM attachments a
             INNER JOIN progress_reports pr ON pr.id = a.progress_report_id
             INNER JOIN projects p ON p.id = pr.project_id
             INNER JOIN buildings b
                ON b.id = pr.building_id AND b.project_id = pr.project_id
             {$whereSql}"
        );
        $stmt->execute($params);

        return (int) $stmt->fetchColumn();
    }

    public function getByReportId(int $reportId): array
    {
        if ($reportId <= 0) {
            return [];
        }

        $stmt = $this->pdo->prepare(
            'SELECT
                a.*
             FROM attachments a
             WHERE a.progress_report_id = :report_id
             ORDER BY a.uploaded_at DESC, a.id DESC'
        );
        $stmt->execute(['report_id' => $reportId]);

        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    public function findById(int $id): ?array
    {
        if ($id <= 0) {
            return null;
        }

        $stmt = $this->pdo->prepare(
            'SELECT
                a.*,
                pr.project_id,
                pr.building_id,
                pr.report_date,
                pr.report_type,
                p.project_code,
                p.project_name,
                b.building_code,
                b.building_name
             FROM attachments a
             INNER JOIN progress_reports pr ON pr.id = a.progress_report_id
             INNER JOIN projects p ON p.id = pr.project_id
             INNER JOIN buildings b
                ON b.id = pr.building_id AND b.project_id = pr.project_id
             WHERE a.id = :id
             LIMIT 1'
        );
        $stmt->execute(['id' => $id]);
        $row = $stmt->fetch(PDO::FETCH_ASSOC);

        return $row ?: null;
    }

    public function reportExists(int $reportId): bool
    {
        if ($reportId <= 0) {
            return false;
        }

        $stmt = $this->pdo->prepare(
            'SELECT 1
             FROM progress_reports
             WHERE id = :id
             LIMIT 1'
        );
        $stmt->execute(['id' => $reportId]);

        return $stmt->fetchColumn() !== false;
    }

    public function create(array $data): int
    {
        $stmt = $this->pdo->prepare(
            'INSERT INTO attachments (
                progress_report_id,
                file_name,
                file_path,
                file_type,
                file_size
             ) VALUES (
                :progress_report_id,
                :file_name,
                :file_path,
                :file_type,
                :file_size
             )'
        );
        $stmt->execute($data);

        return (int) $this->pdo->lastInsertId();
    }

    public function delete(int $id): bool
    {
        $stmt = $this->pdo->prepare(
            'DELETE FROM attachments WHERE id = :id'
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
        $reportId = (int) ($filters['progress_report_id'] ?? 0);

        if ($search !== '') {
            $pattern = '%' . $search . '%';
            $where[] = '(a.file_name LIKE :search_name
                         OR a.file_type LIKE :search_type
                         OR p.project_name LIKE :search_project
                         OR b.building_name LIKE :search_building)';
            $params['search_name'] = $pattern;
            $params['search_type'] = $pattern;
            $params['search_project'] = $pattern;
            $params['search_building'] = $pattern;
        }

        if ($projectId > 0) {
            $where[] = 'pr.project_id = :project_id';
            $params['project_id'] = $projectId;
        }

        if ($buildingId > 0) {
            $where[] = 'pr.building_id = :building_id';
            $params['building_id'] = $buildingId;
        }

        if ($reportId > 0) {
            $where[] = 'a.progress_report_id = :progress_report_id';
            $params['progress_report_id'] = $reportId;
        }

        return [$where, $params];
    }
}
