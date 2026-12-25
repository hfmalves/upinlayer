<?php
/** @var string $url @var list<array{field: string, path: string}> $fields @var array $all */
$json = static fn (array $data): string => json_encode($data, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);
$example = $json(['products' => [['sku' => 'ABC-1', 'name' => 'T-shirt', 'price' => 19.9, 'variants' => [['sku' => 'ABC-1-M']]]]]);
$calls = [
    ['GET', '/products?page=1&per_page=50&status=active', 'doc_products', "curl -H \"Authorization: Bearer KEY\" \"{$url}/products?page=1\""],
    ['GET', '/products/{sku}', 'doc_product', "curl -H \"Authorization: Bearer KEY\" \"{$url}/products/ABC-1\""],
    ['POST', '/products', 'doc_save', "curl -X POST -H \"Authorization: Bearer KEY\" -H \"Content-Type: application/json\" -d @products.json \"{$url}/products\"\n\nproducts.json:\n{$example}\n\n" . $json(['data' => ['total' => 1, 'created' => 1, 'updated' => 0, 'failed' => 0, 'errors' => []]])],
    ['GET', '/fields', 'doc_fields', null],
    ['GET', '/passports?sku=ABC-1', 'doc_passports', null],
];
?>
<?= $this->extend('layouts/app') ?>
<?= $this->section('content') ?>
<?= view('layouts/partials/page_heading', ['heading' => $title, 'isRoot' => true], ['saveData' => false]) ?>
<section class="card ah-card w-100 mb-3">
    <div class="card-body">
        <p><?= esc(lang('Api.doc_start')) ?> <a href="<?= site_url('api/keys') ?>"><?= esc(lang('Api.keys')) ?></a></p>
        <pre class="bg-body-tertiary rounded p-3 mb-2"><code><?= esc($url) ?>

Authorization: Bearer KEY</code></pre>
        <p class="mb-0"><?= esc(lang('Api.doc_limits')) ?></p>
    </div>
</section>
<?php foreach ($calls as [$method, $path, $help, $code]): ?>
    <section class="card ah-card w-100 mb-3">
        <div class="card-body">
            <h2 class="h6 text-break"><span class="badge text-bg-<?= $method === 'GET' ? 'primary' : 'success' ?>"><?= $method ?></span> <code><?= esc($path) ?></code></h2>
            <p class="mb-2"><?= esc(lang('Api.' . $help)) ?></p>
            <?php if ($code !== null): ?><pre class="bg-body-tertiary rounded p-3 mb-0"><code><?= esc($code) ?></code></pre><?php endif ?>
        </div>
    </section>
<?php endforeach ?>
<section class="card ah-card w-100">
    <div class="card-body">
        <h2 class="h5"><?= esc(lang('Api.fields')) ?></h2>
        <p><?= esc(lang('Api.fields_help')) ?></p>
        <div class="table-responsive">
            <table class="table table-sm mb-0">
                <thead><tr><th scope="col"><?= esc(lang('Api.field_name')) ?></th><th scope="col"><?= esc(lang('Api.field_title')) ?></th><th scope="col"><?= esc(lang('Api.field_in')) ?></th></tr></thead>
                <tbody>
                    <?php foreach ($fields as $row): $field = $all[$row['field']] ?? null; if ($field === null) { continue; } ?>
                        <tr>
                            <td><code><?= esc($row['path']) ?></code><?= !empty($field['required']) ? ' <span class="text-danger">*</span>' : '' ?></td>
                            <td><?= esc($field['title']) ?><?php if (!empty($field['export'])): ?> <span class="badge text-bg-secondary"><?= esc(lang('Api.only_read')) ?></span><?php endif ?></td>
                            <td><?= esc(lang('Catalog.applies_' . strstr($row['field'], '.', true))) ?></td>
                        </tr>
                    <?php endforeach ?>
                </tbody>
            </table>
        </div>
    </div>
</section>
<?= $this->endSection() ?>
