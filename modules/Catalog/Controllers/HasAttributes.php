<?php

namespace Modules\Catalog\Controllers;

use Modules\Catalog\Models\AttributeModel;
use Modules\Catalog\Models\OptionModel;
use Modules\Catalog\Models\GroupAttributeModel;
use Modules\Catalog\Services\Translations;

/**
 * Adds the attributes of the company to the fields of an area. The class defines APPLIES_TO (product or variant),
 * VALUES (model of the values) and OWNER (column of the values with the id of the record).
 */
trait HasAttributes
{
    private ?array $attributes = null;

    /** @var list<int>|null Null brings the attributes of every group. */
    private ?array $groups = null;

    /** From here on, only the attributes for all products and the ones of these groups. */
    protected function onlyGroups(array $groups): void
    {
        if ($this->groups === $groups) {
            return;
        }
        $this->groups = $groups;
        $this->attributes = null;
    }

    /** @return array<string, array<string, mixed>> Same format as fields(). Archived ones, or of other groups, keep their values. */
    protected function attributes(): array
    {
        if ($this->attributes !== null) {
            return $this->attributes;
        }
        $this->attributes = [];
        $rows = model(AttributeModel::class, false)
            ->where(['applies_to' => static::APPLIES_TO, 'status' => 'active'])
            ->orderBy('position')
            ->orderBy('name')
            ->findAll();
        $rows = Translations::show($rows, AttributeModel::class);
        $options = $groups = [];
        if ($rows !== []) {
            foreach (model(GroupAttributeModel::class, false)->whereIn('attribute_id', array_column($rows, 'id'))->findAll() as $link) {
                $groups[$link['attribute_id']][] = (int) $link['group_id'];
            }
            $found = model(OptionModel::class, false)->whereIn('attribute_id', array_column($rows, 'id'));
            $found = Translations::show($found->orderBy('position')->orderBy('name')->findAll(), OptionModel::class);
            foreach ($found as $option) {
                $options[$option['attribute_id']][$option['id']] = $option['name'];
            }
        }
        foreach ($rows as $row) {
            $only = $row['all_products'] ? null : $groups[$row['id']] ?? [];
            if ($this->groups !== null && $only !== null && array_intersect($only, $this->groups) === []) {
                continue;
            }
            $this->attributes['attribute_' . $row['id']] = [
                'attribute' => (int) $row['id'],
                'separate' => true,
                'title' => $row['name'] . ($row['unit'] ? " ({$row['unit']})" : ''),
                'groups' => $only,
                'required' => (bool) $row['is_required'],
                'list' => static::APPLIES_TO === 'variant',
            ] + match ($row['type']) {
                'number' => ['max' => 20, 'decimal' => true, 'rules' => ['regex_match[/\A-?\d{1,12}(\.\d{1,6})?\z/]']],
                'date' => ['type' => 'date', 'rules' => ['valid_date[Y-m-d]']],
                'list' => ['type' => 'select', 'options' => $options[$row['id']] ?? [], 'choice' => true],
                'yes_no' => ['type' => 'select', 'options' => ['1' => lang('Catalog.yes'), '0' => lang('Catalog.no')]],
                default => ['max' => 255, 'translate' => true],
            };
        }

        return $this->attributes;
    }

    /** Adds the values of the attributes to records already read. */
    protected function withAttributes(array $rows): array
    {
        $values = [];
        if ($rows !== [] && $this->attributes() !== []) {
            $found = model(static::VALUES, false)->whereIn(static::OWNER, array_column($rows, 'id'))->findAll();
            foreach ($found as $value) {
                $values[$value[static::OWNER]]['attribute_' . $value['attribute_id']] = $value['option_id'] ?? $value['value'];
            }
        }
        $empty = array_fill_keys(array_keys($this->attributes()), null);

        return array_map(static fn (array $row): array => $row + ($values[$row['id']] ?? []) + $empty, $rows);
    }

    protected function saveAttributes(int $id, array $input): void
    {
        $current = array_column(model(static::VALUES, false)->where(static::OWNER, $id)->findAll(), null, 'attribute_id');
        foreach ($this->attributes() as $name => $field) {
            $old = $current[$field['attribute']] ?? null;
            $values = model(static::VALUES, false);
            if ($input[$name] === '') {
                if ($old) {
                    $values->delete($old['id']);
                }

                continue;
            }
            // Lists keep the id of the option; the others keep what was written.
            $row = empty($field['choice'])
                ? ['option_id' => null, 'value' => $input[$name]]
                : ['option_id' => (int) $input[$name], 'value' => null];
            if (!$old) {
                $values->insert([static::OWNER => $id, 'attribute_id' => $field['attribute']] + $row);
            } elseif ((string) ($old['option_id'] ?? $old['value']) !== $input[$name]) {
                $values->update($old['id'], $row);
            }
        }
    }
}
