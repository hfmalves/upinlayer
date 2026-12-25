<?php /** @var array $request @var array $items @var array $products @var array $fields @var string $action @var array $errors */ $open = $request['status'] === 'sent'; ?>
<?= $this->extend('layouts/public') ?>
<?= $this->section('head') ?>
<meta name="robots" content="noindex, nofollow">
<?= $this->endSection() ?>
<?= $this->section('content') ?>
<h1 class="h3"><?= esc($request['title']) ?></h1>
<?php if ($request['message']): ?>
    <p class="text-break"><?= nl2br(esc($request['message'])) ?></p>
<?php endif ?>
<?php if ($request['due_date']): ?>
    <p><strong><?= esc(lang('Requests.due_date')) ?>:</strong> <?= esc(platform_date($request['due_date'], false)) ?></p>
<?php endif ?>
<?php foreach (['success' => 'success', 'error' => 'danger'] as $key => $color): if (session()->getFlashdata($key)): ?>
    <div class="alert alert-<?= $color ?>" role="alert"><?= esc(session()->getFlashdata($key)) ?></div>
<?php endif; endforeach ?>
<?php if (!$open): ?>
    <div class="alert alert-info"><?= esc(lang('Requests.already_submitted')) ?></div>
<?php endif ?>
<form method="post" action="<?= esc($action, 'attr') ?>" enctype="multipart/form-data">
    <?= csrf_field() ?>
    <?php foreach ($items as $item): ?>
        <?php
        $id = (int) $item['id'];
        $field = $fields[$item['field']] ?? [];
        $closed = !$open || $item['status'] === 'accepted' ? ' disabled' : '';
        $product = $products[$item['product_id']] ?? null;
        ?>
        <section class="card mb-3">
            <div class="card-body">
                <label class="form-label fw-semibold text-break" for="answer-<?= $id ?>"><?= esc($item['question']) ?></label>
                <?php if ($product): ?>
                    <p class="small text-body-secondary mb-2"><?= esc($product['sku'] . ' · ' . $product['name']) ?><?= isset($field['title']) ? ' · ' . esc($field['title']) : '' ?></p>
                <?php endif ?>
                <?php if ($item['status'] === 'returned'): ?>
                    <div class="alert alert-warning py-2"><?= esc($item['note'] ?: lang('Requests.item_returned')) ?></div>
                <?php endif ?>
                <?php if (isset($field['options'])): ?>
                    <select class="form-select" id="answer-<?= $id ?>" name="answer[<?= $id ?>]"<?= $closed ?>>
                        <option value=""><?= esc(lang('Catalog.choose')) ?></option>
                        <?php foreach ($field['options'] as $value => $text): ?>
                            <option value="<?= esc($value, 'attr') ?>"<?= (string) $value === (string) $item['answer'] ? ' selected' : '' ?>><?= esc($text) ?></option>
                        <?php endforeach ?>
                    </select>
                <?php elseif (($field['type'] ?? '') === 'date'): ?>
                    <input type="date" class="form-control" id="answer-<?= $id ?>" name="answer[<?= $id ?>]" value="<?= esc($item['answer'] ?? '', 'attr') ?>"<?= $closed ?>>
                <?php else: ?>
                    <textarea class="form-control" rows="2" id="answer-<?= $id ?>" name="answer[<?= $id ?>]" maxlength="<?= (int) min($field['max'] ?? 2000, 2000) ?>"<?= $closed ?>><?= esc($item['answer'] ?? '') ?></textarea>
                <?php endif ?>
                <div class="row g-2 mt-1">
                    <label class="col-sm-7">
                        <span class="small"><?= esc(lang($item['needs_document'] ? 'Requests.document_required' : 'Requests.document_optional')) ?></span>
                        <input type="file" class="form-control" name="file[<?= $id ?>]" accept=".pdf,.jpg,.jpeg,.png,.webp,.docx,.xlsx,.csv,.txt,.zip"<?= $closed ?>>
                    </label>
                    <label class="col-sm-5">
                        <span class="small"><?= esc(lang('Requests.expires_at')) ?></span>
                        <input type="date" class="form-control" name="expires_at[<?= $id ?>]" value="<?= esc($item['expires_at'] ?? '', 'attr') ?>"<?= $closed ?>>
                    </label>
                </div>
                <?php if ($item['file_name']): ?>
                    <p class="small mb-0 mt-2"><i class="bi bi-paperclip" aria-hidden="true"></i> <?= esc($item['file_name']) ?></p>
                <?php endif ?>
                <?php if (isset($errors[$id])): ?>
                    <p class="text-danger mb-0 mt-2" role="alert"><?= esc($errors[$id]) ?></p>
                <?php endif ?>
            </div>
        </section>
    <?php endforeach ?>
    <?php if ($open): ?>
        <div class="d-flex flex-wrap gap-2">
            <button class="btn btn-outline-secondary" name="submit" value="0"><?= esc(lang('Requests.save_draft')) ?></button>
            <button class="btn btn-primary" name="submit" value="1"><?= esc(lang('Requests.submit')) ?></button>
        </div>
    <?php endif ?>
</form>
<?= $this->endSection() ?>
