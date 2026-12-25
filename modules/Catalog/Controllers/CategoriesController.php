<?php

namespace Modules\Catalog\Controllers;

use Modules\Catalog\Models\CategoryGroupModel;
use Modules\Catalog\Models\CategoryModel;
use Modules\Catalog\Models\ProductModel;

class CategoriesController extends RecordsController
{
    use HasGroups;

    protected const AREA = 'categories';
    protected const MODEL = CategoryModel::class;
    protected const USED_BY = [[CategoryModel::class, 'parent_id'], [ProductModel::class, 'category_id']];
    protected const GROUPS = CategoryGroupModel::class;
    protected const GROUPS_OWNER = 'category_id';

    private ?array $tree = null;

    protected function fields(): array
    {
        return [
            'name' => ['max' => 150, 'required' => true, 'list' => true, 'translate' => true],
            'parent_id' => [
                'type' => 'select',
                'model' => CategoryModel::class,
                'options' => array_column($this->withKeys(), 'path', 'id'),
                'list' => true,
                'note' => 'parent_help',
            ],
            'code' => ['max' => 50, 'unique' => true, 'list' => true],
            ...$this->groupsField('category_groups_help'),
        ];
    }

    public function rows(array $rows): array
    {
        return $this->withGroups($rows);
    }

    protected function saveSeparate(int $id, array $input): void
    {
        $this->saveGroups($id, $input['groups']);
    }

    protected function repeated(array $input, ?int $id, array $parent): array
    {
        $errors = parent::repeated($input, $id, $parent);
        $above = $input['parent_id'] === '' ? null : (int) $input['parent_id'];
        $same = model(CategoryModel::class, false)->where(['name' => $input['name'], 'parent_id' => $above]);
        if ($id !== null) {
            $same->where('id !=', $id);
        }
        if ($same->countAllResults() > 0) {
            $errors['name'] = lang('Catalog.repeated', [lang('Catalog.name')]);
        }
        if ($above === null) {
            return $errors;
        }
        // It cannot be inside itself, and what it has inside moves with it.
        $tree = $this->tree();
        $levels = 1;
        foreach ($id === null ? [] : $tree as $category) {
            $at = array_search($id, $category['ids'], true);
            $levels = $at === false ? $levels : max($levels, count($category['ids']) - $at);
        }
        if (in_array($id, $tree[$above]['ids'], true)) {
            $errors['parent_id'] = lang('Catalog.inside_itself');
        } elseif (count($tree[$above]['ids']) + $levels > CategoryModel::MAX_LEVELS) {
            $errors['parent_id'] = lang('Catalog.too_many_levels', [CategoryModel::MAX_LEVELS]);
        }

        return $errors;
    }

    private function tree(): array
    {
        return $this->tree ??= model(CategoryModel::class, false)->tree();
    }

    private function withKeys(): array
    {
        $rows = [];
        foreach ($this->tree() as $id => $category) {
            $rows[] = ['id' => $id] + $category;
        }

        return $rows;
    }
}
