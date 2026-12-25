<?= $this->extend('layouts/app') ?>
<?= $this->section('styles') ?>
<style>
    .ah-main {
        padding-block-start: .75rem;
    }
</style>
<?= $this->endSection() ?>
<?= $this->section('content') ?>
<?= view('layouts/partials/page_heading', ['heading' => $title, 'isRoot' => true], ['saveData' => false]) ?>
<p class="ah-muted mb-3"><?= esc(lang('Admin/SettingsNavigation.settings_description')) ?></p>
<div class="row g-3" id="settings-areas">
    <?php foreach ($areas as $area): ?>
        <div class="col-md-6 col-xl-4">
            <article class="ah-project-card settings-card d-flex align-items-start gap-3">
                <span class="ah-avatar ah-avatar-blue flex-shrink-0" aria-hidden="true"><i class="bi <?= esc($area['icon'], 'attr') ?>"></i></span>
                <div class="flex-grow-1">
                    <h3 class="mt-0">
                        <a class="stretched-link" href="<?= esc($area['url'], 'attr') ?>"><?= esc($area['title']) ?></a>
                    </h3>
                    <p class="mb-0"><?= esc($area['description']) ?></p>
                </div>
                <?php if ($area['count'] !== null): ?>
                    <span class="badge rounded-pill text-bg-primary"><?= (int) $area['count'] ?></span>
                <?php endif ?>
                <i class="bi bi-chevron-right ah-muted" aria-hidden="true"></i>
            </article>
        </div>
    <?php endforeach ?>
</div>
<?= $this->endSection() ?>
