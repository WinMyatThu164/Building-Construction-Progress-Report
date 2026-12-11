<?php
declare(strict_types=1);

require_once __DIR__ . '/../../app/config/app.php';
require_once __DIR__ . '/../../app/config/database.php';
require_once __DIR__ . '/../../app/middleware/AuthMiddleware.php';
require_once __DIR__ . '/../../app/controllers/BuildingController.php';
require_once __DIR__ . '/../../app/helpers/csrf.php';

AuthMiddleware::check();

$buildingController = new BuildingController($pdo);

/*
|--------------------------------------------------------------------------
| Handle Building Delete
|--------------------------------------------------------------------------
*/

if (
    $_SERVER['REQUEST_METHOD'] === 'POST'
    && ($_POST['action'] ?? '') === 'delete_building'
) {
    try {
        $buildingId = filter_var(
            $_POST['building_id'] ?? null,
            FILTER_VALIDATE_INT
        );

        $csrfToken = $_POST['csrf_token'] ?? null;

        $buildingController->delete(
            $buildingId === false ? 0 : (int) $buildingId,
            is_string($csrfToken) ? $csrfToken : null
        );

        $_SESSION['building_flash'] = [
            'type' => 'success',
            'key' => 'delete_building_success',
        ];
    } catch (Throwable $exception) {
        $message = $exception->getMessage();

        if (str_contains($message, 'CSRF')) {
            $errorKey = 'invalid_csrf';
        } elseif ($message === 'building_has_floors'
            || str_contains($message, 'Floor')
            || str_contains($message, 'အထပ်')
        ) {
            $errorKey = 'delete_building_has_floors';
        } elseif ($message === 'building_has_related_records') {
            $errorKey = 'delete_building_has_related_records';
        } else {
            $errorKey = 'delete_building_error';
        }

        $_SESSION['building_flash'] = [
            'type' => 'error',
            'key' => $errorKey,
        ];
    }

    $redirectUrl = '/buildings/index.php';

    $returnSearch = trim((string) ($_POST['return_search'] ?? ''));

    if ($returnSearch !== '') {
        $redirectUrl .= '?' . http_build_query([
            'search' => $returnSearch,
        ]);
    }

    header('Location: ' . $redirectUrl);
    exit;
}

/*
|--------------------------------------------------------------------------
| Flash Message
|--------------------------------------------------------------------------
*/

$flash = $_SESSION['building_flash'] ?? null;
unset($_SESSION['building_flash']);

/*
|--------------------------------------------------------------------------
| Building List
|--------------------------------------------------------------------------
*/

$buildings = $buildingController->index();

$search = trim($_GET['search'] ?? '');

if ($search !== '') {
    $searchTerm = mb_strtolower($search);

    $buildings = array_filter(
        $buildings,
        static function (array $building) use ($searchTerm): bool {
            $searchable = [
                $building['building_code'] ?? '',
                $building['building_name'] ?? '',
                $building['building_type'] ?? '',
                $building['project_code'] ?? '',
                $building['project_name'] ?? '',
                $building['building_status'] ?? '',
            ];

            foreach ($searchable as $value) {
                if (str_contains(
                    mb_strtolower((string) $value),
                    $searchTerm
                )) {
                    return true;
                }
            }

            return false;
        }
    );

    $buildings = array_values($buildings);
}

$adminName = htmlspecialchars(
    $_SESSION['admin_name'] ?? 'Admin',
    ENT_QUOTES,
    'UTF-8'
);

$csrfToken = csrfToken();

function buildingEscape(mixed $value): string
{
    return htmlspecialchars(
        (string) ($value ?? ''),
        ENT_QUOTES,
        'UTF-8'
    );
}

