<?= $this->extend('layouts/platform') ?>
<?= $this->section('content') ?>
<?php
$id = (int) ($entry['id'] ?? 0);
$companyUrl = site_url('admin/companies/' . (int) $company['id']);
$url = $companyUrl . '/billing';
$values = array_merge($entry, session('form') ?: []);
$input = static function (string $name, string $label, string $type = 'text', array $attributes = []) use ($values): string {
    $value = (string) ($values[$name] ?? '');
    if ($type === 'date') {
        $value = substr($value, 0, 10);
    }
    $required = in_array('required', $attributes, true);
    $extra = '';
    foreach ($attributes as $key => $attribute) {
        $extra .= $attribute === 'required' ? ' aria-required="true"' : ' ' . $key . '="' . esc((string) $attribute, 'attr') . '"';
    }

    return '<label class="ah-field"><span>' . esc(lang('Billing.' . $label)) . ($required ? ' <span class="text-danger" aria-hidden="true">*</span>' : '') . '</span><input class="form-control" type="' . $type . '" name="' . $name . '" value="' . esc($value, 'attr') . '"' . $extra . '></label>';
};
?>
<div class="ah-page-heading mb-2">
    <h1 class="mt-0"><?= esc($title) ?></h1>
    <nav class="ah-page-section ms-auto" aria-label="Breadcrumb">
        <ol>
            <li><a href="<?= $companyUrl ?>"><?= esc($company['name']) ?></a></li>
            <li><a href="<?= $url ?>"><?= esc(lang('Billing.invoices')) ?></a></li>
            <li aria-current="page"><?= esc($title) ?></li>
        </ol>
    </nav>
</div>
<form
    class="row g-3 align-items-start"
    method="post"
    action="<?= $url . ($id ? '/' . $id : '') ?>"
    enctype="multipart/form-data"
    data-invoice-form
    novalidate
