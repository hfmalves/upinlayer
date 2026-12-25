<?php /** @var string $url @var list<array> $photos @var string $name @var bool $can */ ?>
<section class="card ah-card w-100 mb-3">
    <div class="card-body">
        <h2 class="h5"><?= esc(lang('Catalog.photos')) ?></h2>
        <?php if ($photos): ?>
            <div class="row g-3 mb-3">
                <?php foreach ($photos as $position => $photo): $address = site_url('catalog/products/photo/' . $photo['file_uuid']); ?>
                    <div class="col-6 col-md-4 col-xl-2">
                        <a href="<?= $address ?>" target="_blank" rel="noopener">
                            <img
                                class="img-fluid rounded border w-100"
                                style="aspect-ratio: 1; object-fit: contain"
                                src="<?= $address ?>"
                                alt="<?= esc($name . ' ' . ($position + 1), 'attr') ?>"
                                loading="lazy"
                            >
                        </a>
                        <div class="d-flex gap-1 mt-1">
                            <?php if ($position === 0): ?>
                                <span class="badge text-bg-success align-self-center"><?= esc(lang('Catalog.main_photo')) ?></span>
                            <?php elseif ($can): ?>
                                <form method="post" action="<?= $url . '/' . (int) $photo['id'] ?>/first">
                                    <?= csrf_field() ?>
                                    <button class="btn btn-sm btn-outline-secondary"><?= esc(lang('Catalog.make_main')) ?></button>
                                </form>
                            <?php endif ?>
                            <?php if ($can): $text = esc(lang('Catalog.delete'), 'attr'); ?>
                                <form method="post" action="<?= $url . '/' . (int) $photo['id'] ?>/delete" class="ms-auto">
                                    <?= csrf_field() ?>
                                    <button class="btn btn-sm btn-outline-danger" title="<?= $text ?>" aria-label="<?= $text ?>">
                                        <i class="bi bi-trash" aria-hidden="true"></i>
                                    </button>
                                </form>
                            <?php endif ?>
                        </div>
                    </div>
                <?php endforeach ?>
            </div>
        <?php endif ?>
        <?php if ($can): ?>
            <form method="post" action="<?= $url ?>" enctype="multipart/form-data" class="d-flex flex-wrap align-items-end gap-2" novalidate>
                <?= csrf_field() ?>
                <label class="ah-field flex-grow-1">
                    <span><?= esc(lang('Catalog.add_photos')) ?></span>
                    <input type="file" class="form-control" name="photos[]" accept=".jpg,.jpeg,.png,.webp" multiple>
                </label>
                <button class="btn btn-primary"><i class="bi bi-upload" aria-hidden="true"></i> <?= esc(lang('Catalog.save')) ?></button>
            </form>
        <?php elseif (!$photos): ?>
            <p class="ah-muted mb-0"><?= esc(lang('Catalog.empty')) ?></p>
        <?php endif ?>
    </div>
</section>