function buildingStatusText(string $status): string
{
    $key = match ($status) {
        'planning' => 'planning',
        'ongoing' => 'ongoing',
        'completed' => 'completed',
        'on_hold' => 'on_hold',
        'cancelled' => 'cancelled',
        default => '',
    };

    return $key !== '' ? __t($key) : $status;
}
?>
<!DOCTYPE html>
<html lang="<?= buildingEscape($language) ?>">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title><?= buildingEscape(__t('building_page_title')) ?> | BCMS</title>

    <link rel="stylesheet" href="/assets/css/dashboard.css">
    <link rel="stylesheet" href="/assets/css/projects-list.css">

    <style>
        .building-actions {
            display: flex;
            align-items: center;
            gap: 10px;
            white-space: nowrap;
        }

        .building-actions a {
            text-decoration: none;
        }

        .delete-building-button {
            border: none;
            background: #dc3545;
            color: #fff;
            padding: 7px 12px;
            border-radius: 6px;
            cursor: pointer;
            font-size: 13px;
            transition: background 0.2s ease;
        }

        .delete-building-button:hover {
            background: #b02a37;
        }

        .building-flash {
            padding: 13px 16px;
            margin-bottom: 18px;
            border-radius: 7px;
            font-size: 14px;
        }

        .building-flash.success {
            background: #d1e7dd;
            color: #0f5132;
            border: 1px solid #badbcc;
        }

        .building-flash.error {
            background: #f8d7da;
            color: #842029;
            border: 1px solid #f5c2c7;
        }

        .delete-modal-overlay {
            position: fixed;
            inset: 0;
            z-index: 9999;
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 20px;
            background: rgba(0, 0, 0, 0.55);
        }

        .delete-modal-overlay[hidden] {
            display: none;
        }

        .delete-modal {
            width: 100%;
            max-width: 480px;
            background: #fff;
            border-radius: 12px;
            padding: 26px;
            box-shadow: 0 15px 45px rgba(0, 0, 0, 0.2);
        }

        .delete-modal h2 {
            margin: 0 0 12px;
            color: #dc3545;
            font-size: 21px;
        }

        .delete-modal-message {
            margin-bottom: 20px;
            color: #555;
            line-height: 1.6;
        }

        .delete-building-details {
            padding: 15px;
            margin-bottom: 22px;
            background: #f8f9fa;
            border: 1px solid #e9ecef;
            border-radius: 8px;
        }

        .delete-building-details p {
            display: flex;
            justify-content: space-between;
            gap: 15px;
            margin: 8px 0;
            font-size: 14px;
        }

        .delete-building-details strong {
            color: #555;
        }

        .delete-building-details span {
            text-align: right;
            overflow-wrap: anywhere;
            color: #222;
        }

        .delete-modal-actions {
            display: flex;
            justify-content: flex-end;
            gap: 10px;
        }

        .delete-modal-actions button {
            border: none;
            border-radius: 6px;
            padding: 10px 18px;
            cursor: pointer;
            font-size: 14px;
        }

        .delete-cancel-button {
            background: #e9ecef;
            color: #333;
        }

        .delete-confirm-button {
            background: #dc3545;
            color: #fff;
        }

        .delete-confirm-button:hover {
            background: #b02a37;
        }

        @media (max-width: 480px) {
            .delete-modal {
                padding: 20px;
            }

            .delete-building-details p {
                flex-direction: column;
                gap: 4px;
            }

            .delete-building-details span {
                text-align: left;
            }
        }
    </style>
</head>

<body class="dashboard-page projects-list-page">

