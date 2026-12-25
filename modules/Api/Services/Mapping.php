<?php

namespace Modules\Api\Services;

use Modules\Catalog\Services\Translations;
use Modules\Channels\Models\ChannelModel;
use Modules\Channels\Models\FieldModel;
use Modules\Channels\Services\CatalogFields;
use Modules\Channels\Services\ChannelException;
use Modules\Channels\Services\Spreadsheet;

/** Names of the fields in the API: those of the channel of the key or, without one, ours. */
final class Mapping
{
    private const COSTS = ['product.cost_price', 'variant.cost_price'];

    /** @param list<array{field: string, path: string}> $fields */
    private function __construct(public readonly array $channel, public readonly array $fields)
    {
    }

    public static function of(array $key): self
    {
        if ($key['channel_id'] === null) {
            return new self(['id' => 0, 'variant_path' => 'variants'], self::natural());
        }
        $channel = model(ChannelModel::class, false)->where('status', 'active')->find($key['channel_id']);
        if (!$channel) {
            throw new ChannelException(lang('Api.channel_closed'));
        }

        return new self($channel, model(FieldModel::class, false)->where('channel_id', $channel['id'])->orderBy('id')->findAll());
    }

    /** What a key can read. */
    public function readable(array $key): array
    {
        return (int) $key['costs'] === 1
            ? $this->fields
            : array_values(array_filter($this->fields, static fn (array $row): bool => !in_array($row['field'], self::COSTS, true)));
    }

    /** @return list<array{field: string, path: string}> */
    private static function natural(): array
    {
        // The names of the attributes never depend on the language of the request.
        $all = Translations::in(null, static fn (): array => (new CatalogFields())->all());
        $fields = $used = [];
        foreach ($all as $key => $field) {
            [$owner, $name] = explode('.', $key, 2);
            if ($name === 'code') {
                // The code of a channel, which here does not exist.
                continue;
            }
            if (preg_match('/\Aattribute_(\d+)(_[a-z]{2})?\z/', $name, $parts)) {
                $title = isset($parts[2]) ? $all["{$owner}.attribute_{$parts[1]}"]['title'] : $field['title'];
                $name = 'attributes/' . Spreadsheet::name($title) . ($parts[2] ?? '');
            } elseif ($name === 'category_id') {
                $name = 'category';
            }
            if (isset($used[$owner][$name])) {
                $name .= '_' . ($parts[1] ?? '');
            }
            $used[$owner][$name] = true;
            $fields[] = ['field' => $key, 'path' => $name];
        }

        return $fields;
    }
}
