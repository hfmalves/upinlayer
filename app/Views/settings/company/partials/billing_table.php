<?php
/**
 * Invoices of a company, for its users and for the platform.
 * @var array $entries
 * @var string $documentsUrl Start of the address of the PDF files
 * @var string|null $manageUrl Only in the platform, which can register and change invoices
 * @var string|null $description
 */
$manageUrl ??= null;
$description ??= lang('Billing.history_description');
$table = lang('Admin/UserAdmin.ui');
$billingLocale = service('request')->getLocale();
$planNames = array_unique(array_column($entries, 'plan_name'));
sort($planNames);
$billingMoney = static fn($value, $currency): string => $value === null ? '—' : number_format((float) $value, 2, $billingLocale === 'en' ? '.' : ',', $billingLocale === 'en' ? ',' : '.') . ' ' . $currency;
$billingDate = static fn($value): string => $value ? date(['en' => 'm/d/Y', 'ch' => 'Y/m/d'][$billingLocale] ?? 'd/m/Y', strtotime($value)) : '—';
$billingColumns = ['number' => 'invoice_number', 'date' => 'billed_on', 'due' => 'due_at', 'plan' => 'plan', 'total' => 'total', 'status' => 'status', 'paid' => 'paid_at'];
$billingDocuments = ['invoice' => 'invoice', 'receipt' => 'receipt_document'];
?>
<section
    class="card ah-card ah-data-panel ah-data-showcase w-100"
    id="billing-history"
    data-locale="<?= esc($billingLocale === 'ch' ? 'zh-CN' : $billingLocale, 'attr') ?>"
    data-results-label="<?= esc($table['results'], 'attr') ?>"
