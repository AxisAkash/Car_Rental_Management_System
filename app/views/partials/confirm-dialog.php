<dialog class="dialog" id="confirm-dialog" aria-labelledby="confirm-dialog-title" aria-describedby="confirm-dialog-message">
    <form method="dialog">
        <div class="dialog__body">
            <h2 class="dialog__title" id="confirm-dialog-title"><?= icon('warning') ?><span data-dialog-title>Are you sure?</span></h2>
            <p class="dialog__message" id="confirm-dialog-message" data-dialog-message></p>
        </div>
        <div class="dialog__actions">
            <button class="btn btn--secondary" value="cancel" data-dialog-cancel>Keep it</button>
            <button class="btn btn--danger" value="confirm" data-dialog-confirm>Confirm</button>
        </div>
    </form>
</dialog>
