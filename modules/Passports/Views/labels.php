<?php
/** @var list<array> $passports @var \CodeIgniter\Pager\Pager $pager @var array{q: string, status: string} $filters @var array<string, string> $statuses @var array<string, string> $formats @var int $limit */
$url = site_url('passports/labels');
?>
<?= $this->extend('layouts/app') ?>
<?= $this->section('content') ?>
<?= view('layouts/partials/page_heading', ['heading' => $title, 'isRoot' => true], ['saveData' => false]) ?>
<form method="get" action="<?= $url ?>/print" class="d-flex flex-wrap gap-2 mb-3" role="search">
    <input type="search" class="form-control" style="max-width: 20rem" name="q" value="<?= esc($filters['q'], 'attr') ?>" maxlength="100" placeholder="<?= esc(lang('Catalog.search'), 'attr') ?>" aria-label="<?= esc(lang('Catalog.search'), 'attr') ?>">
    <select class="form-select w-auto" name="status" aria-label="<?= esc(lang('Passports.status'), 'attr') ?>">
        <option value=""><?= esc(lang('Passports.all_statuses')) ?></option>
        <?php foreach ($statuses as $value => $text): ?>
            <option value="<?= $value ?>"<?= $filters['status'] === $value ? ' selected' : '' ?>><?= esc($text) ?></option>
        <?php endforeach ?>
    </select>
    <button class="btn btn-outline-secondary"><?= esc(lang('Catalog.search')) ?></button>
</form>
<form method="get" action="<?= $url ?>/sheet" target="_blank" class="row g-3 align-items-start">
    <input type="hidden" name="q" value="<?= esc($filters['q'], 'attr') ?>">
    <input type="hidden" name="status" value="<?= esc($filters['status'], 'attr') ?>">
    <div class="col-lg-8">
        <section class="card ah-card w-100">
            <div class="table-responsive">
                <table class="table mb-0 align-middle">
                    <thead>
                        <tr>
                            <th scope="col" style="width: 3rem"><input type="checkbox" class="form-check-input" data-select-all aria-label="<?= esc(lang('Passports.select_page'), 'attr') ?>"></th>
                            <th scope="col"><?= esc(lang('Passports.passports')) ?></th>
                            <th scope="col"><?= esc(lang('Passports.status')) ?></th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($passports as $passport): ?>
                            <tr>
                                <td><input type="checkbox" class="form-check-input" name="ids[]" value="<?= (int) $passport['id'] ?>" id="passport-<?= (int) $passport['id'] ?>"></td>
                                <td><label for="passport-<?= (int) $passport['id'] ?>"><?= esc($passport['name']) ?></label></td>
                                <td><?= esc($statuses[$passport['status']] ?? $passport['status']) ?></td>
                            </tr>
                        <?php endforeach ?>
                        <?php if (!$passports): ?>
                            <tr><td colspan="3" class="text-center ah-muted py-4"><?= esc(lang('Catalog.empty')) ?></td></tr>
                        <?php endif ?>
                    </tbody>
                </table>
            </div>
            <?= view('layouts/partials/pager', ['pager' => $pager], ['saveData' => false]) ?>
        </section>
    </div>
    <div class="col-lg-4">
        <section class="card ah-card w-100">
            <div class="card-body d-flex flex-column gap-3">
                <label class="ah-field w-100">
                    <span><?= esc(lang('Passports.label_format')) ?></span>
                    <select class="form-select" name="format">
                        <?php foreach ($formats as $id => $name): ?><option value="<?= esc((string) $id, 'attr') ?>"><?= esc($name) ?></option><?php endforeach ?>
                    </select>
                </label>
                <div class="row g-2">
                    <div class="col-6">
                        <label class="ah-field w-100"><span><?= esc(lang('Passports.copies')) ?></span><input type="number" class="form-control" name="copies" value="1" min="1" max="2000"></label>
                    </div>
                    <div class="col-6">
                        <label class="ah-field w-100"><span><?= esc(lang('Passports.skip')) ?></span><input type="number" class="form-control" name="skip" value="0" min="0" max="200"></label>
                    </div>
                </div>
                <p class="small ah-muted mb-0"><?= esc(lang('Passports.skip_help')) ?></p>
                <label class="form-check mb-0">
                    <input type="checkbox" class="form-check-input" name="all" value="1">
                    <span class="form-check-label"><?= esc(lang('Passports.print_all', [$limit])) ?></span>
                </label>
                <button class="btn btn-primary"><i class="bi bi-printer" aria-hidden="true"></i> <?= esc(lang('Passports.see_labels')) ?></button>
                <a href="<?= $url ?>"><?= esc(lang('Passports.own_formats')) ?></a>
            </div>
        </section>
    </div>
</form>
<?= $this->endSection() ?>
<?= $this->section('scripts') ?>
<script>
    document.querySelector('[data-select-all]')?.addEventListener('change', event => {
        document.querySelectorAll('input[name="ids[]"]').forEach(box => { box.checked = event.target.checked; });
    });
</script>
<?= $this->endSection() ?>
