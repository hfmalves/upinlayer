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
                <?php foreach ($fields as $field => $options): if (($options['type'] ?? '') === 'password') { continue; } $value = (string) $record[$field]; if (isset($options['translation'])) { if ($value !== '') { $translations[$options['translation'][1]][$fields[$options['translation'][0]]['title']] = $value; } continue; } ?>
                    <div class="<?= empty($options['wide']) ? 'col-6 col-lg-3' : 'col-12' ?>">
                        <dt class="small ah-muted fw-normal"><?= esc($options['title']) ?></dt>
                        <dd class="mb-0 text-break"><?= $value === '' ? '—' : (isset($options['colors'][$value]) ? '<span class="badge text-bg-' . $options['colors'][$value] . '">' . esc($options['options'][$value]) . '</span>' : nl2br(esc(Modules\Catalog\Rules::text($options, $value)))) ?></dd>
                    </div>
                <?php endforeach ?>
            </dl>
            <?php if (!empty($translations)): ?>
                <div class="border-top mt-3 pt-3">
                    <h2 class="h6 mb-2"><i class="bi bi-translate" aria-hidden="true"></i> <?= esc(lang('Catalog.translations')) ?></h2>
                    <?= view('Modules\Catalog\Views\languages', ['id' => 'record', 'locales' => array_keys($translations), 'state' => false], ['saveData' => false]) ?>
                    <div class="tab-content">
                        <?php foreach ($translations as $locale => $texts): ?>
                            <dl class="tab-pane mb-0<?= $locale === array_key_first($translations) ? ' show active' : '' ?>" id="record-<?= $locale ?>" role="tabpanel" aria-labelledby="record-<?= $locale ?>-tab">
                                <?php foreach ($texts as $name => $text): ?>
                                    <dt class="small ah-muted fw-normal"><?= esc($name) ?></dt>
                                    <dd class="text-break"><?= nl2br(esc($text)) ?></dd>
                                <?php endforeach ?>
                            </dl>
                        <?php endforeach ?>
                    </div>
                </div>
            <?php endif ?>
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
<script src="<?= base_url('assets/base/js/translations.js') ?>?v=1"></script>
<script src="<?= base_url('assets/base/js/background-forms.js') ?>?v=5"></script>
<?= $this->endSection() ?>
