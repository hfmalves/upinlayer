<?php /** @var string $url @var array $document @var array $actions @var bool $can */ ?>
<?= view('Modules\Catalog\Views\actions', ['actions' => $actions], ['saveData' => false]) ?>
<?php if ($can): ?>
    <form
        class="card ah-card w-100 mb-3"
        method="post"
        action="<?= $url ?>/file"
        enctype="multipart/form-data"
        novalidate
    >
        <div class="card-body d-flex flex-wrap align-items-end gap-2">
            <?= csrf_field() ?>
            <label class="ah-field flex-grow-1">
                <span><?= esc(lang($document['file_uuid'] ? 'Evidence.replace_file' : 'Evidence.file')) ?></span>
                <input type="file" class="form-control" name="file" accept=".pdf,.jpg,.jpeg,.png,.webp,.docx,.xlsx,.csv,.txt,.zip">
            </label>
            <button class="btn btn-primary"><i class="bi bi-upload" aria-hidden="true"></i> <?= esc(lang('Evidence.upload')) ?></button>
        </div>
        <div class="card-footer small ah-muted"><?= esc(lang('Evidence.file_help')) ?></div>
    </form>
<?php endif ?>
