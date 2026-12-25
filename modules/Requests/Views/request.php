<?php /** @var string $url @var array $request @var string|null $link @var string|null $dashboard @var array $answers @var Modules\Requests\Services\Questions $questions @var array $actions @var bool $can */ ?>
<?= view('Modules\Catalog\Views\actions', ['actions' => $actions], ['saveData' => false]) ?>
<?php if ($link): ?>
    <div class="card ah-card w-100 mb-3">
        <label class="card-body ah-field">
            <span><?= esc(lang('Requests.link')) ?></span>
            <input class="form-control" readonly value="<?= esc($link, 'attr') ?>" onclick="this.select()">
            <span class="small ah-muted"><?= esc(lang('Requests.link_help')) ?></span>
        </label>
    </div>
<?php endif ?>
<?php if ($dashboard): ?>
    <div class="card ah-card w-100 mb-3">
        <div class="card-body">
            <label class="ah-field w-100">
                <span><?= esc(lang('Requests.supplier_dashboard')) ?></span>
                <input class="form-control" readonly value="<?= esc($dashboard, 'attr') ?>" onclick="this.select()">
            </label>
            <p class="small ah-muted mt-1 mb-2"><?= esc(lang('Requests.dashboard_help')) ?></p>
            <a class="btn btn-sm btn-outline-secondary" href="<?= esc($dashboard, 'attr') ?>" target="_blank" rel="noopener noreferrer"><i class="bi bi-box-arrow-up-right" aria-hidden="true"></i> <?= esc(lang('Requests.open_dashboard')) ?></a>
        </div>
    </div>
<?php endif ?>
<?php if ($answers): ?>
    <section class="card ah-card w-100 mb-3">
        <div class="card-body">
            <h2 class="h5"><?= esc(lang('Requests.answers')) ?></h2>
            <?php foreach ($answers as $item): $form = $url . '/items/' . (int) $item['id']; ?>
                <div class="border-top py-3">
                    <div class="fw-semibold text-break"><?= esc($item['question']) ?></div>
                    <div class="text-break"><?= nl2br(esc($questions->text($item))) ?: '—' ?></div>
                    <?php if ($item['file_uuid']): ?>
                        <a href="<?= site_url('files/' . $item['file_uuid']) ?>"><i class="bi bi-paperclip" aria-hidden="true"></i> <?= esc($item['file_name']) ?></a>
                    <?php endif ?>
                    <?php if ($can && $item['status'] === 'answered'): ?>
                        <div class="d-flex flex-wrap gap-2 mt-2">
                            <form method="post" action="<?= $form ?>/accept">
                                <?= csrf_field() ?>
                                <button class="btn btn-sm btn-success"><?= esc(lang('Requests.accept')) ?></button>
                            </form>
                            <form method="post" action="<?= $form ?>/return" class="d-flex flex-wrap gap-2">
                                <?= csrf_field() ?>
                                <input
                                    class="form-control form-control-sm w-auto"
                                    name="note"
                                    maxlength="500"
                                    placeholder="<?= esc(lang('Requests.reason'), 'attr') ?>"
                                    aria-label="<?= esc(lang('Requests.reason'), 'attr') ?>"
                                >
                                <button class="btn btn-sm btn-outline-danger"><?= esc(lang('Requests.return')) ?></button>
                            </form>
                        </div>
                    <?php else: ?>
                        <span class="badge text-bg-<?= $item['status'] === 'accepted' ? 'success' : 'secondary' ?>"><?= esc(lang('Requests.item_' . $item['status'])) ?></span>
                    <?php endif ?>
                </div>
            <?php endforeach ?>
        </div>
    </section>
<?php endif ?>