>
    <?= csrf_field() ?>
    <div class="col-lg-8">
        <div class="ah-stack">
            <section class="card ah-card">
                <div class="card-header ah-card-heading">
                    <div>
                        <h2><?= esc(lang('Billing.invoice_details')) ?></h2>
                        <p class="small ah-muted mb-0"><?= esc(lang('Billing.register_help')) ?></p>
                    </div>
                </div>
                <div class="card-body">
                    <div class="row g-3">
                        <div class="col-md-6">
                            <?= $input('invoice_number', 'invoice_number', 'text', ['maxlength' => 100, 'required']) ?>
                        </div>
                        <div class="col-md-6">
                            <label class="ah-field">
                                <span><?= esc(lang('Billing.plan')) ?> <span class="text-danger" aria-hidden="true">*</span></span>
                                <select class="form-select" name="plan_id" aria-required="true">
                                    <?php foreach ($plans as $plan): ?>
                                        <option
                                            value="<?= (int) $plan['id'] ?>"
                                            data-currency="<?= esc($plan['currency'], 'attr') ?>"<?= (int) $values['plan_id'] === (int) $plan['id'] ? ' selected' : '' ?>
                                        >
                                            <?= esc($plan['name']) ?>
                                        </option>
                                    <?php endforeach ?>
                                </select>
                            </label>
                        </div>
                        <div class="col-md-6"><?= $input('billed_at', 'billed_on', 'date', ['required']) ?></div>
                        <div class="col-md-6"><?= $input('due_at', 'due_at', 'date') ?></div>
                        <div class="col-md-6"><?= $input('service_start', 'service_start', 'date') ?></div>
                        <div class="col-md-6"><?= $input('service_end', 'service_end', 'date') ?></div>
                        <div class="col-md-6">
                            <?= $input('subtotal', 'subtotal', 'number', ['min' => 0, 'max' => 999999999, 'step' => '0.01', 'required']) ?>
                        </div>
                        <div class="col-md-6">
                            <?= $input('tax_rate', 'tax_rate', 'number', ['min' => 0, 'max' => 100, 'step' => '0.01', 'required']) ?>
                        </div>
                    </div>
                </div>
            </section>
            <section class="card ah-card">
                <div class="card-header ah-card-heading">
                    <div>
                        <h2><?= esc(lang('Billing.customer_details')) ?></h2>
                    </div>
                </div>
                <div class="card-body">
                    <div class="row g-3">
                        <div class="col-md-8">
                            <?= $input('customer_name', 'organization', 'text', ['maxlength' => 150, 'required']) ?>
                        </div>
                        <div class="col-md-4">
                            <?= $input('customer_tax_number', 'customer_tax_number', 'text', ['maxlength' => 30]) ?>
                        </div>
                        <div class="col-12">
                            <?= $input('customer_address', 'billing_address', 'text', ['maxlength' => 500]) ?>
                        </div>
                    </div>
                </div>
            </section>
            <section class="card ah-card">
                <div class="card-header ah-card-heading">
                    <div>
                        <h2><?= esc(lang('Billing.payment')) ?></h2>
                    </div>
                </div>
                <div class="card-body">
                    <div class="row g-3">
                        <div class="col-md-4">
                            <label class="ah-field">
                                <span><?= esc(lang('Billing.status')) ?></span>
                                <select class="form-select" name="status">
                                    <?php foreach (['unpaid', 'paid'] as $status): ?>
                                        <option
                                            value="<?= $status ?>"<?= $values['status'] === $status ? ' selected' : '' ?>
                                        >
                                            <?= esc(lang('Billing.' . $status)) ?>
                                        </option>
                                    <?php endforeach ?>
                                </select>
                            </label>
                        </div>
                        <div class="col-md-4"><?= $input('paid_at', 'paid_at', 'date') ?></div>
                        <div class="col-md-4">
                            <?= $input('receipt_number', 'receipt_number', 'text', ['maxlength' => 100]) ?>
                        </div>
                        <div class="col-md-4">
                            <label class="ah-field">
                                <span><?= esc(lang('Billing.payment_method')) ?></span>
                                <select class="form-select" name="payment_method">
                                    <option value="">—</option>
                                    <?php foreach ($methods as $method): ?>
                                        <option
                                            value="<?= $method ?>"<?= $values['payment_method'] === $method ? ' selected' : '' ?>
                                        >
                                            <?= esc(lang('Billing.' . $method)) ?>
                                        </option>
                                    <?php endforeach ?>
                                </select>
                            </label>
                        </div>
                        <div class="col-md-4">
                            <?= $input('payment_entity', 'payment_entity', 'text', ['maxlength' => 30]) ?>
                        </div>
                        <div class="col-md-4">
                            <?= $input('payment_reference', 'payment_reference', 'text', ['maxlength' => 100]) ?>
                        </div>
                        <div class="col-12"><?= $input('payment_iban', 'payment_iban', 'text', ['maxlength' => 42]) ?></div>
                    </div>
                </div>
            </section>
        </div>
    </div>
    <div class="col-lg-4">
        <div class="ah-stack">
            <section class="card ah-card">
                <div class="card-body">
                    <div class="d-flex justify-content-between align-items-center mb-1">
                        <span class="ah-muted"><?= esc(lang('Billing.total')) ?></span>
                        <strong class="fs-4" data-invoice-total>—</strong>
                    </div>
                    <p class="small ah-muted"><?= esc(lang('Billing.total_help')) ?></p>
                    <?php if (!$id): ?>
                        <div class="mb-3">
                            <label class="form-check form-switch mb-1">
                                <input
                                    type="checkbox"
                                    class="form-check-input"
                                    role="switch"
                                    name="notify"
                                    value="1"
                                    checked
                                >
                                <span class="form-check-label"><?= esc(lang('Billing.notify')) ?></span>
                            </label>
                            <p class="small ah-muted mb-0"><?= esc(lang('Billing.notify_help')) ?></p>
                        </div>
                    <?php endif ?>
                    <button class="btn btn-primary w-100">
                        <i class="bi bi-check2" aria-hidden="true"></i> <?= esc(lang('Billing.save')) ?>
                    </button>
                    <?php if ($id): ?>
                        <button
                            type="button"
                            class="btn btn-outline-danger w-100 mt-2"
                            data-bs-toggle="modal"
                            data-bs-target="#invoice-delete-modal"
                        >
                            <i class="bi bi-trash" aria-hidden="true"></i> <?= esc(lang('Billing.delete_invoice')) ?>
                        </button>
                    <?php endif ?>
                </div>
            </section>
            <section class="card ah-card">
                <div class="card-header ah-card-heading">
                    <div>
                        <h2><?= esc(lang('Billing.documents')) ?></h2>
                        <p class="small ah-muted mb-0"><?= esc(lang('Billing.pdf_help')) ?></p>
                    </div>
                </div>
                <div class="card-body ah-stack">
                    <?php foreach (['invoice' => 'invoice', 'receipt' => 'receipt_document'] as $kind => $label): ?>
                        <div>
                            <label class="ah-field">
                                <span><?= esc(lang('Billing.' . $label)) ?> (PDF)</span>
                                <input
                                    type="file"
                                    class="form-control"
                                    name="<?= $kind ?>_pdf"
                                    accept="application/pdf"
                                >
                            </label>
                            <?php if (!empty($entry[$kind . '_file'])): ?>
                                <a
                                    class="btn btn-outline-secondary w-100 mt-2"
                                    href="<?= $url . '/' . $id . '/' . $kind ?>"
                                ><i class="bi bi-download" aria-hidden="true"></i> <?= esc(lang('Billing.current_pdf')) ?></a>
                            <?php endif ?>
                        </div>
                    <?php endforeach ?>
                </div>
            </section>
        </div>
    </div>
</form>
<?php if ($id): ?>
    <div
        class="modal fade"
        id="invoice-delete-modal"
        tabindex="-1"
        aria-labelledby="invoice-delete-title"
        aria-hidden="true"
    >
        <div class="modal-dialog modal-dialog-centered">
            <form class="modal-content" method="post" action="<?= $url . '/' . $id ?>/delete">
                <?= csrf_field() ?>
                <div class="modal-header">
                    <h2 class="modal-title fs-5" id="invoice-delete-title"><?= esc(lang('Billing.delete_invoice')) ?></h2>
                    <button
                        type="button"
                        class="btn-close"
                        data-bs-dismiss="modal"
                        aria-label="<?= esc(lang('Billing.cancel'), 'attr') ?>"
                    >
                    </button>
                </div>
                <div class="modal-body">
                    <p class="fw-semibold text-break mb-1"><?= esc(($entry['invoice_number'] ?? '') ?: '#' . $id) ?></p>
                    <p class="mb-0"><?= esc(lang('Billing.delete_help')) ?></p>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">
                        <?= esc(lang('Billing.cancel')) ?>
                    </button>
                    <button class="btn btn-danger"><?= esc(lang('Billing.delete_invoice')) ?></button>
                </div>
            </form>
        </div>
    </div>
<?php endif ?>
<?= $this->endSection() ?>
<?= $this->section('scripts') ?>
<script src="<?= base_url('assets/base/js/invoice-form.js') ?>?v=1"></script>
<?= $this->endSection() ?>
