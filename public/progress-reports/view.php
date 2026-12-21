<?php
declare(strict_types=1);

require_once __DIR__ . '/../../app/config/app.php';
require_once __DIR__ . '/../../app/config/database.php';
require_once __DIR__ . '/../../app/middleware/AuthMiddleware.php';
require_once __DIR__ . '/../../app/controllers/ProgressReportController.php';
require_once __DIR__ . '/../../app/controllers/AttachmentController.php';
require_once __DIR__ . '/../../app/helpers/progress_reports.php';
require_once __DIR__ . '/../../app/helpers/attachments.php';

AuthMiddleware::check();

$controller = new ProgressReportController($pdo);
$idValue = $_GET['id'] ?? null;
$id = is_scalar($idValue) ? filter_var((string) $idValue, FILTER_VALIDATE_INT) : false;
$report = $id !== false && $id > 0 ? $controller->find((int) $id) : null;
$attachmentController = new AttachmentController($pdo);
$attachments = $report === null
    ? []
    : $attachmentController->getByReportId((int) $report['id']);
$flash = progressTakeFlash();
$csrfToken = csrfToken();
$adminName = progressEscape($_SESSION['admin_name'] ?? 'Admin');
?>
<!DOCTYPE html>
<html lang="<?= progressEscape($language) ?>">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= progressEscape(__t('progress_report_details')) ?> | BCMS</title>
    <link rel="stylesheet" href="/assets/css/dashboard.css">
    <link rel="stylesheet" href="/assets/css/progress.css?v=1">
    <script src="/assets/js/progress.js?v=1" defer></script>
