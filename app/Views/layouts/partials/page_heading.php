<?php /** Settings page title with the breadcrumb on the right. @var string $heading @var array{0:string,1:string}|null $parent Optional link between settings and this page. */ ?>
<div class="ah-page-heading mb-2">
    <h1 class="mt-0"><?= esc($heading) ?></h1>
    <nav class="ah-page-section ms-auto" aria-label="Breadcrumb">
        <ol>
            <?php if (empty($isRoot)): ?>
                <li><a href="<?= site_url('settings') ?>"><?= esc(lang('Admin/SettingsNavigation.title')) ?></a></li>
            <?php endif ?>
            <?php if (!empty($parent)): ?>
                <li><a href="<?= esc($parent[0], 'attr') ?>"><?= esc($parent[1]) ?></a></li>
            <?php endif ?>
            <li aria-current="page"><?= esc($heading) ?></li>
        </ol>
    </nav>
</div>
