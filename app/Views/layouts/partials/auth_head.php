<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<base href="<?= base_url() ?>">
<title><?= esc($title ?? lang('auth.sign_in_title')) ?> · <?= esc(sign_in_brand()['name']) ?></title>
<link rel="icon" href="<?= base_url(brand()->favicon) ?>">
<link id="bootstrap-theme" rel="stylesheet" href="<?= base_url('vendor/bootstrap/dist/css/bootstrap.min.css') ?>">
<?= $this->include('layouts/partials/appearance') ?>
<link rel="stylesheet" href="<?= base_url('vendor/bootstrap-icons/font/bootstrap-icons.min.css') ?>">
<link rel="stylesheet" href="<?= base_url('vendor/cairo/index.css') ?>">
<link rel="stylesheet" href="<?= base_url('vendor/dm-sans/index.css') ?>">
<link rel="stylesheet" href="<?= base_url('dist/css/front.css') ?>">
