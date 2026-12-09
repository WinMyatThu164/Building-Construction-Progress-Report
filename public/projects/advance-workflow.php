<?php
declare(strict_types=1);

require_once __DIR__ . '/../../app/config/app.php';
require_once __DIR__ . '/../../app/config/database.php';
require_once __DIR__ . '/../../app/middleware/AuthMiddleware.php';

AuthMiddleware::check();

/*
|--------------------------------------------------------------------------
| Request Validation
|--------------------------------------------------------------------------
*/

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: /projects/index.php');
    exit;
}

$projectId = filter_input(
    INPUT_POST,
    'project_id',
    FILTER_VALIDATE_INT
);

$csrfToken = $_POST['csrf_token'] ?? '';

if (!$projectId || $projectId < 1) {
    header('Location: /projects/index.php');
    exit;
}

/*
|--------------------------------------------------------------------------
| CSRF Verification
|--------------------------------------------------------------------------
*/

if (
    !is_string($csrfToken) ||
    !isset($_SESSION['workflow_csrf']) ||
    !is_string($_SESSION['workflow_csrf']) ||
    !hash_equals($_SESSION['workflow_csrf'], $csrfToken)
) {
    http_response_code(403);
    exit($language === 'en'
        ? 'Security verification failed. Please go back and try again.'
        : 'လုံခြုံရေးစစ်ဆေးမှု မအောင်မြင်ပါ။ ပြန်သွား၍ ထပ်မံကြိုးစားပါ။');
}

/*
|--------------------------------------------------------------------------
| Workflow Sequence
|--------------------------------------------------------------------------
*/

$workflow = [
    'collect_store' => 'refine',
    'refine' => 'report_analyze',
    'report_analyze' => 'make_decision'
];

try {

    /*
     * Start Database Transaction
     */
    $pdo->beginTransaction();

    /*
     * Lock Project Record
     */
    $stmt = $pdo->prepare("
        SELECT id, workflow_status
        FROM projects
        WHERE id = :id
        FOR UPDATE
    ");

    $stmt->execute([
        'id' => $projectId
    ]);

    $project = $stmt->fetch(PDO::FETCH_ASSOC);

    if (!$project) {
        throw new RuntimeException('Project not found.');
    }

    $currentStatus = $project['workflow_status'];

    /*
     * Check Workflow Sequence
     */
    if (!isset($workflow[$currentStatus])) {
        throw new RuntimeException(
            'Invalid workflow transition.'
        );
    }

    $nextStatus = $workflow[$currentStatus];

    /*
    |--------------------------------------------------------------------------
    | Refine Approval Verification
    |--------------------------------------------------------------------------
    */

    if ($currentStatus === 'refine') {

        /*
         * Get Latest Review Record
         * Lock the review record during transition.
         */
        $stmt = $pdo->prepare("
            SELECT review_status
            FROM data_reviews
            WHERE project_id = :project_id
            ORDER BY id DESC
            LIMIT 1
            FOR UPDATE
        ");

        $stmt->execute([
            'project_id' => $projectId
        ]);

        $review = $stmt->fetch(PDO::FETCH_ASSOC);

        /*
         * No Review Record
         */
        if (!$review) {
            throw new RuntimeException(
                'Review has not been submitted.'
            );
        }

        /*
         * Only Approved Projects Can Continue
         */
        if ($review['review_status'] !== 'approved') {
            throw new RuntimeException(
                'Project review must be approved before continuing.'
            );
        }
    }

    /*
    |--------------------------------------------------------------------------
    | Update Workflow Status
    |--------------------------------------------------------------------------
    */

    $update = $pdo->prepare("
        UPDATE projects
        SET workflow_status = :next_status
        WHERE id = :id
          AND workflow_status = :current_status
    ");

    $update->execute([
        'next_status' => $nextStatus,
        'id' => $projectId,
        'current_status' => $currentStatus
    ]);

    if ($update->rowCount() !== 1) {
        throw new RuntimeException(
            'Workflow update failed.'
        );
    }

    /*
     * Commit Transaction
     */
    $pdo->commit();

    header(
        'Location: /projects/show.php?id=' .
        $projectId .
        '&workflow_updated=1'
    );

    exit;

} catch (Throwable $e) {

    /*
     * Rollback on Error
     */
    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }

    error_log(
        'BCMS Workflow Error: ' . $e->getMessage()
    );

    header(
        'Location: /projects/show.php?id=' .
        $projectId .
        '&workflow_error=1'
    );

    exit;
}
