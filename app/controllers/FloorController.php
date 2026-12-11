<?php
declare(strict_types=1);

require_once __DIR__ . '/../models/Building.php';
require_once __DIR__ . '/../models/BuildingFloor.php';

class FloorController
{
    private Building $buildingModel;
    private BuildingFloor $floorModel;

    public function __construct(PDO $pdo)
    {
        $this->buildingModel = new Building($pdo);
        $this->floorModel = new BuildingFloor($pdo);
    }

    public function findBuilding(int $buildingId): ?array
    {
        if ($buildingId <= 0) {
            return null;
        }

        return $this->buildingModel->findById($buildingId);
    }

    public function getByBuildingId(int $buildingId): array
    {
        if ($buildingId <= 0) {
            return [];
        }

        return $this->floorModel->getByBuildingId($buildingId);
    }

    public function findForBuilding(int $floorId, int $buildingId): ?array
    {
        if ($floorId <= 0 || $buildingId <= 0) {
            return null;
        }

        return $this->floorModel->findForBuilding($floorId, $buildingId);
    }
}
