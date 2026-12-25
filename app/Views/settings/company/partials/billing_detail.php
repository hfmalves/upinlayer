<?php
/** @var array $entry @var callable $money @var callable $date @var string $documentsUrl */
$id = (int) $entry['id'];
$or = static fn($value): string => trim((string) ($value ?? '')) !== '' ? (string) $value : '—';
$number = $or($entry['invoice_number'] ?? null) !== '—' ? $entry['invoice_number'] : lang('Billing.record') . ' #' . $id;
$paid = $entry['status'] === 'paid';
$method = $entry['payment_method'] ?? '';
$methodLabel = in_array($method, ['bank_transfer', 'multibanco', 'card', 'mbway'], true) ? lang('Billing.' . $method) : $or($method);
$period = !empty($entry['service_start']) && !empty($entry['service_end']) ? $date($entry['service_start']) . ' – ' . $date($entry['service_end']) : '—';
$taxLabel = lang('Billing.tax') . (($entry['tax_rate'] ?? null) !== null ? ' (' . rtrim(rtrim(number_format((float) $entry['tax_rate'], 2, '.', ''), '0'), '.') . '%)' : '');
$sections = [
    'customer_details' => ['bi-building', ['organization' => $or($entry['customer_name'] ?? null), 'customer_tax_number' => $or($entry['customer_tax_number'] ?? null), 'billing_address' => $or($entry['customer_address'] ?? null)]],
    'invoice_details' => ['bi-calendar3', ['billed_on' => $date($entry['billed_at']), 'due_at' => $date($entry['due_at'] ?? null), 'service_period' => $period]],
];
$payment = ['payment_method' => $methodLabel, 'payment_reference' => $or($entry['payment_reference'] ?? null), 'payment_entity' => $or($entry['payment_entity'] ?? null),
    'payment_iban' => $or($entry['payment_iban'] ?? null), 'paid_at' => $date($entry['paid_at'] ?? null), 'receipt_number' => $or($entry['receipt_number'] ?? null)];
?>
<div
    class="modal fade"
    id="payment-detail-<?= $id ?>"
    tabindex="-1"
    aria-labelledby="payment-detail-title-<?= $id ?>"
    aria-hidden="true"
