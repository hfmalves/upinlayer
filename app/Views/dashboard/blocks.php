<?php /** Numbers and cards, also used in the page of the supplier (see App\Modules\DashboardPart). @var array $kpis @var array $cards */ ?>
<?php if ($kpis): ?>
    <div class="dash-kpis">
        <?php foreach ($kpis as $kpi): ?>
            <article class="ah-metric-card ah-metric-card-inset dash-link ah-dashboard-<?= $kpi['tone'] ?>">
                <span class="ah-metric-card-mark" aria-hidden="true"><i class="bi <?= $kpi['icon'] ?>"></i></span>
                <div class="ah-metric-card-copy">
                    <div class="ah-metric-card-label">
                        <?php if (isset($kpi['url'])): ?>
                            <a class="stretched-link" href="<?= esc($kpi['url'], 'attr') ?>"><?= esc($kpi['label']) ?></a>
                        <?php else: ?>
                            <?= esc($kpi['label']) ?>
                        <?php endif ?>
                    </div>
                    <strong class="ah-metric-card-number"><?= esc(is_int($kpi['value']) ? number_format($kpi['value'], 0, '', ' ') : $kpi['value']) ?></strong>
                    <?php if (($kpi['note'] ?? '') !== ''): ?>
                        <p class="ah-metric-card-detail"><?= esc($kpi['note']) ?></p>
                    <?php endif ?>
                </div>
            </article>
        <?php endforeach ?>
    </div>
<?php endif ?>
<?php if ($cards): ?>
    <div class="dash-grid">
        <?php foreach ($cards as $card): ?>
            <section class="card ah-card dash-w-<?= (int) $card['size'] ?>">
                <div class="card-header ah-card-heading">
                    <div>
                        <h2><?= esc($card['title']) ?></h2>
                        <?php if (($card['help'] ?? '') !== ''): ?>
                            <p><?= esc($card['help']) ?></p>
                        <?php endif ?>
                    </div>
                    <?php if (isset($card['url'])): ?>
                        <a class="btn btn-sm btn-link" href="<?= esc($card['url'], 'attr') ?>"><?= esc(lang('Dashboard.see_all')) ?></a>
                    <?php endif ?>
                </div>
                <div class="card-body"><?= view('dashboard/cards/' . $card['type'], ['card' => $card], ['saveData' => false]) ?></div>
            </section>
        <?php endforeach ?>
    </div>
<?php endif ?>