>
    <header class="card-header ah-card-heading py-2 px-3 align-items-center">
        <div>
            <h2 class="h5 mb-1"><?= esc(lang('Billing.billing_history')) ?></h2>
            <p class="small mb-0 ah-muted"><?= esc($description) ?></p>
        </div>
        <div class="ah-actions gap-2 align-items-center">
            <button
                type="button"
                class="btn btn-sm btn-outline-secondary"
                data-billing-refresh
                aria-label="<?= esc($table['refresh'], 'attr') ?>"
            >
                <i class="bi bi-arrow-clockwise" aria-hidden="true"></i>
            </button>
            <button type="button" class="btn btn-sm btn-outline-secondary" data-billing-export>
                <i class="bi bi-download" aria-hidden="true"></i> <?= esc($table['export']) ?>
            </button>
            <?php if ($manageUrl !== null): ?>
                <a class="btn btn-sm btn-primary" href="<?= $manageUrl ?>/new">
                    <i class="bi bi-plus-lg" aria-hidden="true"></i> <?= esc(lang('Billing.new_invoice')) ?>
                </a>
            <?php endif ?>
        </div>
    </header>
    <div class="card-body p-2">
        <div class="dt-container w-100">
            <div class="row align-items-center gx-2 gy-0 mx-0 mt-0">
                <div class="col-12 col-md-6">
                    <div class="dt-search">
                        <label for="billing-search"><?= esc($table['search']) ?></label>
                        <input
                            id="billing-search"
                            type="search"
                            class="form-control form-control-sm py-1 px-2 w-auto"
                            data-billing-search
                            placeholder="<?= esc($table['search'], 'attr') ?>"
                        >
                    </div>
                </div>
                <div class="col-12 col-md-6 text-md-end">
                    <button type="button" class="btn btn-sm btn-outline-secondary" data-billing-clear>
                        <i class="bi bi-eraser" aria-hidden="true"></i> <?= esc($table['clear_filters']) ?>
                    </button>
                </div>
            </div>
            <div class="table-responsive overflow-y-hidden w-100">
                <table class="table table-sm table-hover align-middle ah-table ah-interactive-table w-100 mb-0">
                    <caption class="visually-hidden"><?= esc(lang('Billing.billing_history')) ?></caption>
                    <thead>
                        <tr>
                            <?php foreach ($billingColumns as $field => $label): ?>
                                <th
                                    scope="col"
                                    data-sort-column="<?= esc($field, 'attr') ?>"
                                    aria-sort="<?= $field === 'date' ? 'descending' : 'none' ?>"
                                >
                                    <button
                                        type="button"
                                        class="btn btn-sm p-0 border-0 rounded-0 text-start w-100 d-flex align-items-center justify-content-between gap-2"
                                        data-billing-sort="<?= esc($field, 'attr') ?>"
                                    >
                                        <?= esc(lang('Billing.' . $label)) ?><i
                                            class="bi <?= $field === 'date' ? 'bi-sort-up' : 'bi-arrow-down-up' ?> opacity-50"
                                            aria-hidden="true"
                                        ></i>
                                    </button>
                                </th>
                            <?php endforeach ?>
                            <?php foreach ($billingDocuments as $label): ?>
                                <th scope="col"><?= esc(lang('Billing.' . $label)) ?></th>
                            <?php endforeach ?>
                            <th scope="col" class="text-end"><?= esc($table['actions']) ?></th>
                        </tr>
                        <tr class="ah-column-filters">
                            <?php foreach ($billingColumns as $field => $label): $name = esc(lang('Billing.' . $label), 'attr'); ?>
                            <?php if (in_array($field, ['date', 'due', 'paid'], true)): ?>
                                <td>
                                    <input
                                        type="date"
                                        class="form-control form-control-sm py-1 px-2"
                                        data-billing-<?= $field ?>
                                        aria-label="<?= $name ?>"
                                    >
                                </td>
                            <?php elseif ($field === 'plan'): ?>
                                <td>
                                    <select
                                        class="form-select form-select-sm py-1 ps-2"
                                        data-billing-plan
                                        aria-label="<?= $name ?>"
                                    >
                                        <option value=""><?= esc($table['all']) ?></option>
                                        <?php foreach ($planNames as $planName): ?>
                                            <option value="<?= esc($planName, 'attr') ?>">
                                                <?= esc($planName) ?>
                                            </option>
                                        <?php endforeach ?>
                                    </select>
                                </td>
                            <?php elseif ($field === 'status'): ?>
                                <td>
                                    <select
                                        class="form-select form-select-sm py-1 ps-2"
                                        data-billing-status
                                        aria-label="<?= $name ?>"
                                    >
                                        <option value=""><?= esc($table['all']) ?></option>
                                        <option value="paid"><?= esc(lang('Billing.paid')) ?></option>
                                        <option value="unpaid"><?= esc(lang('Billing.unpaid')) ?></option>
                                    </select>
                                </td>
                            <?php else: ?>
                                <td>
                                    <input
                                        type="search"
                                        class="form-control form-control-sm py-1 px-2"
                                        data-billing-<?= $field ?>
                                        placeholder="<?= esc($table['filter'], 'attr') ?>"
                                        aria-label="<?= $name ?>"
                                    >
                                </td>
                            <?php endif ?>
                            <?php endforeach ?>
                            <td></td>
                            <td></td>
                            <td></td>
                        </tr>
                    </thead>
                    <tbody data-billing-list aria-live="polite">
                        <?php foreach ($entries as $entry): ?>
                            <tr
                                data-id="<?= (int) $entry['id'] ?>"
                                data-number="<?= esc($entry['invoice_number'] ?? '', 'attr') ?>"
                                data-date="<?= esc($entry['billed_at'], 'attr') ?>"
                                data-due="<?= esc($entry['due_at'] ?? '', 'attr') ?>"
                                data-plan="<?= esc($entry['plan_name'], 'attr') ?>"
                                data-total="<?= esc((float) $entry['amount'], 'attr') ?>"
                                data-status="<?= esc($entry['status'], 'attr') ?>"
                                data-paid="<?= esc(substr((string) ($entry['paid_at'] ?? ''), 0, 10), 'attr') ?>"
                                data-receipt-number="<?= esc($entry['receipt_number'] ?? '', 'attr') ?>"
                            >
                                <td class="text-nowrap py-2">
                                    <strong><?= esc(($entry['invoice_number'] ?? '') ?: '#' . $entry['id']) ?></strong>
                                </td>
                                <td class="text-nowrap py-2"><?= esc($billingDate($entry['billed_at'])) ?></td>
                                <td class="text-nowrap py-2"><?= esc($billingDate($entry['due_at'] ?? null)) ?></td>
                                <td class="py-2"><?= esc($entry['plan_name']) ?></td>
                                <td class="text-nowrap py-2">
                                    <?= esc($billingMoney($entry['amount'], $entry['currency'])) ?>
                                </td>
                                <td class="py-2">
                                    <span
                                        class="badge rounded-pill ah-tag ah-tag-<?= $entry['status'] === 'paid' ? 'success' : 'warning' ?> w-100 text-center justify-content-center"
                                    ><?= esc(lang('Billing.' . $entry['status'])) ?></span>
                                </td>
                                <td class="text-nowrap py-2">
                                    <?= esc($billingDate($entry['paid_at'] ?? null)) ?>
                                </td>
                                <?php foreach ($billingDocuments as $kind => $label): $documentLabel = lang('Billing.' . $label); ?>
                                <td class="py-2">
                                    <?php if (!empty($entry[$kind . '_file'])): ?>
                                        <a
                                            class="btn btn-sm btn-outline-secondary text-nowrap w-100"
                                            href="<?= $documentsUrl . '/' . $entry['id'] . '/' . $kind ?>"
                                            aria-label="<?= esc($documentLabel, 'attr') ?> PDF"
                                        ><i class="bi bi-download" aria-hidden="true"></i> PDF</a>
                                    <?php else: ?>
                                        <span
                                            class="btn btn-sm btn-outline-secondary text-nowrap w-100 disabled"
                                            aria-disabled="true"
                                            title="<?= esc(lang('Billing.unavailable'), 'attr') ?>"
                                        ><i class="bi bi-download" aria-hidden="true"></i> PDF</span>
                                    <?php endif ?>
                                </td>
                            <?php endforeach ?>
                            <td class="py-2">
                                <div class="d-flex justify-content-end gap-1">
                                    <button
                                        type="button"
                                        class="btn btn-sm btn-outline-secondary text-nowrap"
                                        data-bs-toggle="modal"
                                        data-bs-target="#payment-detail-<?= (int) $entry['id'] ?>"
                                        aria-label="<?= esc(lang('Billing.payment_details'), 'attr') ?>"
                                    >
                                        <i class="bi bi-eye" aria-hidden="true"></i> <?= esc(lang('Billing.details')) ?>
                                    </button>
                                    <?php if ($manageUrl !== null): ?>
                                        <a
                                            class="btn btn-sm btn-outline-secondary text-nowrap"
                                            href="<?= $manageUrl . '/' . (int) $entry['id'] ?>"
                                        ><i class="bi bi-pencil-square" aria-hidden="true"></i> <?= esc($table['update']) ?></a>
                                    <?php endif ?>
                                </div>
                            </td>
                        </tr>
                        <?php endforeach ?>
                        <tr
                            data-billing-empty
                            data-no-results="<?= esc(lang('Billing.no_results'), 'attr') ?>"
                            data-no-history="<?= esc(lang('Billing.no_history'), 'attr') ?>"<?= $entries ? ' hidden' : '' ?>
                        >
                            <td colspan="10" class="text-center py-3 ah-muted">
                                <?= esc(lang('Billing.no_history')) ?>
                            </td>
                        </tr>
                    </tbody>
                </table>
            </div>
            <div class="row align-items-center gx-2 gy-0 mx-0 mb-0">
                <div class="col-12 col-lg-7 d-flex flex-wrap align-items-center gap-3">
                    <p class="mb-0 dt-info" data-billing-count aria-live="polite"></p>
                    <label class="dt-length">
                        <?= esc($table['show']) ?>
                        <select class="form-select form-select-sm py-1 ps-2 w-auto" data-billing-size>
                            <option>5</option>
                            <option>10</option>
                            <option>25</option>
                            <option>50</option>
                            <option>100</option>
                        </select>
                        <?= esc($table['entries']) ?>
                    </label>
                </div>
                <nav
                    class="col-12 col-lg-5 d-flex align-items-center justify-content-lg-end gap-2"
                    aria-label="<?= esc($table['results'], 'attr') ?>"
                >
                    <button type="button" class="btn btn-sm btn-outline-secondary" data-billing-prev>
                        <?= esc($table['previous']) ?>
                    </button>
                    <span class="small" data-billing-page></span>
                    <button type="button" class="btn btn-sm btn-outline-secondary" data-billing-next>
                        <?= esc($table['next']) ?>
                    </button>
                </nav>
            </div>
        </div>
    </div>
</section>
<?php foreach ($entries as $entry): ?>
    <?= view('settings/company/partials/billing_detail', ['entry' => $entry, 'money' => $billingMoney, 'date' => $billingDate, 'documentsUrl' => $documentsUrl], ['saveData' => false]) ?>
<?php endforeach ?>
