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
                    aria-label="<?= esc(lang('Shell.search_pages'), 'attr') ?>"
                    class="form-control"
                    id="route-search"
                    placeholder="<?= esc(lang('Shell.search_pages'), 'attr') ?>"
                    type="search"/
                >
                <div class="ah-search-results" data-search-results=""></div>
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
            </div>
        </div>
    </div>
</div>
