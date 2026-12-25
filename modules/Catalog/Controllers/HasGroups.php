<?php

namespace Modules\Catalog\Controllers;

use Modules\Catalog\Models\GroupModel;

/** Several groups of attributes in a record. The class defines GROUPS (model) and GROUPS_OWNER (its column). */
trait HasGroups
{
    /** @return array<string, array<string, mixed>> */
    protected function groupsField(string $note): array
    {
        return [
            'groups' => [
                'type' => 'checks',
                'options' => $this->choices(GroupModel::class, 'name'),
                'separate' => true,
                'wide' => true,
                'list' => true,
                'note' => $note,
            ],
        ];
    }

    /** Adds the groups to records already read, as "1,2". */
    protected function withGroups(array $rows): array
    {
        $groups = [];
        if ($rows !== []) {
            $links = model(static::GROUPS, false)->whereIn(static::GROUPS_OWNER, array_column($rows, 'id'))->orderBy('group_id');
            foreach ($links->findAll() as $link) {
                $groups[$link[static::GROUPS_OWNER]][] = $link['group_id'];
            }
        }

        return array_map(static fn (array $row): array => $row + ['groups' => implode(',', $groups[$row['id']] ?? [])], $rows);
    }

    protected function saveGroups(int $id, string $chosen): void
    {
        $chosen = $chosen === '' ? [] : array_map(intval(...), explode(',', $chosen));
        $current = array_column(model(static::GROUPS, false)->where(static::GROUPS_OWNER, $id)->findAll(), 'group_id', 'id');
        foreach (array_diff($current, $chosen) as $link => $unused) {
            model(static::GROUPS, false)->delete($link);
        }
        foreach (array_diff($chosen, $current) as $group) {
            model(static::GROUPS, false)->insert([static::GROUPS_OWNER => $id, 'group_id' => $group]);
        }
    }
}
