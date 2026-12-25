<?php /** @var array $batch @var int $items @var array<string, string> $variants @var bool $can */ $url = site_url('traceability/batches/' . (int) $batch['id']); ?>
<section class="card ah-card w-100 mb-3">
    <div class="card-body d-flex flex-wrap align-items-end gap-3">
        <a class="btn btn-outline-secondary" href="<?= $url ?>/items">
            <?= esc(lang('Traceability.items')) ?> <span class="badge text-bg-secondary"><?= $items ?></span>
        </a>
        <?php if ($can): ?>
            <form method="post" action="<?= $url ?>/generate" class="d-flex flex-wrap align-items-end gap-2" novalidate>
                <?= csrf_field() ?>
                <label class="ah-field">
                    <span><?= esc(lang('Traceability.generate_total')) ?></span>
                    <input type="number" class="form-control" name="total" min="1" max="1000" value="1">
                </label>
                <label class="ah-field">
                    <span><?= esc(lang('Traceability.variant_id')) ?></span>
                    <select class="form-select" name="variant_id">
                        <option value=""><?= esc(lang('Catalog.choose')) ?></option>
                        <?php foreach ($variants as $id => $sku): ?>
                            <option value="<?= (int) $id ?>"><?= esc($sku) ?></option>
                        <?php endforeach ?>
                    </select>
                </label>
                <button class="btn btn-primary"><?= esc(lang('Traceability.generate')) ?></button>
            </form>
        <?php endif ?>
    </div>
</section>
