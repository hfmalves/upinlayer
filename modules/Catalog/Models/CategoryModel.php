<?php

namespace Modules\Catalog\Models;

use App\Models\TenantModel;
use Modules\Catalog\Services\Translations;

/** Tree made by each company, with its own names and levels: Women > Knitwear > Jackets... */
class CategoryModel extends TenantModel
{
    public const MAX_LEVELS = 10;

    protected $table = 'catalog_categories';
    protected $returnType = 'array';
    protected $allowedFields = [
        'parent_id',
        'name',
        'code',
    ];
    protected $useTimestamps = true;

    /**
     * All the categories of the company, by path.
     *
     * @return array<int, array{path: string, ids: list<int>, groups: list<int>}> The ids go from the first level to
     * the category itself; the groups include the ones of the levels above.
     */
    public function tree(): array
    {
        $rows = array_column(Translations::show($this->findAll(), self::class), null, 'id');
        $groups = [];
        foreach (model(CategoryGroupModel::class, false)->findAll() as $link) {
            $groups[$link['category_id']][] = (int) $link['group_id'];
        }
        $tree = [];
        foreach ($rows as $id => $row) {
            $names = $ids = $own = [];
            for ($at = $id; isset($rows[$at]) && !in_array($at, $ids, true); $at = $rows[$at]['parent_id']) {
                array_unshift($names, $rows[$at]['name']);
                array_unshift($ids, (int) $at);
                array_push($own, ...$groups[$at] ?? []);
            }
            $tree[$id] = ['path' => implode(' › ', $names), 'ids' => $ids, 'groups' => array_values(array_unique($own))];
        }
        uasort($tree, static fn (array $a, array $b): int => strnatcasecmp($a['path'], $b['path']));

        return $tree;
    }
}
