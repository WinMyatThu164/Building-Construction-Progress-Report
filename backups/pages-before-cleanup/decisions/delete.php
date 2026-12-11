<?php
declare(strict_types=1);

require_once __DIR__ . '/../../app/config/app.php';
require_once APP_ROOT . '/app/config/database.php';
require_once APP_ROOT . '/app/middleware/AuthMiddleware.php';
require_once APP_ROOT . '/app/helpers/csrf.php';

AuthMiddleware::check();

if (session_status() !== PHP_SESSION_ACTIVE) {
    session_start();
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: /decisions/index.php');
    exit;
}

$id = filter_input(INPUT_POST, 'id', FILTER_VALIDATE_INT);

if (!$id || $id < 1) {
    header('Location: /decisions/index.php?error=invalid');
    exit;
}

if (!verifyCsrfToken($_POST['csrf_token'] ?? null)) {
    http_response_code(403);
    exit('လုံခြုံရေးအတည်ပြုချက် မအောင်မြင်ပါ။');
}

try {
    $pdo->beginTransaction();

    $stmt = $pdo->prepare("
        SELECT id
        FROM decisions
        WHERE id = :id
        FOR UPDATE
    ");

    $stmt->execute(['id' => $id]);

    if (!$stmt->fetchColumn()) {
        throw new RuntimeException('Decision not found.');
    }

    $delete = $pdo->prepare("
        DELETE FROM decisions
        WHERE id = :id
    ");

    $delete->execute(['id' => $id]);

    if ($delete->rowCount() !== 1) {
        throw new RuntimeException('Decision deletion failed.');
    }

    $pdo->commit();

    header('Location: /decisions/index.php?deleted=1');
    exit;

} catch (Throwable $e) {
    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }

    error_log('BCMS Decision Delete Error: ' . $e->getMessage());

    header('Location: /decisions/index.php?error=delete_failed');
    exit;
}
