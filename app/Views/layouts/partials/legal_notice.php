<?php
/** Asks the owner to accept the published texts. Work never stops because of it. */
$documents = new \App\Services\Legal\LegalDocuments();
$pending = \App\Services\Legal\LegalDocuments::current() === [] || !current_tenant_id() ? [] : $documents->pending();
if ($pending === [] || !$documents->isOwner((int) current_tenant_id(), (int) (auth_user()['id'] ?? 0))) {
    return;
}
?>
<div class="alert alert-info d-flex flex-wrap align-items-center gap-2 py-2" role="status">
    <i class="bi bi-file-earmark-text" aria-hidden="true"></i>
    <span class="flex-grow-1"><?= esc(lang('Legal.please_accept')) ?></span>
    <?php foreach ($pending as $type): ?>
        <a class="alert-link" href="<?= site_url('legal/' . $type) ?>"><?= esc(lang('Legal.' . $type)) ?></a>
    <?php endforeach ?>
</div>
