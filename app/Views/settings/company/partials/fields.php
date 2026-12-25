<?php
/**
 * Details of a company, used by its settings and by the platform so that both have the same fields.
 * @var array $values Values by name of field
 * @var bool $identity Whether the name and the tax number can be changed
 */
use App\Services\Platform\CompanyDetails;

$input = static function (string $name, string $label, int $max, string $type = 'text', bool $locked = false, bool $required = false) use ($values): string {
    return '<label class="ah-field"><span>' . esc($label) . ($required ? ' <span class="text-danger" aria-hidden="true">*</span>' : '') . '</span><input class="form-control" type="' . $type . '"' . ($locked ? ' disabled' : ' name="' . $name . '" maxlength="' . $max . '"') . ' value="' . esc($values[$name] ?? '', 'attr') . '"' . ($required ? ' aria-required="true"' : '') . '></label>';
};
$selects = [
    'language' => [lang('Common.language'), CompanyDetails::LANGUAGES],
    'timezone' => [lang('Admin/Settings.timezone'), array_combine(CompanyDetails::TIMEZONES, CompanyDetails::TIMEZONES)],
    'currency_code' => [lang('Admin/Settings.currency'), array_combine(CompanyDetails::CURRENCIES, CompanyDetails::CURRENCIES)],
];
?>
<section class="card ah-card">
    <div class="card-header ah-card-heading">
        <div>
            <h2><?= esc(lang('Admin/Settings.identification')) ?></h2>
            <p class="small ah-muted mb-0"><?= esc(lang('Admin/Settings.company_description')) ?></p>
        </div>
    </div>
    <div class="card-body">
        <div class="row g-3">
            <div class="col-md-6">
                <?= $input('name', lang('Admin/Settings.company_name'), 150, 'text', !$identity, $identity) ?>
            </div>
            <div class="col-md-6"><?= $input('trade_name', lang('Admin/Settings.trade_name'), 150) ?></div>
            <div class="col-md-6">
                <?= $input('vat_number', lang('Admin/Settings.tax_id'), 30, 'text', !$identity) ?>
            </div>
            <div class="col-md-6"><?= $input('activity_code', lang('Platform.activity_code'), 20) ?></div>
            <div class="col-md-6"><?= $input('email', lang('Common.email'), 150, 'email') ?></div>
            <div class="col-md-6"><?= $input('phone', lang('Common.phone'), 30, 'tel') ?></div>
            <?php if (!$identity): ?>
                <div class="col-12">
                    <small class="ah-muted"><i class="bi bi-lock" aria-hidden="true"></i> <?= esc(lang('Admin/Settings.identity_locked')) ?></small>
                </div>
            <?php endif ?>
        </div>
    </div>
</section>
<section class="card ah-card">
    <div class="card-header ah-card-heading">
        <div>
            <h2><?= esc(lang('Common.address')) ?></h2>
        </div>
    </div>
    <div class="card-body">
        <div class="row g-3">
            <div class="col-12">
                <label class="ah-field">
                    <span><?= esc(lang('Common.address')) ?></span>
                    <textarea class="form-control" name="address" rows="2" maxlength="255"><?= esc($values['address'] ?? '') ?></textarea>
                </label>
            </div>
            <div class="col-md-4"><?= $input('postal_code', lang('Admin/Settings.postal_code'), 20) ?></div>
            <div class="col-md-4"><?= $input('city', lang('Admin/Settings.city'), 100) ?></div>
            <div class="col-md-4"><?= $input('country', lang('Admin/Settings.country'), 100) ?></div>
        </div>
    </div>
</section>
<section class="card ah-card">
    <div class="card-header ah-card-heading">
        <div>
            <h2><?= esc(lang('Admin/Settings.regionalization')) ?></h2>
        </div>
    </div>
    <div class="card-body">
        <div class="row g-3">
            <?php foreach ($selects as $name => [$label, $options]): ?>
                <div class="col-md-4">
                    <label class="ah-field">
                        <span><?= esc($label) ?></span>
                        <select class="form-select" name="<?= $name ?>">
                            <?php foreach ($options as $option => $text): ?>
                                <option
                                    value="<?= esc($option, 'attr') ?>"<?= $values[$name] === $option ? ' selected' : '' ?>
                                >
                                    <?= esc($text) ?>
                                </option>
                            <?php endforeach ?>
                        </select>
                    </label>
                </div>
            <?php endforeach ?>
        </div>
    </div>
</section>
