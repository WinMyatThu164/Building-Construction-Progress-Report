<?php
declare(strict_types=1);

class Room
{
    private PDO $pdo;

    public function __construct(PDO $pdo)
    {
        $this->pdo = $pdo;
    }

    public function getBuildings(): array
    {
        return $this->pdo->query(
            'SELECT id, building_code, building_name
             FROM buildings
             ORDER BY building_code ASC, id ASC'
        )->fetchAll(PDO::FETCH_ASSOC);
    }

    public function getFloors(): array
    {
        return $this->pdo->query(
            'SELECT
                bf.id,
                bf.building_id,
                bf.floor_number,
                bf.floor_name,
                b.building_code,
                b.building_name
             FROM building_floors bf
             INNER JOIN buildings b ON b.id = bf.building_id
             ORDER BY b.building_code ASC, bf.floor_number ASC, bf.id ASC'
        )->fetchAll(PDO::FETCH_ASSOC);
    }

    public function getList(array $filters, int $limit, int $offset): array
    {
        [$where, $params] = $this->buildFilterQuery($filters);
        $whereSql = $where === [] ? '' : ' WHERE ' . implode(' AND ', $where);
        $sql = "
            SELECT
                r.id,
                r.building_id,
                r.floor_id,
                r.room_number,
                r.room_name,
                r.room_type,
                r.room_area,
                r.room_status,
                r.created_at,
                r.updated_at,
                b.building_code,
                b.building_name,
                bf.floor_number,
                bf.floor_name
            FROM building_rooms r
            INNER JOIN buildings b ON b.id = r.building_id
            INNER JOIN building_floors bf
                ON bf.id = r.floor_id AND bf.building_id = r.building_id
            {$whereSql}
            ORDER BY b.building_code ASC, bf.floor_number ASC,
                     r.room_number ASC, r.id ASC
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
             FROM building_rooms r
             INNER JOIN buildings b ON b.id = r.building_id
             INNER JOIN building_floors bf
                 ON bf.id = r.floor_id AND bf.building_id = r.building_id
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
                r.*,
                b.building_code,
                b.building_name,
                bf.floor_number,
                bf.floor_name
             FROM building_rooms r
             INNER JOIN buildings b ON b.id = r.building_id
             INNER JOIN building_floors bf
                ON bf.id = r.floor_id AND bf.building_id = r.building_id
             WHERE r.id = :id
             LIMIT 1'
        );
        $stmt->execute(['id' => $id]);
        $room = $stmt->fetch(PDO::FETCH_ASSOC);

