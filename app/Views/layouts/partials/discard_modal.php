<?php /** Theme confirmation for leaving a page with unsaved changes. @var string $leaveUrl */ $text = lang('Admin/EmailEditor.ui'); ?>
<div class="modal fade" id="discard-modal" tabindex="-1" aria-labelledby="discard-modal-title" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content">
            <div class="modal-header">
                <h2 class="modal-title fs-5" id="discard-modal-title"><?= esc($text['discard_title']) ?></h2>
                <button
                    type="button"
                    class="btn-close"
                    data-bs-dismiss="modal"
                    aria-label="<?= esc($text['close'], 'attr') ?>"
                >
                </button>
            </div>
            <div class="modal-body">
                <p class="mb-0"><?= esc($text['discard']) ?></p>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">
                    <?= esc($text['keep_editing']) ?>
                </button>
                <a class="btn btn-danger" href="<?= esc($leaveUrl, 'attr') ?>" data-discard-leave><?= esc($text['leave']) ?></a>
            </div>
        </div>
    </div>
</div>
