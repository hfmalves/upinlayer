<?php
/** Notice about the end of the plan. While it is only ending, just those who see the plan are told. */
$status = $vanillaPlan;
if ($status === null || $status->state === 'active' || ($status->state === 'ending' && !auth_can('settings.company.view'))) {
    return;
}
$dates = [platform_date($status->endDate), platform_date($status->readOnlyDate)];
?>
<div class="alert alert-<?= $status->state === 'read_only' ? 'danger' : 'warning' ?> d-flex align-items-center gap-2 py-2" role="status">
    <i class="bi bi-<?= $status->state === 'read_only' ? 'lock' : 'clock-history' ?>" aria-hidden="true"></i>
    <span class="flex-grow-1"><?= esc(lang('Plan.' . $status->state, $dates)) ?></span>
    <?php if (auth_can('settings.company.view')): ?>
        <a class="alert-link text-nowrap" href="<?= site_url('settings/company/plan') ?>">
            <?= esc(lang('Plan.see_plan')) ?>
        </a>
    <?php endif ?>
</div>
