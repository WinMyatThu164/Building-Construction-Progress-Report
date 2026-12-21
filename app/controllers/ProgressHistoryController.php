<?php
declare(strict_types=1);

require_once __DIR__ . '/../models/ProgressHistory.php';

class ProgressHistoryController
{
    private ProgressHistory $historyModel;

    public function __construct(PDO $pdo)
    {
        $this->historyModel = new ProgressHistory($pdo);
    }

    public function getProjects(): array
    {
        return $this->historyModel->getProjects();
    }

    public function getBuildings(): array
    {
        return $this->historyModel->getBuildings();
    }

    public function getHistory(array $filters, int $page, int $pageSize = 15): array
    {
        $page = max(1, $page);
        $total = $this->historyModel->countList($filters);
        $pages = max(1, (int) ceil($total / $pageSize));
        $page = min($page, $pages);

        return [
            'reports' => $this->historyModel->getList(
                $filters,
                $pageSize,
                ($page - 1) * $pageSize
            ),
            'total' => $total,
            'page' => $page,
            'pages' => $pages,
        ];
    }

    public function getBuildingAnalysis(
        int $projectId = 0,
        int $buildingId = 0
    ): array {
        return $this->historyModel->getBuildingAnalysis(
            $projectId,
            $buildingId
        );
    }

    public function getTrend(array $filters): array
    {
        return $this->historyModel->getTrend($filters);
    }
}