</head>
<body class="dashboard-page progress-page">
<div class="app-layout">
    <?php require APP_ROOT . '/resources/views/layouts/sidebar.php'; ?>
    <div class="main-wrapper">
        <header class="topbar">
            <div class="page-heading"><h1><?= progressEscape(__t('progress_report_details')) ?></h1></div>
            <div class="admin-profile"><div class="avatar">A</div><div><div class="admin-name"><?= $adminName ?></div><div class="admin-role"><?= progressEscape(__t('administrator')) ?></div></div></div>
        </header>
        <main class="content progress-page-content">
            <?php if ($report === null): ?>
                <section class="progress-panel"><div class="progress-alert error"><?= progressEscape(__t('progress_report_not_found')) ?></div><a class="progress-secondary-button" href="/progress-reports/index.php"><?= progressEscape(__t('progress_report_list')) ?></a></section>
            <?php else: ?>
                <?php [$statusClass, $statusLabel] = progressStatusLabel((float) $report['completion_percentage']); ?>
                <?php if ($flash !== null): ?>
                    <div class="progress-alert <?= ($flash['type'] ?? '') === 'success' ? 'success' : 'error' ?>"><?= progressEscape(__t((string) $flash['key'])) ?></div>
                <?php endif; ?>
                <div class="progress-breadcrumb"><a href="/progress-reports/index.php"><?= progressEscape(__t('progress_report_list')) ?></a><span>/</span><span><?= progressEscape($report['report_date']) ?></span></div>
                <section class="progress-panel progress-detail-panel">
                    <div class="progress-detail-heading">
                        <div><span class="progress-detail-kicker"><?= progressEscape(__t('progress_report_date')) ?></span><h2><?= progressEscape($report['report_date']) ?></h2></div>
                        <span class="progress-status-badge status-<?= progressEscape($statusClass) ?>"><?= progressEscape(number_format((float) $report['completion_percentage'], 2) . '% - ' . $statusLabel) ?></span>
                    </div>
                    <div class="progress-detail-actions">
                        <a class="progress-secondary-button" href="/progress-reports/index.php"><?= progressEscape(__t('progress_report_list')) ?></a>
                        <a class="progress-secondary-button" href="/progress-reports/edit.php?id=<?= (int) $report['id'] ?>"><?= progressEscape(__t('edit_progress_report')) ?></a>
                        <?php if (!$controller->isLatest((int) $report['id'])): ?>
                            <button type="button" class="progress-danger-button" data-progress-delete><?= progressEscape(__t('delete_progress_report')) ?></button>
                        <?php endif; ?>
                    </div>
                    <div class="progress-detail-grid">
                        <div class="progress-detail-item"><span><?= progressEscape(__t('progress_project')) ?></span><strong><?= progressEscape($report['project_code'] . ' - ' . $report['project_name']) ?></strong></div>
                        <div class="progress-detail-item"><span><?= progressEscape(__t('progress_building')) ?></span><strong><?= progressEscape($report['building_code'] . ' - ' . $report['building_name']) ?></strong></div>
                        <div class="progress-detail-item"><span><?= progressEscape(__t('progress_report_type')) ?></span><strong><?= progressEscape(progressTypeLabel($report['report_type'])) ?></strong></div>
                        <div class="progress-detail-item"><span><?= progressEscape(__t('period')) ?></span><strong><?= progressEscape($report['period_start'] . ' / ' . $report['period_end']) ?></strong></div>
                        <div class="progress-detail-item"><span><?= progressEscape(__t('previous_progress')) ?></span><strong><?= $report['previous_completion_percentage'] === null ? '-' : progressEscape(number_format((float) $report['previous_completion_percentage'], 2) . '%') ?></strong></div>
                        <div class="progress-detail-item"><span><?= progressEscape(__t('current_progress')) ?></span><strong><?= progressEscape(number_format((float) $report['completion_percentage'], 2) . '%') ?></strong></div>
                        <div class="progress-detail-item"><span><?= progressEscape(__t('submitted_by')) ?></span><strong><?= progressEscape($report['submitted_by_name']) ?></strong></div>
                        <div class="progress-detail-item"><span><?= progressEscape(__t('contact_information')) ?></span><strong><?= progressEscape($report['contact_information'] ?? '') ?: '-' ?></strong></div>
                    </div>
                    <section class="progress-detail-text"><h3><?= progressEscape(__t('work_description')) ?></h3><p><?= $report['work_description'] ? nl2br(progressEscape($report['work_description'])) : '-' ?></p></section>
                    <section class="progress-detail-text"><h3><?= progressEscape(__t('issues')) ?></h3><p><?= $report['issues'] ? nl2br(progressEscape($report['issues'])) : '-' ?></p></section>
                    <section class="progress-detail-text"><h3><?= progressEscape(__t('recommendations')) ?></h3><p><?= $report['recommendations'] ? nl2br(progressEscape($report['recommendations'])) : '-' ?></p></section>
                    <section class="progress-detail-text"><h3><?= progressEscape(__t('notes')) ?></h3><p><?= $report['notes'] ? nl2br(progressEscape($report['notes'])) : '-' ?></p></section>
                    <section class="progress-detail-text progress-attachments-section">
                        <h3><?= progressEscape(__t('attachments')) ?></h3>
                        <?php if ($attachments === []): ?>
                            <p><?= progressEscape(__t('no_attachments')) ?></p>
                        <?php else: ?>
                            <div class="progress-attachment-grid">
                                <?php foreach ($attachments as $attachment): ?>
                                    <?php $isImage = str_starts_with((string) $attachment['file_type'], 'image/'); ?>
                                    <article class="progress-attachment-card">
                                        <?php if ($isImage): ?>
                                            <img
                                                src="/attachments/preview.php?id=<?= (int) $attachment['id'] ?>"
                                                alt="<?= progressEscape($attachment['file_name']) ?>"
                                                loading="lazy"
                                            >
                                        <?php elseif ($attachment['file_type'] === 'application/pdf'): ?>
                                            <iframe
                                                src="/attachments/preview.php?id=<?= (int) $attachment['id'] ?>"
                                                title="<?= progressEscape($attachment['file_name']) ?>"
                                                loading="lazy"
                                            ></iframe>
                                        <?php endif; ?>
                                        <strong><?= progressEscape($attachment['file_name']) ?></strong>
                                        <dl>
                                            <div><dt><?= progressEscape(__t('file_type')) ?></dt><dd><?= progressEscape($attachment['file_type']) ?></dd></div>
                                            <div><dt><?= progressEscape(__t('file_size')) ?></dt><dd><?= progressEscape(attachmentFileSize((int) $attachment['file_size'])) ?></dd></div>
                                            <div><dt><?= progressEscape(__t('uploaded_at')) ?></dt><dd><?= progressEscape($attachment['uploaded_at']) ?></dd></div>
                                        </dl>
                                        <div class="progress-attachment-actions">
                                            <?php if ($isImage || $attachment['file_type'] === 'application/pdf'): ?>
                                                <a href="/attachments/preview.php?id=<?= (int) $attachment['id'] ?>" target="_blank" rel="noopener">
                                                    <?= progressEscape(__t('preview_attachment')) ?>
                                                </a>
                                            <?php endif; ?>
                                            <a href="/attachments/download.php?id=<?= (int) $attachment['id'] ?>">
                                                <?= progressEscape(__t('download_attachment')) ?>
                                            </a>
                                        </div>
                                    </article>
                                <?php endforeach; ?>
                            </div>
                        <?php endif; ?>
                    </section>
                </section>
            <?php endif; ?>
        </main>
    </div>
<?php if ($report !== null && !$controller->isLatest((int) $report['id'])): ?>
<div class="progress-modal" id="progressDeleteModal" hidden aria-hidden="true">
    <div class="progress-modal-card" role="dialog" aria-modal="true" aria-labelledby="progressDeleteTitle">
        <h2 id="progressDeleteTitle"><?= progressEscape(__t('confirm_progress_delete_title')) ?></h2>
        <p><?= progressEscape(__t('confirm_progress_delete_message')) ?></p>
        <form method="post" action="/progress-reports/delete.php">
            <input type="hidden" name="csrf_token" value="<?= progressEscape($csrfToken) ?>">
            <input type="hidden" name="report_id" value="<?= (int) $report['id'] ?>">
            <div class="progress-modal-actions">
                <button type="button" class="progress-secondary-button" data-progress-cancel><?= progressEscape(__t('cancel')) ?></button>
                <button type="submit" class="progress-danger-button"><?= progressEscape(__t('delete_progress_report')) ?></button>
            </div>
        </form>
    </div>
</div>
<?php endif; ?>
</div>
</body>
</html>
