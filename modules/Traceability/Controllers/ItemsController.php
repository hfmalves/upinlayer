<?php

namespace Modules\Traceability\Controllers;

use Modules\Catalog\Controllers\PartsController;
use Modules\Catalog\Models\VariantModel;
use Modules\Catalog\Rules;
use Modules\Traceability\Models\BatchModel;
use Modules\Traceability\Models\ItemModel;

/** Pieces of a batch, with their own serial number and RFID tag. */
class ItemsController extends PartsController
{
    private const MAX_GENERATED = 1000;

    protected const MODULE = 'traceability';
    protected const AREA = 'items';
    protected const PATH = 'items';
    protected const PARENT_AREA = 'batches';
    protected const PARENT_COLUMN = 'batch_id';
    protected const PARENT_MODEL = BatchModel::class;
    protected const PARENT_LABEL = 'code';
    protected const MODEL = ItemModel::class;
    protected const LABEL = 'serial';
    protected const OWN_PAGE = true;

    private ?int $product = null;

    /** @return array<string, string> Variants of a product. */
    public static function variants(int $product): array
    {
        return array_column(model(VariantModel::class, false)->where('product_id', $product)->orderBy('sku')->findAll(), 'sku', 'id');
    }

    protected function prepare(array $owner): void
    {
        $this->product = (int) $owner['product_id'];
    }

    protected function fields(): array
    {
        return [
            'serial' => ['max' => 100, 'required' => true, 'unique' => true, 'list' => true],
            'variant_id' => ['type' => 'select', 'options' => $this->product ? self::variants($this->product) : [], 'list' => true],
            'rfid' => Rules::RFID + ['list' => true],
            'status' => [
                'type' => 'select',
                'options' => $this->labels('status', ['produced', 'sold', 'returned', 'recycled']),
                'required' => true,
                'default' => 'produced',
                'list' => true,
            ],
        ];
    }

    /** Creates several pieces at once, with the serial numbers that follow. */
    public function generate(int $id)
    {
        $page = 'traceability/batches/' . $id;
        $batch = model(BatchModel::class, false)->find($id);
        if (!$batch) {
            return $this->refuse('traceability/batches', lang('Catalog.not_found'));
        }
        $total = $this->request->getPost('total');
        $variant = $this->request->getPost('variant_id');
        $variant = is_string($variant) && $variant !== '' ? $variant : null;
        if (!is_string($total) || !ctype_digit($total) || (int) $total < 1 || (int) $total > self::MAX_GENERATED) {
            return $this->refuse($page, $this->text('generate_limit', [self::MAX_GENERATED]), [], ['total' => $this->text('generate_limit', [self::MAX_GENERATED])]);
        }
        if ($variant !== null && !isset(self::variants((int) $batch['product_id'])[$variant])) {
            return $this->refuse($page, lang('Catalog.not_found'));
        }
        $next = model(ItemModel::class, false)->where('batch_id', $id)->countAllResults();
        $db = db_connect();
        $db->transStart();
        for ($made = 0; $made < (int) $total; ) {
            $serial = mb_substr($batch['code'], 0, 90) . '-' . sprintf('%06d', ++$next);
            // Someone may have written this number by hand.
            if (model(ItemModel::class, false)->where('serial', $serial)->countAllResults() > 0) {
                continue;
            }
            model(ItemModel::class, false)->insert([
                'batch_id' => $id,
                'variant_id' => $variant,
                'serial' => $serial,
                'status' => 'produced',
            ]);
            $made++;
        }
        $db->transComplete();

        return $db->transStatus()
            ? $this->done($page, $this->text('generated', [(int) $total]))
            : $this->refuse($page, lang('Catalog.save_error'));
    }
}
