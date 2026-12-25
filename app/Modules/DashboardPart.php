<?php

namespace App\Modules;

/**
 * What one module shows in the dashboard. Each part checks the permissions of the person before it counts anything.
 *
 * Tones: blue, green, orange, purple, teal, pink and grey.
 */
abstract class DashboardPart
{
    /** Colours of Bootstrap, chosen by the companies in their lists => tone of the theme. */
    public const TONES = [
        'primary' => 'blue',
        'success' => 'green',
        'warning' => 'orange',
        'danger' => 'pink',
        'info' => 'teal',
        'secondary' => 'grey',
    ];

    /**
     * Everything is optional:
     *   health:  ['percent' => 0-100, 'label' => ..., 'url' => ...], the big gauge at the top
     *   actions: [['label', 'url', 'icon']], shortcuts
     *   kpis:    [['label', 'value', 'icon', 'tone', 'url', 'note']]
     *   tasks:   [['text', 'count', 'icon', 'tone', 'url']], hidden when the count is zero
     *   cards:   [['type' => a view of app/Views/dashboard/cards, 'title', 'size' => 4|6|8|12, 'order', ...]]
     */
    abstract public function blocks(): array;

    /** Records of each value of a column. @param class-string<\App\Models\TenantModel> $model @return array<string, int> */
    protected static function totals(string $model, string $column, array $where = []): array
    {
        $rows = model($model, false)->select("{$column} AS name, COUNT(*) AS total")->where($where)->groupBy($column)->findAll();

        return array_map(intval(...), array_column($rows, 'total', 'name'));
    }

    protected static function percent(int|float $part, int|float $whole): int
    {
        return $whole > 0 ? (int) round($part * 100 / $whole) : 0;
    }

    /** The tasks with something to do. */
    protected static function tasks(array $tasks): array
    {
        return array_values(array_filter($tasks, static fn (array $task): bool => $task['count'] > 0));
    }
}
