<?php /** Previous/next navigation that keeps the filters. @var CodeIgniter\Pager\Pager $pager */ ?>
<div class="d-flex flex-wrap justify-content-between align-items-center gap-2 px-2 pt-2">
    <span class="small ah-muted"><?= esc(lang('Platform.results')) ?>: <?= $pager->getTotal() ?></span>
    <?php if ($pager->getPageCount() > 1): ?>
        <nav class="d-flex align-items-center gap-2" aria-label="<?= esc(lang('Platform.results'), 'attr') ?>">
            <?php foreach (['previous' => $pager->getPreviousPageURI(), 'next' => $pager->getNextPageURI()] as $key => $url): ?>
                <?php if ($key === 'next'): ?>
                    <span class="small"><?= $pager->getCurrentPage() ?> / <?= $pager->getPageCount() ?></span>
                <?php endif ?>
                <a
                    class="btn btn-outline-secondary<?= $url ? '' : ' disabled' ?>"<?= $url ? ' href="' . esc($url, 'attr') . '"' : ' aria-disabled="true"' ?>
                ><?= esc(lang('Platform.' . $key)) ?></a>
            <?php endforeach ?>
        </nav>
    <?php endif ?>
</div>
