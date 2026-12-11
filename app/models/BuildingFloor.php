<?php
declare(strict_types=1);

class BuildingFloor
{
    public const MAX_FLOOR_COUNT = 200;

    private PDO $pdo;

    public function __construct(PDO $pdo)
    {
        $this->pdo = $pdo;
    }

    public static function calculateFloorCount(
        mixed $totalHeight,
        mixed $floorHeight
    ): int {
        $totalHeightCents = self::decimalToCents($totalHeight);
        $floorHeightCents = self::decimalToCents($floorHeight);

        if ($totalHeightCents <= 0 || $floorHeightCents <= 0) {
            throw new InvalidArgumentException('invalid_floor_calculation');
        }

        $floorCount = intdiv($totalHeightCents, $floorHeightCents);
        $remainder = $totalHeightCents % $floorHeightCents;

        if ($remainder * 2 >= $floorHeightCents) {
            $floorCount++;
        }

        $floorCount = max(1, $floorCount);

        if ($floorCount > self::MAX_FLOOR_COUNT) {
            throw new InvalidArgumentException('invalid_floor_calculation');
        }

        return $floorCount;
    }

    private static function decimalToCents(mixed $value): int
    {
        if (!is_scalar($value)) {
            throw new InvalidArgumentException('invalid_floor_calculation');
        }

        $value = trim((string) $value);

        if (!preg_match('/^\d+(?:\.(\d{1,2}))?$/D', $value, $matches)) {
            throw new InvalidArgumentException('invalid_floor_calculation');
        }

        $parts = explode('.', $value, 2);
        $whole = (int) $parts[0];
        $fraction = isset($parts[1])
            ? (int) str_pad($parts[1], 2, '0')
            : 0;

        if (
            $whole > 99999999
            || ($whole === 99999999 && $fraction > 99)
        ) {
            throw new InvalidArgumentException('invalid_floor_calculation');
        }

        return $whole * 100 + $fraction;
    }

    public function getByBuildingId(int $buildingId): array
    {
        if ($buildingId <= 0) {
            return [];
        }

        $stmt = $this->pdo->prepare(
            'SELECT * FROM building_floors
             WHERE building_id = :building_id
             ORDER BY floor_number ASC, id ASC'
        );
        $stmt->execute(['building_id' => $buildingId]);

        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    public function findForBuilding(int $floorId, int $buildingId): ?array
    {
        if ($floorId <= 0 || $buildingId <= 0) {
            return null;
        }

        $stmt = $this->pdo->prepare(
            'SELECT * FROM building_floors
             WHERE id = :id AND building_id = :building_id
             LIMIT 1'
        );
        $stmt->execute([
            'id' => $floorId,
            'building_id' => $buildingId,
        ]);

        $floor = $stmt->fetch(PDO::FETCH_ASSOC);

        return $floor ?: null;
    }

    public function synchronizeForBuilding(int $buildingId, int $floorCount): void
    {
        if ($buildingId <= 0 || $floorCount < 1 || $floorCount > self::MAX_FLOOR_COUNT) {
            throw new InvalidArgumentException('invalid_floor_calculation');
        }

        if (!$this->pdo->inTransaction()) {
            throw new RuntimeException('Floor synchronization requires a transaction.');
        }

        $stmt = $this->pdo->prepare(
            'SELECT
                id,
                floor_number,
                floor_name,
                floor_description,
                number_of_rooms
             FROM building_floors
             WHERE building_id = :building_id
             ORDER BY floor_number ASC
             FOR UPDATE'
        );
        $stmt->execute(['building_id' => $buildingId]);

        $existingFloors = [];

        foreach ($stmt->fetchAll(PDO::FETCH_ASSOC) as $floor) {
            $existingFloors[(int) $floor['floor_number']] = $floor;
        }

        $deleteStmt = $this->pdo->prepare(
            'DELETE FROM building_floors
             WHERE id = :id AND building_id = :building_id'
        );

        foreach ($existingFloors as $floorNumber => $floor) {
            if ($floorNumber >= 0 && $floorNumber < $floorCount) {
                continue;
            }

            $floorId = (int) $floor['id'];
            $hasFloorData = (int) $floor['number_of_rooms'] > 0
                || trim((string) ($floor['floor_description'] ?? '')) !== ''
                || (string) $floor['floor_name'] !== self::defaultFloorName($floorNumber);

            if (
                $hasFloorData
                || $this->hasRelatedRecords($buildingId, $floorId, $floorNumber)
            ) {
                throw new RuntimeException('floor_has_related_records');
            }

            $deleteStmt->execute([
                'id' => $floorId,
                'building_id' => $buildingId,
            ]);
        }

        $insertStmt = $this->pdo->prepare(
            'INSERT INTO building_floors (
                building_id,
                floor_number,
                floor_name
            ) VALUES (
                :building_id,
                :floor_number,
                :floor_name
            )'
        );

        for ($floorNumber = 0; $floorNumber < $floorCount; $floorNumber++) {
            if (isset($existingFloors[$floorNumber])) {
                continue;
            }

            $insertStmt->execute([
                'building_id' => $buildingId,
                'floor_number' => $floorNumber,
                'floor_name' => self::defaultFloorName($floorNumber),
            ]);
        }
    }

    private static function defaultFloorName(int $floorNumber): string
    {
        return match ($floorNumber) {
            0 => 'Ground Floor',
            1 => 'First Floor',
            2 => 'Second Floor',
            3 => 'Third Floor',
            4 => 'Fourth Floor',
            default => 'Floor ' . $floorNumber,
        };
    }

    private function hasRelatedRecords(
        int $buildingId,
        int $floorId,
        int $floorNumber
    ): bool {
        $columns = $this->pdo->query(
            "SELECT TABLE_NAME, COLUMN_NAME
             FROM information_schema.COLUMNS
             WHERE TABLE_SCHEMA = DATABASE()
               AND TABLE_NAME <> 'building_floors'
               AND COLUMN_NAME IN (
                   'floor_id',
                   'building_floor_id',
                   'building_id',
                   'floor_number'
               )"
        )->fetchAll(PDO::FETCH_ASSOC);

        $columnsByTable = [];

        foreach ($columns as $column) {
            $columnsByTable[$column['TABLE_NAME']][$column['COLUMN_NAME']] = true;
        }

        foreach ($columnsByTable as $tableName => $tableColumns) {
            $table = self::quoteIdentifier((string) $tableName);

            foreach (['floor_id', 'building_floor_id'] as $columnName) {
                if (!isset($tableColumns[$columnName])) {
                    continue;
                }

                $column = self::quoteIdentifier($columnName);
                $referenceStmt = $this->pdo->prepare(
                    "SELECT 1 FROM {$table} WHERE {$column} = :floor_id LIMIT 1"
                );
                $referenceStmt->execute(['floor_id' => $floorId]);

                if ($referenceStmt->fetchColumn() !== false) {
                    return true;
                }
            }

            if (
                isset($tableColumns['building_id'])
                && isset($tableColumns['floor_number'])
            ) {
                $referenceStmt = $this->pdo->prepare(
                    "SELECT 1 FROM {$table}
                     WHERE `building_id` = :building_id
                       AND `floor_number` = :floor_number
                     LIMIT 1"
                );
                $referenceStmt->execute([
                    'building_id' => $buildingId,
                    'floor_number' => $floorNumber,
                ]);

                if ($referenceStmt->fetchColumn() !== false) {
                    return true;
                }
            }
        }

        return false;
    }

    private static function quoteIdentifier(string $identifier): string
    {
        return '`' . str_replace('`', '``', $identifier) . '`';
    }
}
