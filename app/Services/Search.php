<?php

namespace App\Services;

/** Search at the top of every page: records of the modules that the person can see. */
final class Search
{
    public const MIN = 2;
    private const MAX = 100;
    private const EACH = 5;

    /** @return list<array{name: string, icon: string, items: list<array{title: string, text: string, url: string}>}> */
    public function find(string $text): array
    {
        $text = mb_substr(trim($text), 0, self::MAX);
        $client = (int) current_tenant_id();
        if ($client <= 0 || mb_strlen($text) < self::MIN) {
            return [];
        }
        // like() does not escape % and _ by itself.
        $text = db_connect()->escapeLikeString($text);
        $groups = [];
        foreach (service('modules')->enabledFor($client) as $key) {
            foreach (service('modules')->all()[$key]->search() as $kind) {
                if (!auth_can($kind['permission'])) {
                    continue;
                }
                $records = model($kind['model'], false)->groupStart();
                foreach ($kind['columns'] as $column) {
                    $records->orLike($column, $text);
                }
                $items = array_map(static fn (array $row): array => [
                    'title' => (string) $row[$kind['columns'][0]],
                    'text' => (string) ($row[$kind['columns'][1] ?? ''] ?? ''),
                    'url' => site_url($kind['url']($row)),
                ], $records->groupEnd()->orderBy($kind['columns'][0])->findAll(self::EACH));
                if ($items !== []) {
                    $groups[] = ['name' => $kind['name'], 'icon' => $kind['icon'], 'items' => $items];
                }
            }
        }

        return $groups;
    }
}
