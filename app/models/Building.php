<?php
declare(strict_types=1);

require_once __DIR__ . '/BuildingFloor.php';

class Building
{
    private PDO $pdo;
    private BuildingFloor $buildingFloorModel;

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
        $this->buildingFloorModel = new BuildingFloor($pdo);
    }

    /**
     * Get all buildings.
     */
    public function getAll(): array
    {
        $sql = "
            SELECT
                b.*,
                p.project_code,
                p.project_name,
                (
                    SELECT COUNT(*)
                    FROM building_floors bf
                    WHERE bf.building_id = b.id
                ) AS floor_count
            FROM buildings b
            INNER JOIN projects p ON p.id = b.project_id
            ORDER BY b.created_at DESC, b.id DESC
        ";

        $stmt = $this->pdo->query($sql);

        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    /**
     * Get buildings by project ID.
     */
    public function getByProjectId(int $projectId): array
    {
        if ($projectId <= 0) {
            return [];
        }

        $sql = "
            SELECT
                b.*,
                (
                    SELECT COUNT(*)
                    FROM building_floors bf
                    WHERE bf.building_id = b.id
                ) AS floor_count
            FROM buildings b
            WHERE b.project_id = :project_id
            ORDER BY b.building_code ASC, b.id ASC
        ";

        $stmt = $this->pdo->prepare($sql);
        $stmt->execute(['project_id' => $projectId]);

        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    /**
     * Find building by ID.
     */
    public function findById(int $id): ?array
    {
        if ($id <= 0) {
            return null;
        }

        $sql = "
            SELECT
                b.*,
                p.project_code,
                p.project_name,
                (
                    SELECT COUNT(*)
                    FROM building_floors bf
                    WHERE bf.building_id = b.id
                ) AS floor_count
            FROM buildings b
            INNER JOIN projects p ON p.id = b.project_id
            WHERE b.id = :id
            LIMIT 1
        ";

        $stmt = $this->pdo->prepare($sql);
        $stmt->execute(['id' => $id]);

        $building = $stmt->fetch(PDO::FETCH_ASSOC);

        return $building ?: null;
    }

    /**
     * Check whether building code already exists.
     */
    public function buildingCodeExists(
        int $projectId,
        string $buildingCode,
        ?int $excludeId = null
    ): bool {
        $sql = "
            SELECT COUNT(*)
            FROM buildings
            WHERE project_id = :project_id
              AND building_code = :building_code
        ";

        $params = [
            'project_id' => $projectId,
            'building_code' => $buildingCode,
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
     * Check whether project exists.
     */
    public function projectExists(int $projectId): bool
    {
        if ($projectId <= 0) {
            return false;
        }

        $stmt = $this->pdo->prepare(
            "SELECT COUNT(*) FROM projects WHERE id = :id"
        );

        $stmt->execute(['id' => $projectId]);

        return (int) $stmt->fetchColumn() > 0;
    }

    /**
     * Create a new building.
     */
    public function create(array $data): int
    {
        $lockName = 'bcms_global_building_code';
        $lockStmt = $this->pdo->prepare(
            "SELECT GET_LOCK(:lock_name, 15)"
        );
        $lockStmt->execute(['lock_name' => $lockName]);

        if ((int) $lockStmt->fetchColumn() !== 1) {
            throw new RuntimeException(
                'Unable to acquire building code generation lock.'
            );
        }

        try {
            $this->pdo->beginTransaction();

            try {
                $stmt = $this->pdo->query("
                    SELECT COALESCE(
                        MAX(CAST(SUBSTRING(building_code, 5) AS UNSIGNED)),
                        0
                    )
                    FROM buildings
                    WHERE building_code REGEXP '^BLD-[0-9]+$'
                ");

                $nextNumber = (int) $stmt->fetchColumn() + 1;
                $buildingCode = 'BLD-' . str_pad(
                    (string) $nextNumber,
                    4,
                    '0',
                    STR_PAD_LEFT
                );

                $sql = "
                    INSERT INTO buildings (
                        project_id,
                        building_code,
                        building_name,
                        building_type,
                        length,
                        width,
                        total_height,
                        floor_height,
                        planned_room_count,
                        estimated_budget,
                        organization_type,
                        organization_name,
                        description,
                        building_status
                    ) VALUES (
                        :project_id,
                        :building_code,
                        :building_name,
                        :building_type,
                        :length,
                        :width,
                        :total_height,
                        :floor_height,
                        :planned_room_count,
                        :estimated_budget,
                        :organization_type,
                        :organization_name,
                        :description,
                        :building_status
                    )
                ";

                $insertStmt = $this->pdo->prepare($sql);
                $insertStmt->execute([
                    'project_id' => $data['project_id'],
                    'building_code' => $buildingCode,
                    'building_name' => $data['building_name'],
                    'building_type' => $data['building_type'],
                    'length' => $data['length'],
                    'width' => $data['width'],
                    'total_height' => $data['total_height'],
                    'floor_height' => $data['floor_height'],
                    'planned_room_count' => $data['planned_room_count'],
                    'estimated_budget' => $data['estimated_budget'],
                    'organization_type' => $data['organization_type'],
                    'organization_name' => $data['organization_name'],
                    'description' => $data['description'],
                    'building_status' => $data['building_status'],
                ]);

                $buildingId = (int) $this->pdo->lastInsertId();
                $this->buildingFloorModel->synchronizeForBuilding(
                    $buildingId,
                    (int) $data['floor_count']
                );

                $this->pdo->commit();

                return $buildingId;
            } catch (Throwable $exception) {
                if ($this->pdo->inTransaction()) {
                    $this->pdo->rollBack();
                }

                throw $exception;
            }
        } finally {
            $releaseStmt = $this->pdo->prepare(
                "SELECT RELEASE_LOCK(:lock_name)"
            );
            $releaseStmt->execute(['lock_name' => $lockName]);
        }
    }

    /**
     * Update an existing building.
     */
    public function update(int $id, array $data): bool
    {
        if ($id <= 0) {
            throw new InvalidArgumentException('Invalid building ID.');
        }

        $this->pdo->beginTransaction();

        try {
            $lockStmt = $this->pdo->prepare(
                'SELECT id FROM buildings WHERE id = :id FOR UPDATE'
            );
            $lockStmt->execute(['id' => $id]);

            if (!$lockStmt->fetchColumn()) {
                throw new InvalidArgumentException('Building ကို ရှာမတွေ့ပါ။');
            }

            $sql = "
                UPDATE buildings SET
                    project_id = :project_id,
                    building_code = :building_code,
                    building_name = :building_name,
                    building_type = :building_type,
                    length = :length,
                    width = :width,
                    total_height = :total_height,
                    floor_height = :floor_height,
                    planned_room_count = :planned_room_count,
                    estimated_budget = :estimated_budget,
                    organization_type = :organization_type,
                    organization_name = :organization_name,
                    description = :description,
                    building_status = :building_status
                WHERE id = :id
            ";

            $stmt = $this->pdo->prepare($sql);
            $stmt->execute([
                'project_id' => $data['project_id'],
                'building_code' => $data['building_code'],
                'building_name' => $data['building_name'],
                'building_type' => $data['building_type'],
                'length' => $data['length'],
                'width' => $data['width'],
                'total_height' => $data['total_height'],
                'floor_height' => $data['floor_height'],
                'planned_room_count' => $data['planned_room_count'],
                'estimated_budget' => $data['estimated_budget'],
                'organization_type' => $data['organization_type'],
                'organization_name' => $data['organization_name'],
                'description' => $data['description'],
                'building_status' => $data['building_status'],
                'id' => $id,
            ]);

            $this->buildingFloorModel->synchronizeForBuilding(
                $id,
                (int) $data['floor_count']
            );

            $this->pdo->commit();

            return $stmt->rowCount() > 0;
        } catch (Throwable $exception) {
            if ($this->pdo->inTransaction()) {
                $this->pdo->rollBack();
            }

            throw $exception;
        }
    }

    /**
     * Delete a building.
     */
    public function delete(int $id): bool
    {
        if ($id <= 0) {
            throw new InvalidArgumentException('Invalid building ID.');
        }

        $stmt = $this->pdo->prepare(
            "DELETE FROM buildings WHERE id = :id"
        );

        $stmt->execute(['id' => $id]);

        return $stmt->rowCount() > 0;
    }
}
