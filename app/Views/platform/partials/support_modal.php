<div
    class="modal fade"
    id="support-modal"
    data-clear-on-close
    tabindex="-1"
    aria-labelledby="support-title"
    aria-hidden="true"
>
    <div class="modal-dialog modal-dialog-centered">
        <form class="modal-content" method="post" action="<?= $url ?>/support" autocomplete="off" novalidate>
            <?= csrf_field() ?>
            <div class="modal-header">
                <h2 class="modal-title fs-5" id="support-title"><?= esc(lang('Support.enter')) ?></h2>
                <button
                    type="button"
                    class="btn-close"
                    data-bs-dismiss="modal"
                    aria-label="<?= esc(lang('Platform.cancel'), 'attr') ?>"
                >
                </button>
            </div>
            <div class="modal-body ah-stack">
                <p class="fw-semibold text-break mb-0"><?= esc($company['name']) ?></p>
                <p class="mb-0"><?= esc(lang('Support.help', [\App\Services\Platform\SupportAccess::MINUTES])) ?></p>
                <label class="ah-field">
                    <span><?= esc(lang('Support.reason')) ?> <span class="text-danger" aria-hidden="true">*</span></span>
                    <input class="form-control" name="reason" maxlength="200" aria-required="true">
                </label>
                <small class="ah-muted"><?= esc(lang('Support.reason_help')) ?></small>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">
                    <?= esc(lang('Platform.cancel')) ?>
                </button>
                <button class="btn btn-primary"><?= esc(lang('Support.enter')) ?></button>
            </div>
        </form>
    </div>
</div>
