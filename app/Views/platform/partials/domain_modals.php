<?php foreach ($domains as $domain): ?>
    <div
        class="modal fade"
        id="domain-delete-<?= (int) $domain['id'] ?>"
        tabindex="-1"
        aria-labelledby="domain-delete-title-<?= (int) $domain['id'] ?>"
        aria-hidden="true"
    >
        <div class="modal-dialog modal-dialog-centered">
            <form class="modal-content" method="post" action="<?= $url ?>/domains/<?= (int) $domain['id'] ?>/delete">
                <?= csrf_field() ?>
                <div class="modal-header">
                    <h2 class="modal-title fs-5" id="domain-delete-title-<?= (int) $domain['id'] ?>"><?= esc(lang('Domains.remove')) ?></h2>
                    <button
                        type="button"
                        class="btn-close"
                        data-bs-dismiss="modal"
                        aria-label="<?= esc(lang('Platform.cancel'), 'attr') ?>"
                    >
                    </button>
                </div>
                <div class="modal-body">
                    <p class="fw-semibold text-break mb-1"><?= esc($domain['domain']) ?></p>
                    <p class="mb-0"><?= esc(lang('Domains.remove_help')) ?></p>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">
                        <?= esc(lang('Platform.cancel')) ?>
                    </button>
                    <button class="btn btn-danger"><?= esc(lang('Domains.remove')) ?></button>
                </div>
            </form>
        </div>
    </div>
<?php endforeach ?>
