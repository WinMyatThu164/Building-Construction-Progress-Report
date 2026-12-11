<div
    class="room-delete-modal"
    id="roomDeleteModal"
    hidden
    aria-hidden="true"
>
    <div class="room-delete-dialog" role="dialog" aria-modal="true" aria-labelledby="roomDeleteTitle">
        <h2 id="roomDeleteTitle"><?= roomEscape(__t('confirm_room_delete_title')) ?></h2>
        <p><?= roomEscape(__t('confirm_room_delete_message')) ?></p>
        <div class="room-delete-target" id="roomDeleteTarget"></div>
        <form method="post" action="/rooms/delete.php">
            <input type="hidden" name="room_id" id="roomDeleteId" value="">
            <input
                type="hidden"
                name="csrf_token"
                value="<?= roomEscape($csrfToken) ?>"
            >
            <div class="room-delete-actions">
                <button type="button" class="room-cancel-delete">
                    <?= roomEscape(__t('cancel')) ?>
                </button>
                <button type="submit" class="room-confirm-delete">
                    <?= roomEscape(__t('delete_room')) ?>
                </button>
            </div>
        </form>
    </div>
</div>
