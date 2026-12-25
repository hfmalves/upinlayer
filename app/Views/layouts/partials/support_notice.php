<?php
/** Shown on every page while the platform is inside the account of a company. */
$support = session('support');
if (!$support) {
    return;
}
?>
<div class="alert alert-info d-flex flex-wrap align-items-center gap-2 py-2" role="status">
    <i class="bi bi-headset" aria-hidden="true"></i>
    <span class="flex-grow-1"><?= esc(lang('Support.notice', [$support['company'], date('H:i', $support['expires'])])) ?></span>
    <a class="btn btn-sm btn-outline-secondary text-nowrap" href="<?= site_url('logout') ?>">
        <i class="bi bi-box-arrow-left" aria-hidden="true"></i> <?= esc(lang('Support.leave')) ?>
    </a>
</div>
