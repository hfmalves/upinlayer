<?php
/** Pages of the side menu; the records of the modules come from SearchController. */ $isPlatform ??= false;
$pages = array_map(static fn (array $link): array => [$link['path'], $link['icon'], $link['label'], ''], $vanillaLinks ?? []);
$pages[] = ['help', 'bi-book', lang('Shell.help_manual'), ''];
foreach ($vanillaModules ?? [] as $module) {
    foreach ($module['links'] as $link) {
        $pages[] = [$link['path'], $link['icon'] ?? $module['icon'], $link['label'], $link['label'] === $module['name'] ? '' : $module['name']];
    }
}
if ($isPlatform) {
    $pages = array_map(static fn (array $link): array => [$link[0], $link[1], $link[2], ''], platform_links());
}
$hint = lang($isPlatform ? 'Shell.search_pages' : 'Shell.search_everything');
?>
<div aria-hidden="true" aria-labelledby="site-search-title" class="modal fade" id="site-search" tabindex="-1">
    <div class="modal-dialog modal-dialog-centered modal-dialog-scrollable">
        <div class="modal-content">
            <div class="modal-header">
                <h2 class="modal-title fs-5" id="site-search-title">
                    <span><?= esc(lang('Shell.search_the_template')) ?></span>
                </h2>
                <button
                    aria-label="<?= esc(lang('Shell.close'), 'attr') ?>"
                    class="btn-close"
                    data-bs-dismiss="modal"
                    type="button"
                >
                </button>
            </div>
            <div class="modal-body">
                <input
                    aria-label="<?= esc($hint, 'attr') ?>"
                    class="form-control"
                    id="route-search"
                    placeholder="<?= esc($hint, 'attr') ?>"
                    type="search"
                    maxlength="100"
                    autocomplete="off"
                >
                <div class="ah-search-results" data-search-results="">
                    <?php foreach ($pages as [$path, $icon, $label, $group]): ?>
                        <a class="dropdown-item d-flex align-items-center gap-2 rounded py-2" data-search-item href="<?= site_url($path) ?>">
                            <i class="bi <?= esc($icon, 'attr') ?>" aria-hidden="true"></i><span><?= esc($label) ?></span><small class="ah-muted ms-auto"><?= esc($group) ?></small>
                        </a>
                    <?php endforeach ?>
                </div>
                <p class="mt-3 mb-0" data-search-empty="" hidden="" role="status">
                    <span><?= esc(lang('Shell.no_pages_match_your_search')) ?></span>
                </p>
                <div class="ah-register-pagination" data-register-pager="" hidden="">
                    <p aria-live="polite" class="mb-0 ah-muted" data-register-count=""></p>
                    <nav aria-label="<?= esc(lang('Shell.search_result_pages'), 'attr') ?>" class="ah-actions">
                        <button class="btn btn-sm btn-outline-secondary" data-register-step="-1" type="button">
                            <?= esc(lang('Shell.previous')) ?>
                        </button>
                        <span data-register-page=""></span>
                        <button class="btn btn-sm btn-outline-secondary" data-register-step="1" type="button">
                            <?= esc(lang('Shell.next')) ?>
                        </button>
                    </nav>
                </div>
                <?php if (!$isPlatform): ?>
                    <div data-search-records="<?= site_url('search') ?>" aria-live="polite"></div>
                <?php endif ?>
            </div>
        </div>
    </div>
</div>
