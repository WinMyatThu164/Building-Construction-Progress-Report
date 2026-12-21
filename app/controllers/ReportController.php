<?php
declare(strict_types=1);

require_once __DIR__ . '/../models/Report.php';

class ReportController
{
    private Report $reportModel;

    public function __construct(PDO $pdo)
    {
        $this->reportModel = new Report($pdo);
    }

    public function getProjects(): array
    {
        return $this->reportModel->getProjects();
    }

    public function getBuildings(int $projectId = 0): array
    {
        return $this->reportModel->getBuildings($projectId);
    }

    public function getSummary(array $filters = []): array
    {
        return $this->reportModel->getSummary($filters);
    }

    public function getBuildingProgress(array $filters = []): array
    {
        return $this->reportModel->getBuildingProgress($filters);
    }

    public function getReportRows(
        array $filters = [],
        int $limit = 500
    ): array {
        return $this->reportModel->getReportRows($filters, $limit);
    }

    public function getPeriodAnalysis(
        array $filters = [],
        string $period = 'monthly'
    ): array {
        return $this->reportModel->getPeriodAnalysis($filters, $period);
    }
}
