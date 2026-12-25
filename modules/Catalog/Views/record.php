<?php /** @var string $title @var array $parent @var array $record @var array $fields @var array $sections @var string $more */ ?>
<?= $this->extend('layouts/app') ?>
<?= $this->section('content') ?>
<div id="page-content" data-save-error="<?= esc(lang('Catalog.save_error'), 'attr') ?>">
    <?= view(
        'layouts/partials/page_heading',
        ['heading' => $title, 'isRoot' => true, 'parent' => $parent],
        ['saveData' => false],
    ) ?>
    <section class="card ah-card w-100 mb-3">
        <div class="card-body">
            <dl class="row g-3 mb-0">
                <?php foreach ($fields as $field => $options): if (($options['type'] ?? '') === 'password') { continue; } $value = (string) $record[$field]; if (isset($options['translation'])) { if ($value !== '') { $translations[$options['translation'][1]][$options['title']] = $value; } continue; } ?>
                    <div class="<?= empty($options['wide']) ? 'col-6 col-lg-3' : 'col-12' ?>">
                        <dt class="small ah-muted fw-normal"><?= esc($options['title']) ?></dt>
                        <dd class="mb-0 text-break"><?= $value === '' ? '—' : (isset($options['colors'][$value]) ? '<span class="badge text-bg-' . $options['colors'][$value] . '">' . esc($options['options'][$value]) . '</span>' : nl2br(esc(Modules\Catalog\Rules::text($options, $value)))) ?></dd>
                    </div>
                <?php endforeach ?>
            </dl>
            <?php foreach ($translations ?? [] as $locale => $texts): ?>
                <details class="border-top mt-3 pt-2">
                    <summary><?= esc(lang('Catalog.translation_in', [lang('auth.languages.' . $locale)])) ?></summary>
                    <dl class="mt-2 mb-0">
                        <?php foreach ($texts as $name => $text): ?>
                            <dt class="small ah-muted fw-normal"><?= esc($name) ?></dt>
                            <dd class="text-break"><?= nl2br(esc($text)) ?></dd>
                        <?php endforeach ?>
                    </dl>
                </details>
            <?php endforeach ?>
        </div>
    </section>
    <?= $more ?>
    <?php foreach ($sections as $section): ?>
        <?= view('Modules\Catalog\Views\table', $section, ['saveData' => false]) ?>
    <?php endforeach ?>
</div>
<?= $this->endSection() ?>
<?= $this->section('scripts') ?>
<script src="<?= base_url('assets/base/js/record-modals.js') ?>?v=1"></script>
<script src="<?= base_url('assets/base/js/attribute-groups.js') ?>?v=2"></script>
<script src="<?= base_url('assets/base/js/background-forms.js') ?>?v=4"></script>
<?= $this->endSection() ?>
