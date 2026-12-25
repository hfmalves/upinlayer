<?php

namespace Modules\Catalog\Database\Seeds;

use Modules\Catalog\Controllers\PartsController;
use Modules\Catalog\Controllers\RecordsController;
use RuntimeException;

/** Saves sample records with the checks of the forms. */
trait WritesRecords
{
    /**
     * Creates the record when it does not exist yet. An existing one stays as it is.
     *
     * @param class-string<RecordsController> $controller
     * @param class-string<\App\Models\TenantModel> $model
     * @param array $key What identifies the record.
     * @param array $owner Column and record of the owner, such as ['product_id' => $product].
     */
    private function record(string $controller, string $model, array $key, array $data = [], array $owner = []): int
    {
        $parent = array_map(static fn (array $row): int => (int) $row['id'], $owner);
        $old = model($model, false)->where($key + $parent)->first();
        if ($old) {
            return (int) $old['id'];
        }
        $form = new $controller();
        $form->initController(service('request'), service('response'), service('logger'));
        if ($form instanceof PartsController) {
            $form->of(reset($owner));
        }
        $text = static fn (mixed $value): mixed => is_array($value) ? array_map(strval(...), $value) : (string) $value;
        $saved = $form->write(array_map($text, $key + $data), null, $parent);
        if ($saved['errors'] !== []) {
            throw new RuntimeException("{$controller}: " . json_encode([$key, $saved['errors']], JSON_UNESCAPED_UNICODE));
        }

        return (int) $saved['id'];
    }
}
