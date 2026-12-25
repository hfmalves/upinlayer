<?php
$base = service('domains')->base();
$target = implode(', ', service('domains')->targets());
?>
<section class="card ah-card" id="domains">
    <div class="card-header ah-card-heading">
        <div>
            <h2><?= esc(lang('Domains.title')) ?></h2>
            <p class="small ah-muted mb-0"><?= esc(lang('Domains.help')) ?></p>
        </div>
    </div>
    <div class="card-body ah-stack">
        <?php if ($domains): ?>
            <div class="table-responsive">
                <table class="table table-sm align-middle ah-table mb-0">
                    <tbody>
                        <?php foreach ($domains as $domain): ?>
                            <?php
                            $state = match (true) {
                                !$domain['in_plan'] => 'not_in_plan_short',
                                $domain['usable'] => 'ready',
                                (bool) $domain['is_verified'] => 'off',
                                default => 'pending',
                            };
                            $action = $url . '/domains/' . (int) $domain['id'];
                            ?>
                            <tr>
                                <td>
                                    <strong class="text-break"><?= esc($domain['domain']) ?></strong>
                                    <small class="d-block ah-muted"><?= esc(lang('Domains.' . $domain['type'])) ?></small>
                                </td>
                                <td>
                                    <span class="badge rounded-pill ah-tag ah-tag-<?= $state === 'ready' ? 'success' : 'warning' ?>"><?= esc(lang('Domains.' . $state)) ?></span>
                                    <?php if ($domain['is_primary']): ?>
                                        <span class="badge rounded-pill ah-tag ah-tag-primary"><?= esc(lang('Domains.primary')) ?></span>
                                    <?php endif ?>
                                </td>
                                <td class="text-end text-nowrap">
                                    <?php if ($state === 'pending'): ?>
                                        <form class="d-inline" method="post" action="<?= $action ?>/verify">
                                            <?= csrf_field() ?>
                                            <button class="btn btn-outline-primary"><?= esc(lang('Domains.verify')) ?></button>
                                        </form>
                                    <?php elseif ($state === 'ready' && !$domain['is_primary']): ?>
                                        <form class="d-inline" method="post" action="<?= $action ?>/primary">
                                            <?= csrf_field() ?>
                                            <button class="btn btn-outline-secondary"><?= esc(lang('Domains.make_primary')) ?></button>
                                        </form>
                                    <?php endif ?>
                                    <button
                                        type="button"
                                        class="btn btn-outline-danger"
                                        data-bs-toggle="modal"
                                        data-bs-target="#domain-delete-<?= (int) $domain['id'] ?>"
                                        aria-label="<?= esc(lang('Domains.remove') . ' ' . $domain['domain'], 'attr') ?>"
                                    >
                                        <i class="bi bi-trash" aria-hidden="true"></i>
                                    </button>
                                </td>
                            </tr>
                            <?php if ($state === 'pending'): ?>
                                <tr>
                                    <td colspan="3" class="small ah-muted"><?= esc(lang('Domains.instructions', [$domain['domain'], $target])) ?></td>
                                </tr>
                            <?php endif ?>
                        <?php endforeach ?>
                    </tbody>
                </table>
            </div>
        <?php endif ?>
        <form method="post" action="<?= $url ?>/domains" novalidate>
            <?= csrf_field() ?>
            <label class="ah-field">
                <span><?= esc(lang('Domains.new')) ?></span>
                <span class="d-flex gap-2" data-field-row>
                    <input
                        class="form-control"
                        name="domain"
                        maxlength="253"
                        placeholder="<?= esc($base === '' ? 'gestao.cliente.pt' : 'cliente.' . $base, 'attr') ?>"
                        value="<?= esc(session('form')['domain'] ?? '', 'attr') ?>"
                        aria-required="true"
                    >
                    <button class="btn btn-primary text-nowrap">
                        <i class="bi bi-plus-lg" aria-hidden="true"></i> <?= esc(lang('Domains.add')) ?>
                    </button>
                </span>
            </label>
        </form>
        <?php if ($base === ''): ?>
            <p class="small ah-muted mb-0"><?= esc(lang('Domains.no_base')) ?></p>
        <?php endif ?>
    </div>
</section>
