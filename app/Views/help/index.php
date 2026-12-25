<?php use App\Services\Manual; /** @var list<array> $chapters */ ?>
<?= $this->extend('layouts/app') ?>
<?= $this->section('styles') ?>
<style>
    .help-topic { scroll-margin-top: 5rem; }
    .help-topic:target { border-color: var(--bs-primary); }
    .help-topic li::marker { font-weight: 700; color: var(--bs-primary); }
    @media (min-width: 992px) { .help-index { position: sticky; top: 5rem; max-height: calc(100vh - 6rem); overflow: auto; } }
    @media print {
        .ah-header, .ah-sidebar, .help-index, .help-tools, .ah-footer { display: none !important; }
        .help-topic { break-inside: avoid; }
    }
</style>
<?= $this->endSection() ?>
<?= $this->section('content') ?>
<?= view('layouts/partials/page_heading', ['heading' => $title, 'isRoot' => true], ['saveData' => false]) ?>
<div class="help-tools d-flex flex-wrap gap-2 mb-3">
    <input type="search" class="form-control" style="max-width: 24rem" data-help-search autocomplete="off" placeholder="<?= esc(lang('Help.search'), 'attr') ?>" aria-label="<?= esc(lang('Help.search'), 'attr') ?>">
    <button type="button" class="btn btn-outline-secondary" onclick="window.print()"><i class="bi bi-printer" aria-hidden="true"></i> <?= esc(lang('Help.print')) ?></button>
</div>
<div class="row g-3 align-items-start">
    <nav class="col-lg-3 help-index" aria-label="<?= esc(lang('Help.index'), 'attr') ?>">
        <div class="card ah-card w-100">
            <div class="card-body">
                <?php foreach ($chapters as $chapter): ?>
                    <div data-help-group>
                        <h2 class="small ah-muted mb-1"><?= esc($chapter['name']) ?></h2>
                        <ul class="list-unstyled mb-3">
                            <?php foreach ($chapter['topics'] as $topic): ?>
                                <li data-help-link="<?= esc($topic['id'], 'attr') ?>"><a class="d-block py-1" href="<?= site_url('help') . '#' . esc($topic['id'], 'attr') ?>"><?= esc($topic['title']) ?></a></li>
                            <?php endforeach ?>
                        </ul>
                    </div>
                <?php endforeach ?>
            </div>
        </div>
    </nav>
    <div class="col-lg-9">
        <p data-help-empty role="status" hidden><?= esc(lang('Shell.no_pages_match_your_search')) ?></p>
        <?php foreach ($chapters as $chapter): ?>
            <section data-help-group>
                <h2 class="h5 mb-2"><?= esc($chapter['name']) ?></h2>
                <?php foreach ($chapter['topics'] as $topic): ?>
                    <article class="card ah-card w-100 mb-3 help-topic" id="<?= esc($topic['id'], 'attr') ?>">
                        <div class="card-body">
                            <div class="d-flex flex-wrap align-items-start gap-3 mb-3">
                                <span class="ah-avatar ah-avatar-blue flex-shrink-0" aria-hidden="true"><i class="bi <?= esc($topic['icon'], 'attr') ?>"></i></span>
                                <div class="flex-grow-1" style="min-width: 12rem">
                                    <h3 class="h5 mt-0 mb-1"><?= esc($topic['title']) ?></h3>
                                    <p class="ah-muted mb-0"><?= Manual::html($topic['intro']) ?></p>
                                </div>
                                <a class="btn btn-outline-primary help-tools" href="<?= esc($topic['url'], 'attr') ?>"><?= esc(lang('Help.open')) ?></a>
                            </div>
                            <ol class="mb-0 d-flex flex-column gap-2">
                                <?php foreach ($topic['steps'] as $step): ?><li><?= Manual::html($step) ?></li><?php endforeach ?>
                            </ol>
                            <?php foreach ($topic['tips'] as $tip): ?>
                                <p class="rounded-3 bg-body-tertiary p-2 mt-3 mb-0"><i class="bi bi-lightbulb text-warning" aria-hidden="true"></i> <?= Manual::html($tip) ?></p>
                            <?php endforeach ?>
                        </div>
                    </article>
                <?php endforeach ?>
            </section>
        <?php endforeach ?>
    </div>
</div>
<?= $this->endSection() ?>
<?= $this->section('scripts') ?>
<script src="<?= base_url('assets/base/js/help.js') ?>?v=1"></script>
<?= $this->endSection() ?>