<div class="app-layout">

    <?php require APP_ROOT . '/resources/views/layouts/sidebar.php'; ?>

    <div class="main-wrapper">

        <header class="topbar">
            <div class="page-heading">
                <h1><?= buildingEscape(__t('building_page_title')) ?></h1>
                <p class="page-subtitle">
                    <?= buildingEscape(__t('building_description')) ?>
                </p>
            </div>

            <div class="admin-profile">
                <div class="avatar">A</div>
                <div>
                    <div class="admin-name"><?= $adminName ?></div>
                    <div class="admin-role">
                        <?= buildingEscape(__t('administrator')) ?>
                    </div>
                </div>
            </div>
        </header>

        <main class="content projects-list-content">

            <section class="projects-list-panel">

                <div class="projects-list-header">
                    <div>
                        <h2><?= buildingEscape(__t('building_list')) ?></h2>
                        <p><?= buildingEscape(__t('registered_buildings')) ?></p>
                    </div>

                    <div class="project-total">
                        <?= buildingEscape(__t('total')) ?>
                        <strong><?= count($buildings) ?></strong>
                    </div>
                </div>

                <?php if (is_array($flash) && isset($flash['key'])): ?>
                    <?php
                    $flashType = ($flash['type'] ?? '') === 'success'
                        ? 'success'
                        : 'error';
                    ?>
                    <div class="building-flash <?= buildingEscape($flashType) ?>" role="alert">
                        <?= buildingEscape(__t((string) $flash['key'])) ?>
                    </div>
                <?php endif; ?>

                <form
                    method="GET"
                    action="/buildings/index.php"
                    class="project-search-form"
                >
                    <input
                        type="search"
                        name="search"
                        value="<?= buildingEscape($search) ?>"
                        placeholder="<?= buildingEscape(__t('search_buildings_placeholder')) ?>"
                    >

                    <button type="submit">
                        <?= buildingEscape(__t('search')) ?>
                    </button>

                    <?php if ($search !== ''): ?>
                        <a
                            href="/buildings/index.php"
                            class="clear-search"
                        >
                            <?= buildingEscape(__t('clear')) ?>
                        </a>
                    <?php endif; ?>
                </form>

                <div class="projects-table-wrapper">

                    <table class="projects-table">
                        <thead>
                            <tr>
                                <th><?= buildingEscape(__t('sequence')) ?></th>
                                <th><?= buildingEscape(__t('building_code')) ?></th>
                                <th><?= buildingEscape(__t('building_name')) ?></th>
                                <th><?= buildingEscape(__t('related_project')) ?></th>
                                <th><?= buildingEscape(__t('building_type')) ?></th>
                                <th><?= buildingEscape(__t('floor_count')) ?></th>
                                <th><?= buildingEscape(__t('building_status')) ?></th>
                                <th><?= buildingEscape(__t('actions')) ?></th>
                            </tr>
                        </thead>

                        <tbody>

                            <?php if (empty($buildings)): ?>

                                <tr>
                                    <td colspan="8" class="empty-table">
                                        <?= buildingEscape(
                                            $search !== ''
                                                ? __t('no_matching_buildings')
                                                : __t('no_buildings')
                                        ) ?>
                                    </td>
                                </tr>

                            <?php else: ?>

                                <?php foreach ($buildings as $index => $building): ?>

                                    <?php
                                    $status = $building['building_status'] ?? 'planning';
                                    $statusLabel = buildingStatusText((string) $status);

                                    $projectLabel = trim(
                                        (string) ($building['project_code'] ?? '')
                                        . ' - '
                                        . (string) ($building['project_name'] ?? ''),
                                        ' -'
                                    );
                                    ?>

                                    <tr>
                                        <td><?= $index + 1 ?></td>

                                        <td class="project-code">
                                            <?= buildingEscape($building['building_code']) ?>
                                        </td>

                                        <td class="project-name">
                                            <?= buildingEscape($building['building_name']) ?>
                                        </td>

                                        <td>
                                            <strong>
                                                <?= buildingEscape($building['project_code'] ?? '') ?>
                                            </strong>
                                            <div class="secondary-text">
                                                <?= buildingEscape($building['project_name'] ?? '') ?>
                                            </div>
                                        </td>

                                        <td>
                                            <?= buildingEscape(
                                                $building['building_type'] ?: __t('not_specified')
                                            ) ?>
                                        </td>

                                        <td class="building-count">
                                            <?= (int) ($building['floor_count'] ?? 0) ?>
                                        </td>

                                        <td>
                                            <span class="project-status status-<?= buildingEscape($status) ?>">
                                                <?= buildingEscape($statusLabel) ?>
                                            </span>
                                        </td>

                                        <td>
                                            <div class="building-actions">
                                                <a href="/buildings/view.php?id=<?= (int) $building['id'] ?>">
                                                    <?= buildingEscape(__t('view')) ?>
                                                </a>

                                                <a href="/buildings/edit.php?id=<?= (int) $building['id'] ?>">
                                                    <?= buildingEscape(__t('edit')) ?>
                                                </a>

                                                <button
                                                    type="button"
                                                    class="delete-building-button"
                                                    data-id="<?= (int) $building['id'] ?>"
                                                    data-code="<?= buildingEscape($building['building_code'] ?? '') ?>"
                                                    data-name="<?= buildingEscape($building['building_name'] ?? '') ?>"
                                                    data-project="<?= buildingEscape($projectLabel) ?>"
                                                >
                                                    <?= buildingEscape(__t('delete_building')) ?>
                                                </button>
                                            </div>
                                        </td>
                                    </tr>

                                <?php endforeach; ?>

                            <?php endif; ?>

                        </tbody>
                    </table>

                </div>

            </section>

        </main>
    </div>