>
    <div class="modal-dialog modal-lg modal-dialog-centered modal-dialog-scrollable">
        <div class="modal-content">
            <div class="modal-header">
                <h2 class="modal-title fs-5" id="payment-detail-title-<?= $id ?>">
                    <i class="bi bi-receipt text-primary me-2" aria-hidden="true"></i><?= esc(lang('Billing.billing_payment_details')) ?>
                </h2>
                <button
                    type="button"
                    class="btn-close"
                    data-bs-dismiss="modal"
                    aria-label="<?= esc(lang('Shell.close'), 'attr') ?>"
                >
                </button>
            </div>
            <div class="modal-body">
                <div class="ah-stack ah-invoice-sheet">
                    <div class="ah-invoice-banner">
                        <div>
                            <small class="ah-muted"><?= esc(lang('Billing.invoice')) ?></small>
                            <h3 class="fs-4 text-break"><?= esc($number) ?></h3>
                            <span class="badge rounded-pill ah-tag ah-tag-<?= $paid ? 'success' : 'warning' ?> mt-2"><?= esc(lang('Billing.' . $entry['status'])) ?></span>
                        </div>
                        <div class="text-sm-end">
                            <small class="ah-muted"><?= esc(lang('Billing.total')) ?></small><strong class="d-block fs-3"><?= esc($money($entry['amount'], $entry['currency'])) ?></strong><small class="ah-muted"><?= esc(lang('Billing.' . ($paid ? 'paid_at' : 'due_at'))) ?>: <?= esc($date($paid ? ($entry['paid_at'] ?? null) : ($entry['due_at'] ?? null))) ?></small>
                        </div>
                    </div>
                    <div class="row g-3">
                        <?php foreach ($sections as $title => [$icon, $values]): ?>
                            <section class="col-md-6">
                                <div class="border rounded-3 p-3 h-100">
                                    <h3 class="h6 mb-3">
                                        <i class="bi <?= $icon ?> text-primary me-2" aria-hidden="true"></i><?= esc(lang('Billing.' . $title)) ?>
                                    </h3>
                                    <dl class="row small mb-0">
                                        <?php foreach ($values as $label => $value): ?>
                                            <dt class="col-5 fw-normal ah-muted mb-2">
                                                <?= esc(lang('Billing.' . $label)) ?>
                                            </dt>
                                            <dd class="col-7 fw-semibold text-end text-break mb-2">
                                                <?= esc($value) ?>
                                            </dd>
                                        <?php endforeach ?>
                                    </dl>
                                </div>
                            </section>
                        <?php endforeach ?>
                    </div>
                    <div class="table-responsive overflow-y-hidden">
                        <table class="table align-middle ah-table w-100 mb-0">
                            <thead>
                                <tr>
                                    <th scope="col"><?= esc(lang('Billing.description')) ?></th>
                                    <th scope="col" class="text-end"><?= esc(lang('Billing.subtotal')) ?></th>
                                </tr>
                            </thead>
                            <tbody>
                                <tr>
                                    <td>
                                        <strong class="d-block"><?= esc(lang('Billing.plan')) ?> <?= esc($entry['plan_name']) ?></strong><small class="ah-muted"><?= esc($period) ?></small>
                                    </td>
                                    <td class="text-end text-nowrap">
                                        <?= esc($money($entry['subtotal'] ?? null, $entry['currency'])) ?>
                                    </td>
                                </tr>
                            </tbody>
                            <tfoot>
                                <tr>
                                    <td class="text-end ah-muted"><?= esc($taxLabel) ?></td>
                                    <td class="text-end text-nowrap">
                                        <?= esc($money($entry['tax_amount'] ?? null, $entry['currency'])) ?>
                                    </td>
                                </tr>
                                <tr>
                                    <td class="text-end"><strong><?= esc(lang('Billing.total')) ?></strong></td>
                                    <td class="text-end text-nowrap">
                                        <strong class="fs-5"><?= esc($money($entry['amount'], $entry['currency'])) ?></strong>
                                    </td>
                                </tr>
                            </tfoot>
                        </table>
                    </div>
                    <section class="border rounded-3 p-3">
                        <h3 class="h6 mb-3">
                            <i class="bi bi-credit-card text-primary me-2" aria-hidden="true"></i><?= esc(lang('Billing.payment')) ?>
                        </h3>
                        <dl class="row g-3 small mb-0">
                            <?php foreach ($payment as $label => $value): ?>
                                <div class="col-6 col-md-4">
                                    <dt class="fw-normal ah-muted"><?= esc(lang('Billing.' . $label)) ?></dt>
                                    <dd class="fw-semibold text-break mb-0"><?= esc($value) ?></dd>
                                </div>
                            <?php endforeach ?>
                        </dl>
                    </section>
                </div>
            </div>
            <div class="modal-footer">
                <?php foreach (['invoice' => 'invoice', 'receipt' => 'receipt_document'] as $kind => $label): ?>
                    <?php if (!empty($entry[$kind . '_file'])): ?>
                        <a
                            class="btn btn-outline-secondary"
                            href="<?= $documentsUrl . '/' . $id . '/' . $kind ?>"
                        ><i class="bi bi-download" aria-hidden="true"></i> <?= esc(lang('Billing.' . $label)) ?></a>
                    <?php else: ?>
                        <button type="button" class="btn btn-outline-secondary" disabled>
                            <i class="bi bi-download" aria-hidden="true"></i> <?= esc(lang('Billing.' . $label)) ?>
                        </button>
                    <?php endif ?>
                <?php endforeach ?>
                <button type="button" class="btn btn-primary" data-bs-dismiss="modal">
                    <?= esc(lang('Shell.close')) ?>
                </button>
            </div>
        </div>
    </div>
</div>
