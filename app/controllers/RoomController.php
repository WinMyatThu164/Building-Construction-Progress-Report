<?php
declare(strict_types=1);

require_once __DIR__ . '/../models/Room.php';
require_once __DIR__ . '/../helpers/csrf.php';

class RoomController
{
    private Room $roomModel;

    private const ROOM_TYPES = [
        'office',
        'bedroom',
        'living_room',
        'kitchen',
        'bathroom',
        'meeting_room',
        'storage',
        'other',
    ];

    private const ROOM_STATUSES = [
        'available',
        'occupied',
        'under_maintenance',
    ];

    public function __construct(PDO $pdo)
    {
        $this->roomModel = new Room($pdo);
    }

    public function getBuildings(): array
    {
        return $this->roomModel->getBuildings();
    }

    public function getFloors(): array
    {
        return $this->roomModel->getFloors();
    }

    public function getTypes(): array
    {
        return self::ROOM_TYPES;
    }

    public function getStatuses(): array
    {
        return self::ROOM_STATUSES;
    }

    public function getList(array $filters, int $page, int $pageSize = 15): array
    {
        $page = max(1, $page);
        $total = $this->roomModel->countList($filters);
        $pages = max(1, (int) ceil($total / $pageSize));
        $page = min($page, $pages);

        return [
            'rooms' => $this->roomModel->getList(
                $filters,
                $pageSize,
                ($page - 1) * $pageSize
            ),
            'total' => $total,
            'page' => $page,
            'pages' => $pages,
        ];
    }

    public function find(int $id): ?array
    {
        return $id > 0 ? $this->roomModel->findById($id) : null;
    }

    public function countByBuildingId(int $buildingId): int
    {
        return $buildingId > 0
            ? $this->roomModel->countByBuildingId($buildingId)
            : 0;
    }

    public function getCountsByFloorForBuilding(int $buildingId): array
    {
        return $buildingId > 0
            ? $this->roomModel->getCountsByFloorForBuilding($buildingId)
            : [];
    }

    public function getByFloorId(int $floorId): array
    {
        return $floorId > 0
            ? $this->roomModel->getByFloorId($floorId)
            : [];
    }

    public function create(array $input, ?string $csrfToken): int
    {
        if (!verifyCsrfToken($csrfToken)) {
            throw new RuntimeException('invalid_csrf_token');
        }

        $data = $this->validateRoom($input);

        try {
            return $this->roomModel->create($data);
        } catch (PDOException $exception) {
            if (
                $exception->getCode() === '23000'
                && $data['room_number'] !== ''
                && $this->roomModel->roomNumberExists(
                    $data['floor_id'],
                    $data['room_number']
                )
            ) {
                throw new InvalidArgumentException('duplicate_room_number');
            }

            throw $exception;
        }
    }

    public function update(
        int $id,
        array $input,
        ?string $csrfToken
    ): bool {
        if (!verifyCsrfToken($csrfToken)) {
            throw new RuntimeException('invalid_csrf_token');
        }

        $room = $id > 0 ? $this->roomModel->findById($id) : null;

        if ($room === null) {
            throw new InvalidArgumentException('room_not_found');
        }

        $targetFloorId = $this->parsePositiveId($input['floor_id'] ?? null);
        $submittedRoomNumber = trim((string) ($input['room_number'] ?? ''));

        if (
            $submittedRoomNumber === ''
            && $targetFloorId === (int) $room['floor_id']
        ) {
            $input['room_number'] = (string) $room['room_number'];
        }

        $data = $this->validateRoom($input, $id);

        try {
            return $this->roomModel->update($id, $data);
        } catch (PDOException $exception) {
            if (
                $exception->getCode() === '23000'
                && $data['room_number'] !== ''
                && $this->roomModel->roomNumberExists(
                    $data['floor_id'],
                    $data['room_number'],
                    $id
                )
            ) {
                throw new InvalidArgumentException('duplicate_room_number');
            }

            throw $exception;
        }
    }

    public function delete(int $id, ?string $csrfToken): bool
    {
        if (!verifyCsrfToken($csrfToken)) {
            throw new RuntimeException('invalid_csrf_token');
        }

        if ($id <= 0 || $this->roomModel->findById($id) === null) {
            throw new InvalidArgumentException('room_not_found');
        }

        return $this->roomModel->delete($id);
    }

    private function validateRoom(array $input, ?int $excludeId = null): array
    {
        $buildingId = $this->parsePositiveId($input['building_id'] ?? null);
        $floorId = $this->parsePositiveId($input['floor_id'] ?? null);
        $roomNumber = $this->readString($input, 'room_number');
        $roomName = $this->readString($input, 'room_name');
        $roomType = $this->readString($input, 'room_type') ?: 'other';
        $roomStatus = $this->readString($input, 'room_status') ?: 'available';
        $roomArea = $this->readString($input, 'room_area');

        if (
            $buildingId === null
            || $floorId === null
            || !$this->roomModel->floorBelongsToBuilding($floorId, $buildingId)
        ) {
            throw new InvalidArgumentException('invalid_building_floor');
        }

        if ($roomNumber !== '' && mb_strlen($roomNumber) > 50) {
            throw new InvalidArgumentException('invalid_room_number');
        }

        if (mb_strlen($roomName) > 150) {
            throw new InvalidArgumentException('invalid_room_name');
        }

        if (!in_array($roomType, self::ROOM_TYPES, true)) {
            throw new InvalidArgumentException('invalid_room_type');
        }

        if (!in_array($roomStatus, self::ROOM_STATUSES, true)) {
            throw new InvalidArgumentException('invalid_room_status');
        }

        $area = null;

        if ($roomArea !== '') {
            if (
                !preg_match('/^\d+(?:\.\d{1,2})?$/D', $roomArea)
                || (float) $roomArea <= 0
                || (float) $roomArea > 99999999.99
            ) {
                throw new InvalidArgumentException('invalid_room_area');
            }

            $area = $roomArea;
        }

        if (
            $roomNumber !== ''
            && $this->roomModel->roomNumberExists(
                $floorId,
                $roomNumber,
                $excludeId
            )
        ) {
            throw new InvalidArgumentException('duplicate_room_number');
        }

        return [
            'building_id' => $buildingId,
            'floor_id' => $floorId,
            'room_number' => $roomNumber,
            'room_name' => $roomName !== '' ? $roomName : null,
            'room_type' => $roomType,
            'room_area' => $area,
            'room_status' => $roomStatus,
        ];
    }

    private function parsePositiveId(mixed $value): ?int
    {
        if (!is_scalar($value)) {
            return null;
        }

        $value = trim((string) $value);

        if (!preg_match('/^[1-9]\d*$/D', $value)) {
            return null;
        }

        $id = filter_var($value, FILTER_VALIDATE_INT);

        return $id !== false && $id > 0 ? $id : null;
    }

    private function readString(array $input, string $key): string
    {
        $value = $input[$key] ?? '';

        if (!is_scalar($value)) {
            throw new InvalidArgumentException('invalid_room_input');
        }

        return trim((string) $value);
    }
}
