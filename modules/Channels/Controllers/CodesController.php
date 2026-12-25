<?php

namespace Modules\Channels\Controllers;

/** How the channel identifies each product or variant, to find it again in every import and export. */
abstract class CodesController extends ChannelPartsController
{
    protected const LABEL = 'code';
    protected const OWN_PAGE = true;

    /** Column with the id, and the model where the SKU is. */
    protected const COLUMN = '';
    protected const RECORDS = '';

    protected function fields(): array
    {
        return [
            'sku' => ['max' => 100, 'required' => true, 'separate' => true, 'list' => true],
            'code' => ['max' => 190, 'required' => true, 'list' => true],
        ];
    }

    public function rows(array $rows): array
    {
        $ids = array_column($rows, static::COLUMN);
        $found = $ids === [] ? [] : model(static::RECORDS, false)->select('id, sku')->whereIn('id', $ids)->findAll();
        $skus = array_column($found, 'sku', 'id');

        return array_map(static fn (array $row): array => $row + ['sku' => $skus[$row[static::COLUMN]] ?? ''], $rows);
    }

    protected function repeated(array $input, ?int $id, array $parent): array
    {
        $record = $this->bySku($input['sku']);
        if ($record === null) {
            return ['sku' => lang('Catalog.not_found')];
        }
        $errors = [];
        if ($this->exists([static::COLUMN => $record] + $parent, $id)) {
            $errors['sku'] = lang('Catalog.repeated', [$this->text('sku')]);
        }
        if ($this->exists(['code' => $input['code']] + $parent, $id)) {
            $errors['code'] = lang('Catalog.repeated', [$this->text('code')]);
        }

        return $errors;
    }

    protected function row(array $row, array $input, ?int $id): array
    {
        return [static::COLUMN => $this->bySku($input['sku'])] + $row;
    }

    private function bySku(string $sku): ?int
    {
        $record = model(static::RECORDS, false)->where('sku', $sku)->first();

        return $record ? (int) $record['id'] : null;
    }
}