</div>

<!-- Delete Confirmation Modal -->

<div
    class="delete-modal-overlay"
    id="deleteBuildingModal"
    hidden
>
    <div
        class="delete-modal"
        role="dialog"
        aria-modal="true"
        aria-labelledby="deleteModalTitle"
        aria-describedby="deleteModalMessage"
    >
        <h2 id="deleteModalTitle">
            <?= buildingEscape(__t('confirm_delete_title')) ?>
        </h2>

        <p class="delete-modal-message" id="deleteModalMessage">
            <?= buildingEscape(__t('confirm_delete_message')) ?>
        </p>

        <div class="delete-building-details">
            <p>
                <strong><?= buildingEscape(__t('building_code')) ?></strong>
                <span id="deleteBuildingCode">-</span>
            </p>

            <p>
                <strong><?= buildingEscape(__t('building_name')) ?></strong>
                <span id="deleteBuildingName">-</span>
            </p>

            <p>
                <strong><?= buildingEscape(__t('related_project')) ?></strong>
                <span id="deleteBuildingProject">-</span>
            </p>
        </div>

        <form
            method="POST"
            action="/buildings/index.php"
            id="deleteBuildingForm"
        >
            <input
                type="hidden"
                name="action"
                value="delete_building"
            >

            <input
                type="hidden"
                name="building_id"
                id="deleteBuildingId"
                value=""
            >

            <input
                type="hidden"
                name="csrf_token"
                value="<?= buildingEscape($csrfToken) ?>"
            >

            <input
                type="hidden"
                name="return_search"
                value="<?= buildingEscape($search) ?>"
            >

            <div class="delete-modal-actions">
                <button
                    type="button"
                    class="delete-cancel-button"
                    id="cancelDeleteBuilding"
                >
                    <?= buildingEscape(__t('cancel')) ?>
                </button>

                <button
                    type="submit"
                    class="delete-confirm-button"
                >
                    <?= buildingEscape(__t('delete_building')) ?>
                </button>
            </div>
        </form>
    </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', function () {
    const modal = document.getElementById('deleteBuildingModal');
    const cancelButton = document.getElementById('cancelDeleteBuilding');
    const deleteButtons = document.querySelectorAll('.delete-building-button');

    const buildingId = document.getElementById('deleteBuildingId');
    const buildingCode = document.getElementById('deleteBuildingCode');
    const buildingName = document.getElementById('deleteBuildingName');
    const buildingProject = document.getElementById('deleteBuildingProject');

    let previousFocus = null;

    function openDeleteModal(button) {
        previousFocus = document.activeElement;

        buildingId.value = button.dataset.id || '';
        buildingCode.textContent = button.dataset.code || '-';
        buildingName.textContent = button.dataset.name || '-';
        buildingProject.textContent = button.dataset.project || '-';

        modal.hidden = false;
        cancelButton.focus();
    }

    function closeDeleteModal() {
        modal.hidden = true;

        if (previousFocus) {
            previousFocus.focus();
        }
    }

    deleteButtons.forEach(function (button) {
        button.addEventListener('click', function () {
            openDeleteModal(button);
        });
    });

    cancelButton.addEventListener('click', closeDeleteModal);

    modal.addEventListener('click', function (event) {
        if (event.target === modal) {
            closeDeleteModal();
        }
    });

    document.addEventListener('keydown', function (event) {
        if (event.key === 'Escape' && !modal.hidden) {
            closeDeleteModal();
        }
    });
});
</script>

</body>
</html>
