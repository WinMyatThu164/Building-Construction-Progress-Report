<?php
declare(strict_types=1);

require_once __DIR__ . '/../../app/config/app.php';
require_once __DIR__ . '/../../app/config/database.php';
require_once __DIR__ . '/../../app/middleware/AuthMiddleware.php';
require_once __DIR__ . '/../../app/controllers/ProgressReportController.php';
require_once __DIR__ . '/../../app/helpers/progress_reports.php';

AuthMiddleware::check();

$controller = new ProgressReportController($pdo);
$idValue = $_GET['id'] ?? null;
$id = is_scalar($idValue) ? filter_var((string) $idValue, FILTER_VALIDATE_INT) : false;
$report = $id !== false && $id > 0 ? $controller->find((int) $id) : null;
$projects = $controller->getProjects();
$buildings = $controller->getBuildings();
$formData = $report === null ? [] : [
    'project_id' => (string) $report['project_id'],
    'building_id' => (string) $report['building_id'],
    'report_type' => (string) $report['report_type'],
    'report_date' => (string) $report['report_date'],
    'completion_percentage' => (string) $report['completion_percentage'],
    'contact_information' => (string) ($report['contact_information'] ?? ''),
    'notes' => (string) ($report['notes'] ?? ''),
    'work_description' => (string) ($report['work_description'] ?? ''),
    'issues' => (string) ($report['issues'] ?? ''),
    'recommendations' => (string) ($report['recommendations'] ?? ''),
];
$errors = [];
$editState = $report === null ? null : ($_SESSION['progress_edit_state'][(int) $report['id']] ?? null);
if ($report !== null && isset($_SESSION['progress_edit_state'][(int) $report['id']])) {
    unset($_SESSION['progress_edit_state'][(int) $report['id']]);
}
if (is_array($editState)) {
    if (is_array($editState['data'] ?? null)) {
        foreach ($formData as $key => $default) {
            $value = $editState['data'][$key] ?? $default;
            $formData[$key] = is_scalar($value) ? trim((string) $value) : $default;
        }
    }
    if (is_string($editState['error'] ?? null)) {
        $errors[] = $editState['error'];
    }
}
$csrfToken = csrfToken();
$adminName = progressEscape($_SESSION['admin_name'] ?? 'Admin');
?>
<!DOCTYPE html>
<html lang="<?= progressEscape($language) ?>">
<head><meta charset="UTF-8"><meta name="viewport" content="width=device-width, initial-scale=1.0"><title><?= progressEscape(__t('edit_progress_report')) ?> | BCMS</title><link rel="stylesheet" href="/assets/css/dashboard.css"><link rel="stylesheet" href="/assets/css/progress.css?v=1"><script src="/assets/js/progress.js?v=1" defer></script></head>
<body class="dashboard-page progress-page"><div class="app-layout"><?php require APP_ROOT . '/resources/views/layouts/sidebar.php'; ?><div class="main-wrapper">
<header class="topbar"><div class="page-heading"><h1><?= progressEscape(__t('edit_progress_report')) ?></h1></div><div class="admin-profile"><div class="avatar">A</div><div><div class="admin-name"><?= $adminName ?></div><div class="admin-role"><?= progressEscape(__t('administrator')) ?></div></div></div></header>
<main class="content progress-page-content"><?php if ($report === null): ?><section class="progress-panel"><div class="progress-alert error"><?= progressEscape(__t('progress_report_not_found')) ?></div><a class="progress-secondary-button" href="/progress-reports/index.php"><?= progressEscape(__t('progress_report_list')) ?></a></section><?php else: ?>
<div class="progress-breadcrumb"><a href="/progress-reports/index.php"><?= progressEscape(__t('progress_report_list')) ?></a><span>/</span><span><?= progressEscape(__t('edit_progress_report')) ?></span></div>
<section class="progress-panel progress-form-panel">
<?php if ($errors !== []): ?><div class="progress-alert error" role="alert"><?php foreach ($errors as $error): ?><p><?= progressEscape(__t($error)) ?></p><?php endforeach; ?></div><?php endif; ?>
<form method="post" action="/progress-reports/update.php" data-progress-form>
<input type="hidden" name="report_id" value="<?= (int) $report['id'] ?>"><input type="hidden" name="csrf_token" value="<?= progressEscape($csrfToken) ?>">
<div class="progress-form-grid">
<div class="progress-form-field"><label for="project_id"><?= progressEscape(__t('progress_project')) ?><span>*</span></label><select id="project_id" name="project_id" required data-progress-project><?php foreach ($projects as $project): ?><option value="<?= (int) $project['id'] ?>" <?= $formData['project_id'] === (string) $project['id'] ? 'selected' : '' ?>><?= progressEscape($project['project_code'] . ' - ' . $project['project_name']) ?></option><?php endforeach; ?></select></div>
<div class="progress-form-field"><label for="building_id"><?= progressEscape(__t('progress_building')) ?><span>*</span></label><select id="building_id" name="building_id" required data-progress-building><?php foreach ($buildings as $building): ?><option value="<?= (int) $building['id'] ?>" data-project-id="<?= (int) $building['project_id'] ?>" <?= $formData['building_id'] === (string) $building['id'] ? 'selected' : '' ?>><?= progressEscape($building['building_code'] . ' - ' . $building['building_name']) ?></option><?php endforeach; ?></select></div>
<div class="progress-form-field"><label for="report_type"><?= progressEscape(__t('progress_report_type')) ?><span>*</span></label><select id="report_type" name="report_type" required><option value="weekly" <?= $formData['report_type'] === 'weekly' ? 'selected' : '' ?>><?= progressEscape(__t('progress_type_weekly')) ?></option><option value="monthly" <?= $formData['report_type'] === 'monthly' ? 'selected' : '' ?>><?= progressEscape(__t('progress_type_monthly')) ?></option></select></div>
<div class="progress-form-field"><label for="report_date"><?= progressEscape(__t('progress_report_date')) ?><span>*</span></label><input id="report_date" type="date" name="report_date" value="<?= progressEscape($formData['report_date']) ?>" required></div>
<div class="progress-form-field"><label for="completion_percentage"><?= progressEscape(__t('completion_percentage')) ?><span>*</span></label><input id="completion_percentage" type="number" name="completion_percentage" min="0" max="100" step="0.01" value="<?= progressEscape($formData['completion_percentage']) ?>" required></div>
<div class="progress-form-field"><label><?= progressEscape(__t('submitted_by')) ?></label><input type="text" value="<?= progressEscape($report['submitted_by_name']) ?>" disabled></div>
<div class="progress-form-field"><label for="contact_information"><?= progressEscape(__t('contact_information')) ?></label><input id="contact_information" type="text" name="contact_information" maxlength="255" value="<?= progressEscape($formData['contact_information']) ?>"></div>
<div class="progress-form-field progress-form-wide"><label for="work_description"><?= progressEscape(__t('work_description')) ?></label><textarea id="work_description" name="work_description" rows="3"><?= progressEscape($formData['work_description']) ?></textarea></div>
<div class="progress-form-field progress-form-wide"><label for="issues"><?= progressEscape(__t('issues')) ?></label><textarea id="issues" name="issues" rows="3"><?= progressEscape($formData['issues']) ?></textarea></div>
<div class="progress-form-field progress-form-wide"><label for="recommendations"><?= progressEscape(__t('recommendations')) ?></label><textarea id="recommendations" name="recommendations" rows="3"><?= progressEscape($formData['recommendations']) ?></textarea></div>
<div class="progress-form-field progress-form-wide"><label for="notes"><?= progressEscape(__t('notes')) ?></label><textarea id="notes" name="notes" rows="3"><?= progressEscape($formData['notes']) ?></textarea></div>
</div><div class="progress-form-actions"><a class="progress-secondary-button" href="/progress-reports/view.php?id=<?= (int) $report['id'] ?>"><?= progressEscape(__t('cancel')) ?></a><button class="progress-primary-button" type="submit"><?= progressEscape(__t('save')) ?></button></div></form></section>
<?php endif; ?></main></div></div></body></html>
