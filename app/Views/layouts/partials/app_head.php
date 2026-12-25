<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<base href="<?= base_url() ?>">
<title><?= esc($title ?? lang('Admin/Dashboard.page_title')) ?> · <?= esc(brand()->name) ?></title>
<link rel="icon" href="<?= base_url(brand()->favicon) ?>">
<link id="bootstrap-theme" rel="stylesheet" href="<?= base_url('vendor/bootstrap/dist/css/bootstrap.min.css') ?>">
<?= $this->include('layouts/partials/appearance') ?>

<link rel="stylesheet" href="<?= base_url('vendor/bootstrap-icons/font/bootstrap-icons.min.css') ?>">
<link rel="stylesheet" href="<?= base_url('vendor/cairo/index.css') ?>">
<link rel="stylesheet" href="<?= base_url('vendor/dm-sans/index.css') ?>">
<link rel="stylesheet" href="<?= base_url('vendor/overlayscrollbars/overlayscrollbars.min.css') ?>">
<link rel="stylesheet" href="<?= base_url('dist/css/admin.css') ?>">
<link rel="stylesheet" href="<?= base_url('assets/base/css/app.css') ?>?v=1">
<link rel="stylesheet" href="<?= base_url('vendor/flag-icons/css/flag-icons.min.css') ?>">
<link rel="stylesheet" href="https://cdn.datatables.net/1.13.8/css/dataTables.bootstrap5.min.css">
<link rel="stylesheet" href="https://cdn.datatables.net/responsive/2.5.0/css/responsive.bootstrap5.min.css">
<link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/css/select2.min.css">
<link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/flatpickr/dist/flatpickr.min.css">
