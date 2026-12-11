<?php
declare(strict_types=1);

require_once __DIR__ . '/../config/app.php';
require_once __DIR__ . '/../models/Building.php';
require_once __DIR__ . '/../models/BuildingFloor.php';
require_once __DIR__ . '/../helpers/csrf.php';

class BuildingController
{
    private Building $buildingModel;

    private const ALLOWED_STATUSES = [
        'planning',
        'ongoing',
        'completed',
        'on_hold',
        'cancelled',
    ];

    private const ALLOWED_ORGANIZATIONS = [
        'company',
        'special_team',
    ];

    public function __construct(PDO $pdo)
    {
        $this->buildingModel = new Building($pdo);
    }

    public function index(): array
    {
        return $this->buildingModel->getAll();
    }

    public function find(int $id): ?array
    {
        if ($id <= 0) {
            return null;
        }

        return $this->buildingModel->findById($id);
    }

    public function getByProjectId(int $projectId): array
    {
        if ($projectId <= 0) {
            return [];
        }

        return $this->buildingModel->getByProjectId($projectId);
    }

    public function create(array $input, ?string $csrfToken = null): int
    {
        if (!verifyCsrfToken($csrfToken)) {
            throw new RuntimeException('Invalid CSRF token.');
        }

        $data = $this->normalizeBuilding($input);
        $this->validateBuilding($data, false);

        if (!$this->buildingModel->projectExists($data['project_id'])) {
            throw new InvalidArgumentException('ရွေးချယ်ထားသော Project မရှိပါ။');
        }

        return $this->buildingModel->create($data);
    }

    public function update(int $id, array $input, ?string $csrfToken = null): bool
    {
        if (!verifyCsrfToken($csrfToken)) {
            throw new RuntimeException('Invalid CSRF token.');
        }

        if ($id <= 0 || !$this->buildingModel->findById($id)) {
            throw new InvalidArgumentException('Building ကို ရှာမတွေ့ပါ။');
        }

        $data = $this->normalizeBuilding($input);
        $this->validateBuilding($data);

        if (!$this->buildingModel->projectExists($data['project_id'])) {
            throw new InvalidArgumentException('ရွေးချယ်ထားသော Project မရှိပါ။');
        }

        if ($this->buildingModel->buildingCodeExists(
            $data['project_id'],
            $data['building_code'],
            $id
        )) {
            throw new InvalidArgumentException('Building Code ရှိပြီးသားဖြစ်နေပါသည်။');
        }

        return $this->buildingModel->update($id, $data);
    }

    public function delete(int $id, ?string $csrfToken = null): bool
    {
        if (!verifyCsrfToken($csrfToken)) {
            throw new RuntimeException('Invalid CSRF token.');
        }

        $building = $id > 0
            ? $this->buildingModel->findById($id)
            : null;

        if ($building === null) {
            throw new InvalidArgumentException('Building ကို ရှာမတွေ့ပါ။');
        }

        try {
            return $this->buildingModel->delete($id);
        } catch (PDOException $e) {
            if ($e->getCode() === '23000') {
                throw new RuntimeException(
                    (int) ($building['floor_count'] ?? 0) > 0
                        ? 'building_has_floors'
                        : 'building_has_related_records'
                );
            }

            throw $e;
        }
    }