        return $room ?: null;
    }

    public function floorBelongsToBuilding(int $floorId, int $buildingId): bool
    {
        if ($floorId <= 0 || $buildingId <= 0) {
            return false;
        }

        $stmt = $this->pdo->prepare(
            'SELECT 1
             FROM building_floors
             WHERE id = :floor_id AND building_id = :building_id
             LIMIT 1'
        );
        $stmt->execute([
            'floor_id' => $floorId,
            'building_id' => $buildingId,
        ]);

        return $stmt->fetchColumn() !== false;
    }

    public function roomNumberExists(
        int $floorId,
        string $roomNumber,
        ?int $excludeId = null
    ): bool {
        $sql = 'SELECT COUNT(*)
                FROM building_rooms
                WHERE floor_id = :floor_id
                  AND room_number = :room_number';
        $params = [
            'floor_id' => $floorId,
            'room_number' => $roomNumber,
        ];

        if ($excludeId !== null) {
            $sql .= ' AND id <> :exclude_id';
            $params['exclude_id'] = $excludeId;
        }

        $stmt = $this->pdo->prepare($sql);
        $stmt->execute($params);

        return (int) $stmt->fetchColumn() > 0;
    }

    public function create(array $data): int
    {
        $this->pdo->beginTransaction();

        try {
            $this->lockFloor((int) $data['building_id'], (int) $data['floor_id']);
            $data['room_number'] = $data['room_number'] !== ''
                ? $data['room_number']
                : $this->nextRoomNumber((int) $data['floor_id']);

            if ($this->roomNumberExists((int) $data['floor_id'], $data['room_number'])) {
                throw new InvalidArgumentException('duplicate_room_number');
            }

            $stmt = $this->pdo->prepare(
                'INSERT INTO building_rooms (
                    building_id,
                    floor_id,
                    room_number,
                    room_name,
                    room_type,
                    room_area,
                    room_status
                 ) VALUES (
                    :building_id,
                    :floor_id,
                    :room_number,
                    :room_name,
                    :room_type,
                    :room_area,
                    :room_status
                 )'
            );
            $stmt->execute($data);
            $roomId = (int) $this->pdo->lastInsertId();
            $this->pdo->commit();

            return $roomId;
        } catch (Throwable $exception) {
            if ($this->pdo->inTransaction()) {
                $this->pdo->rollBack();
            }

            throw $exception;
        }
    }

    public function update(int $id, array $data): bool
    {
        $this->pdo->beginTransaction();

        try {
            $this->lockFloor((int) $data['building_id'], (int) $data['floor_id']);
            $data['room_number'] = $data['room_number'] !== ''
                ? $data['room_number']
                : $this->nextRoomNumber((int) $data['floor_id']);

            if ($this->roomNumberExists(
                (int) $data['floor_id'],
                $data['room_number'],
                $id
            )) {
                throw new InvalidArgumentException('duplicate_room_number');
            }

            $stmt = $this->pdo->prepare(
                'UPDATE building_rooms SET
                    building_id = :building_id,
                    floor_id = :floor_id,
                    room_number = :room_number,
                    room_name = :room_name,
                    room_type = :room_type,
                    room_area = :room_area,
                    room_status = :room_status
                 WHERE id = :id'
            );
            $data['id'] = $id;
            $stmt->execute($data);
            $updated = $stmt->rowCount() > 0;
            $this->pdo->commit();

            return $updated;
        } catch (Throwable $exception) {
            if ($this->pdo->inTransaction()) {
                $this->pdo->rollBack();
            }

            throw $exception;
        }
    }

    public function delete(int $id): bool
    {
        $stmt = $this->pdo->prepare(
            'DELETE FROM building_rooms WHERE id = :id'
        );
        $stmt->execute(['id' => $id]);

        return $stmt->rowCount() > 0;
    }

    public function countByBuildingId(int $buildingId): int
    {
        $stmt = $this->pdo->prepare(
            'SELECT COUNT(*) FROM building_rooms WHERE building_id = :building_id'
        );
        $stmt->execute(['building_id' => $buildingId]);

        return (int) $stmt->fetchColumn();
    }

    public function getCountsByFloorForBuilding(int $buildingId): array
    {
        $stmt = $this->pdo->prepare(
            'SELECT floor_id, COUNT(*) AS room_count
             FROM building_rooms
             WHERE building_id = :building_id
             GROUP BY floor_id'
        );
        $stmt->execute(['building_id' => $buildingId]);

        $counts = [];

        foreach ($stmt->fetchAll(PDO::FETCH_ASSOC) as $row) {
            $counts[(int) $row['floor_id']] = (int) $row['room_count'];
        }

        return $counts;
    }

    public function getByFloorId(int $floorId): array
    {
        $stmt = $this->pdo->prepare(
            'SELECT
                r.*,
                b.building_code,
                b.building_name,
                bf.floor_number,
                bf.floor_name
             FROM building_rooms r
             INNER JOIN buildings b ON b.id = r.building_id
             INNER JOIN building_floors bf
                ON bf.id = r.floor_id AND bf.building_id = r.building_id
             WHERE r.floor_id = :floor_id
             ORDER BY r.room_number ASC, r.id ASC'
        );
        $stmt->execute(['floor_id' => $floorId]);

        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    private function lockFloor(int $buildingId, int $floorId): void
    {
        $stmt = $this->pdo->prepare(
            'SELECT id
             FROM building_floors
             WHERE id = :floor_id AND building_id = :building_id
             FOR UPDATE'
        );
        $stmt->execute([
            'floor_id' => $floorId,
            'building_id' => $buildingId,
        ]);

        if ($stmt->fetchColumn() === false) {
            throw new InvalidArgumentException('invalid_building_floor');
        }
    }

    private function nextRoomNumber(int $floorId): string
    {
        $stmt = $this->pdo->prepare(
            "SELECT COALESCE(MAX(CAST(room_number AS DECIMAL(65, 0))), 0) + 1
             FROM building_rooms
             WHERE floor_id = :floor_id
               AND room_number REGEXP '^[0-9]+$'"
        );
        $stmt->execute(['floor_id' => $floorId]);
        $roomNumber = (string) $stmt->fetchColumn();

        if (!preg_match('/^\d+$/D', $roomNumber) || strlen($roomNumber) > 50) {
            throw new RuntimeException('room_number_generation_failed');
        }

        return $roomNumber;
    }

    private function buildFilterQuery(array $filters): array
    {
        $where = [];
        $params = [];
        $search = trim((string) ($filters['search'] ?? ''));
        $buildingId = (int) ($filters['building_id'] ?? 0);
        $floorId = (int) ($filters['floor_id'] ?? 0);
        $status = (string) ($filters['room_status'] ?? '');

        if ($search !== '') {
            $pattern = '%' . $search . '%';
            $where[] = '(
                r.room_number LIKE :search_number
                OR r.room_name LIKE :search_name
                OR b.building_code LIKE :search_code
                OR b.building_name LIKE :search_building
            )';
            $params['search_number'] = $pattern;
            $params['search_name'] = $pattern;
            $params['search_code'] = $pattern;
            $params['search_building'] = $pattern;
        }

        if ($buildingId > 0) {
            $where[] = 'r.building_id = :building_id';
            $params['building_id'] = $buildingId;
        }

        if ($floorId > 0) {
            $where[] = 'r.floor_id = :floor_id';
            $params['floor_id'] = $floorId;
        }

        if ($status !== '') {
            $where[] = 'r.room_status = :room_status';
            $params['room_status'] = $status;
        }

        return [$where, $params];
    }
}
