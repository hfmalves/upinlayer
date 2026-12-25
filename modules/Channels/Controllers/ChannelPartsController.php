<?php

namespace Modules\Channels\Controllers;

use Modules\Catalog\Controllers\PartsController;
use Modules\Channels\Models\ChannelModel;
use Modules\Channels\Services\CatalogFields;

/** What is configured inside a channel. */
abstract class ChannelPartsController extends PartsController
{
    protected const MODULE = 'channels';
    protected const PARENT_AREA = 'channels';
    protected const PARENT_COLUMN = 'channel_id';
    protected const PARENT_MODEL = ChannelModel::class;

    private ?CatalogFields $catalog = null;

    protected function parentPath(): string
    {
        return 'channels';
    }

    protected function catalog(): CatalogFields
    {
        return $this->catalog ??= new CatalogFields();
    }

    /** Another record of the same channel with these values. */
    protected function exists(array $where, ?int $id): bool
    {
        $records = model(static::MODEL, false)->where($where);
        if ($id !== null) {
            $records->where('id !=', $id);
        }

        return $records->countAllResults() > 0;
    }
}
