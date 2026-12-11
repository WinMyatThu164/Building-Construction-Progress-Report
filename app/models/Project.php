<?php
declare(strict_types=1);

class Project
{
    private PDO $pdo;

    private const ALLOWED_STATUSES = [
        'planning',
        'ongoing',
        'completed',
        'on_hold',
        'cancelled',
    ];

    public function __construct(PDO $pdo)
    {
        $this->pdo = $pdo;
    }

    /**
     * Get all projects.
     */
    public function getAll(): array
    {
        $sql = "
            SELECT
                p.*,
                a.full_name AS created_by_name,
                (
                    SELECT COUNT(*)
                    FROM buildings b
                    WHERE b.project_id = p.id
                ) AS building_count
            FROM projects p
            LEFT JOIN admins a ON a.id = p.created_by
            ORDER BY p.created_at DESC, p.id DESC
        ";

        $stmt = $this->pdo->query($sql);

        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    /**
     * Find project by ID.
     */
    public function findById(int $id): ?array
    {
        if ($id <= 0) {
            return null;
        }

        $sql = "
            SELECT
                p.*,
                a.full_name AS created_by_name,
                (
                    SELECT COUNT(*)
                    FROM buildings b
                    WHERE b.project_id = p.id
                ) AS building_count
            FROM projects p
            LEFT JOIN admins a ON a.id = p.created_by
            WHERE p.id = :id
            LIMIT 1
        ";

        $stmt = $this->pdo->prepare($sql);
        $stmt->execute(['id' => $id]);

        $project = $stmt->fetch(PDO::FETCH_ASSOC);

        return $project ?: null;
    }

    /**
     * Check whether project code already exists.
     */
    public function projectCodeExists(
        string $projectCode,
        ?int $excludeId = null
    ): bool {
        $sql = "
            SELECT COUNT(*)
            FROM projects
            WHERE project_code = :project_code
        ";

        $params = [
            'project_code' => $projectCode,
        ];

        if ($excludeId !== null) {
            $sql .= " AND id != :exclude_id";
            $params['exclude_id'] = $excludeId;
        }

        $stmt = $this->pdo->prepare($sql);
        $stmt->execute($params);

        return (int) $stmt->fetchColumn() > 0;
    }

    /**
     * Create a new project.
     */
    public function create(array $data, int $adminId): int
    {
        if ($adminId <= 0) {
            throw new InvalidArgumentException('Invalid admin ID.');
        }

        try {
            $this->pdo->beginTransaction();

            $temporaryCode = 'TMP-' . bin2hex(random_bytes(16));

            $sql = "
                INSERT INTO projects (
                    project_code,
                    project_name,
                    description,
                    ministry_name,
                    department_name,
                    state_region,
                    district,
                    township,
                    location,
                    latitude,
                    longitude,
                    start_date,
                    fiscal_year,
                    expected_end_date,
                    project_status,
                    created_by
                ) VALUES (
                    :project_code,
                    :project_name,
                    :description,
                    :ministry_name,
                    :department_name,
                    :state_region,
                    :district,
                    :township,
                    :location,
                    :latitude,
                    :longitude,
                    :start_date,
                    :fiscal_year,
                    :expected_end_date,
                    :project_status,
                    :created_by
                )
            ";

            $stmt = $this->pdo->prepare($sql);

            $stmt->execute([
                'project_code' => $temporaryCode,
                'project_name' => $data['project_name'],
                'description' => $data['description'],
                'ministry_name' => $data['ministry_name'],
                'department_name' => $data['department_name'],
                'state_region' => $data['state_region'],
                'district' => $data['district'],
                'township' => $data['township'],
                'location' => $data['location'],
                'latitude' => $data['latitude'],
                'longitude' => $data['longitude'],
                'start_date' => $data['start_date'],
                'fiscal_year' => $data['fiscal_year'],
                'expected_end_date' => $data['expected_end_date'],
                'project_status' => $data['project_status'],
                'created_by' => $adminId,
            ]);

            $projectId = (int) $this->pdo->lastInsertId();

            $codeNumber = $projectId;

            do {
                $projectCode = 'BCMS-' . str_pad(
                    (string) $codeNumber,
                    3,
                    '0',
                    STR_PAD_LEFT
                );

                $codeNumber++;
            } while ($this->projectCodeExists($projectCode));

            $update = $this->pdo->prepare(
                "UPDATE projects
                 SET project_code = :project_code
                 WHERE id = :id"
            );

            $update->execute([
                'project_code' => $projectCode,
                'id' => $projectId,
            ]);

            $this->pdo->commit();

            return $projectId;

        } catch (Throwable $exception) {
            if ($this->pdo->inTransaction()) {
                $this->pdo->rollBack();
            }

            throw $exception;
        }
    }

    /**
     * Update an existing project.
     */
    public function update(int $id, array $data): bool
    {
        if ($id <= 0) {
            throw new InvalidArgumentException('Invalid project ID.');
        }

        $sql = "
            UPDATE projects SET
                project_code = :project_code,
                project_name = :project_name,
                description = :description,
                ministry_name = :ministry_name,
                department_name = :department_name,
                fiscal_year = :fiscal_year,
                state_region = :state_region,
                district = :district,
                township = :township,
                location = :location,
                latitude = :latitude,
                longitude = :longitude,
                start_date = :start_date,
                expected_end_date = :expected_end_date,
                project_status = :project_status
            WHERE id = :id
        ";

        $stmt = $this->pdo->prepare($sql);

        $stmt->execute([
            'project_code' => $data['project_code'],
            'project_name' => $data['project_name'],
            'description' => $data['description'],
            'ministry_name' => $data['ministry_name'],
            'department_name' => $data['department_name'],
            'fiscal_year' => $data['fiscal_year'],
            'state_region' => $data['state_region'],
            'district' => $data['district'],
            'township' => $data['township'],
            'location' => $data['location'],
            'latitude' => $data['latitude'],
            'longitude' => $data['longitude'],
            'start_date' => $data['start_date'],
            'expected_end_date' => $data['expected_end_date'],
            'project_status' => $data['project_status'],
            'id' => $id,
        ]);

        return $stmt->rowCount() > 0;
    }

    /**
     * Delete a project.
     */
    public function delete(int $id): bool
    {
        if ($id <= 0) {
            throw new InvalidArgumentException('Invalid project ID.');
        }

        $stmt = $this->pdo->prepare(
            "DELETE FROM projects WHERE id = :id"
        );

        $stmt->execute(['id' => $id]);

        return $stmt->rowCount() > 0;
    }

    /**
     * Get projects with valid coordinates for the map.
     */
    public function getAllWithCoordinates(): array
    {
        $sql = "
            SELECT
                id,
                project_code,
                project_name,
                location,
                state_region,
                township,
                latitude,
                longitude,
                project_status
            FROM projects
            WHERE latitude IS NOT NULL
              AND longitude IS NOT NULL
              AND latitude BETWEEN -90 AND 90
              AND longitude BETWEEN -180 AND 180
            ORDER BY created_at DESC, id DESC
        ";

        $stmt = $this->pdo->query($sql);

        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }
}
