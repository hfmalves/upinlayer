<?php foreach (\App\Services\Legal\LegalDocuments::current() as $type => $version): ?>
    <a href="<?= site_url('legal/' . $type) ?>"><?= esc(lang('Legal.' . $type)) ?></a>
<?php endforeach ?>
