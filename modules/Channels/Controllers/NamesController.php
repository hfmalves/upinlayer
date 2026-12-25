<?php

namespace Modules\Channels\Controllers;

use App\Models\TenantModel;
use Modules\Channels\Models\NameModel;

/**
 * The supplier writes "yellow" and here it is "toasted green". When importing, several names can mean the same;
 * when exporting, each option has one name.
 */
class NamesController extends ChannelPartsController
{
    protected const AREA = 'names';
    protected const PATH = 'names';
    protected const MODEL = NameModel::class;
    protected const OWN_PAGE = true;

    private ?array $targets = null;
    private ?array $titles = null;

    protected function fields(): array
    {
        return [
            'name' => ['max' => 255, 'required' => true, 'list' => true],
            'direction' => [
                'type' => 'select',
                'options' => $this->labels('direction', ['import', 'export']),
                'required' => true,
                'default' => 'import',
                'list' => true,
            ],
            'field' => [
                'type' => 'select',
                'options' => $this->titles ??= $this->catalog()->titles(),
                'readonly' => true,
                'list' => true,
            ],
            'target' => [
                'type' => 'select',
                'options' => array_column($this->targets(), 'title', 'key'),
                'required' => true,
                'separate' => true,
                'wide' => true,
                'list' => true,
                'note' => 'target_help',
            ],
        ];
    }

    public function rows(array $rows): array
    {
        return array_map(static fn (array $row): array => $row + [
            'target' => match (true) {
                $row['option_id'] !== null => 'o' . $row['option_id'],
                $row['category_id'] !== null => 'c' . $row['category_id'],
                default => '',
            },
        ], $rows);
    }

    /** The ones waiting for a choice come first. */
    protected function sort(TenantModel $records): void
    {
        $records->orderBy('CASE WHEN option_id IS NULL AND category_id IS NULL THEN 0 ELSE 1 END', '', false)->orderBy('name');
    }

    protected function repeated(array $input, ?int $id, array $parent): array
    {
        $target = $this->targets()[$input['target']];
        $old = $id === null ? null : model(NameModel::class, false)->find($id);
        if ($old && $old['option_id'] === null && $old['category_id'] === null && $old['field'] !== $target['field']) {
            return ['target' => $this->text('other_field', [$this->catalog()->titles()[$old['field']] ?? $old['field']])];
        }
        $same = ['direction' => $input['direction'], 'field' => $target['field']] + $parent;
        if ($input['direction'] === 'import') {
            return $this->exists(['name' => $input['name']] + $same, $id)
                ? ['name' => lang('Catalog.repeated', [$this->text('name')])]
                : [];
        }

        return $this->exists([$target['column'] => $target['id']] + $same, $id)
            ? ['target' => lang('Catalog.repeated', [$this->text('target')])]
            : [];
    }

    protected function row(array $row, array $input, ?int $id): array
    {
        $target = $this->targets()[$input['target']];

        return [$target['column'] => $target['id'], 'field' => $target['field']] + $row + ['option_id' => null, 'category_id' => null];
    }

    /** @return array<string, array<string, mixed>> */
    private function targets(): array
    {
        if ($this->targets === null) {
            $this->targets = $this->catalog()->targets();
            foreach ($this->targets as $key => $target) {
                $this->targets[$key]['key'] = $key;
            }
        }

        return $this->targets;
    }
}