    private function normalizeBuilding(array $input): array
    {
        $decimalFields = [
            'length',
            'width',
            'total_height',
            'floor_height',
            'estimated_budget',
        ];

        $data = [
            'project_id' => (int) ($input['project_id'] ?? 0),
            'building_code' => strtoupper(trim((string) ($input['building_code'] ?? ''))),
            'building_name' => trim((string) ($input['building_name'] ?? '')),
            'building_type' => trim((string) ($input['building_type'] ?? '')),
            'organization_type' => trim((string) ($input['organization_type'] ?? '')),
            'organization_name' => trim((string) ($input['organization_name'] ?? '')),
            'description' => trim((string) ($input['description'] ?? '')),
            'building_status' => trim((string) ($input['building_status'] ?? 'planning')),
        ];

        foreach ($decimalFields as $field) {
            $value = trim((string) ($input[$field] ?? ''));

            if ($value !== '' && !is_numeric($value)) {
                if (in_array($field, ['total_height', 'floor_height'], true)) {
                    throw new InvalidArgumentException('invalid_floor_calculation');
                }

                throw new InvalidArgumentException(
                    ucfirst(str_replace('_', ' ', $field)) . ' must be numeric.'
                );
            }

            $data[$field] = $value === '' ? null : $value;
        }

        $plannedRoomCount = $input['planned_room_count'] ?? '';

        if (!is_scalar($plannedRoomCount)) {
            throw new InvalidArgumentException('invalid_planned_room_count');
        }

        $plannedRoomCount = trim((string) $plannedRoomCount);

        if (
            $plannedRoomCount !== ''
            && (
                !preg_match('/^\d+$/', $plannedRoomCount)
                || (int) $plannedRoomCount > 65535
            )
        ) {
            throw new InvalidArgumentException('invalid_planned_room_count');
        }

        $data['planned_room_count'] = $plannedRoomCount === ''
            ? null
            : (int) $plannedRoomCount;

        return $data;
    }

    private function validateBuilding(array &$data, bool $requireCode = true): void
    {
        if ($data['project_id'] <= 0) {
            throw new InvalidArgumentException('Project ကို ရွေးချယ်ပါ။');
        }

        if ($requireCode && $data['building_code'] === '') {
            throw new InvalidArgumentException('Building Code ထည့်ပါ။');
        }

        if (strlen($data['building_code']) > 50) {
            throw new InvalidArgumentException('Building Code သည် စာလုံး ၅၀ ထက် မကျော်ရပါ။');
        }

        if ($data['building_name'] === '') {
            throw new InvalidArgumentException('Building Name ထည့်ပါ။');
        }

        if (mb_strlen($data['building_name']) > 200) {
            throw new InvalidArgumentException('Building Name သည် စာလုံး ၂၀၀ ထက် မကျော်ရပါ။');
        }

        if ($data['building_type'] !== '' && mb_strlen($data['building_type']) > 100) {
            throw new InvalidArgumentException('Building Type သည် စာလုံး ၁၀၀ ထက် မကျော်ရပါ။');
        }

        if (!in_array($data['building_status'], self::ALLOWED_STATUSES, true)) {
            throw new InvalidArgumentException('Building Status မမှန်ကန်ပါ။');
        }

        if (!in_array($data['organization_type'], self::ALLOWED_ORGANIZATIONS, true)) {
            throw new InvalidArgumentException('Organization Type ကို ရွေးချယ်ပါ။');
        }

        if ($data['organization_name'] === '') {
            throw new InvalidArgumentException('Organization Name ထည့်ပါ။');
        }

        if (mb_strlen($data['organization_name']) > 200) {
            throw new InvalidArgumentException('Organization Name သည် စာလုံး ၂၀၀ ထက် မကျော်ရပါ။');
        }

        foreach (['length', 'width', 'total_height', 'floor_height'] as $field) {
            if ($data[$field] !== null) {
                if ((float) $data[$field] <= 0 || (float) $data[$field] > 99999999.99) {
                    if (in_array($field, ['total_height', 'floor_height'], true)) {
                        throw new InvalidArgumentException('invalid_floor_calculation');
                    }

                    throw new InvalidArgumentException(
                        ucfirst(str_replace('_', ' ', $field)) . ' must be greater than zero and within the allowed range.'
                    );
                }
            }
        }

        $data['floor_count'] = BuildingFloor::calculateFloorCount(
            $data['total_height'],
            $data['floor_height']
        );

        if ($data['estimated_budget'] !== null) {
            if (
                (float) $data['estimated_budget'] < 0 ||
                (float) $data['estimated_budget'] > 9999999999999999.99
            ) {
                throw new InvalidArgumentException('Estimated Budget သည် မမှန်ကန်ပါ။');
            }
        }

        $data['building_type'] = $data['building_type'] !== ''
            ? $data['building_type']
            : null;

        $data['organization_name'] = trim($data['organization_name']);
        $data['description'] = $data['description'] !== ''
            ? $data['description']
            : null;
    }
}
