<?php

namespace Modules\Channels\Controllers;

use Modules\Catalog\Controllers\PartsController;
use Modules\Catalog\Models\ProductModel;
use Modules\Catalog\Models\VariantModel;
use Modules\Catalog\Rules;
use Modules\Channels\Models\ChannelModel;
use Modules\Channels\Models\PriceModel;

/** Prices of a product in each channel, in the page of the product. Where there is none, the normal price is sent. */
class PricesController extends PartsController
{
    protected const MODULE = 'channels';
    protected const AREA = 'prices';
    protected const PATH = 'prices';
    protected const PARENT_COLUMN = 'product_id';
    protected const PARENT_MODEL = ProductModel::class;
    protected const MODEL = PriceModel::class;
    protected const LABEL = 'channel_id';

    private int $product = 0;

    protected function parentPath(): string
    {
        return 'channels/products';
    }

    protected function ownerPage(int $parent): string
    {
        return 'catalog/products/' . $parent;
    }

    protected function permission(): string
    {
        return 'catalog.products.update';
    }

    protected function prepare(array $owner): void
    {
        $this->product = (int) $owner['id'];
    }

    protected function fields(): array
    {
        $variants = model(VariantModel::class, false)->where('product_id', $this->product)->orderBy('sku')->findAll();

        return [
            'channel_id' => [
                'type' => 'select',
                'model' => ChannelModel::class,
                'options' => $this->choices(ChannelModel::class, 'name'),
                'required' => true,
                'list' => true,
            ],
            'variant_id' => [
                'type' => 'select',
                'options' => array_column($variants, 'sku', 'id'),
                'list' => true,
                'note' => 'price_variant_help',
            ],
            'price' => Rules::PRICE + ['required' => true, 'list' => true],
        ];
    }

    protected function repeated(array $input, ?int $id, array $parent): array
    {
        $same = model(PriceModel::class, false)->where([
            'channel_id' => $input['channel_id'],
            'variant_id' => $input['variant_id'] === '' ? null : $input['variant_id'],
        ] + $parent);
        if ($id !== null) {
            $same->where('id !=', $id);
        }

        return $same->countAllResults() > 0 ? ['channel_id' => lang('Catalog.repeated', [$this->text('channel_id')])] : [];
    }
}
