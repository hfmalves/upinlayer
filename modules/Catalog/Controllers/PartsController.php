<?php

namespace Modules\Catalog\Controllers;

/** Records that belong to another one and are managed in its page, with the permission to edit it. */
abstract class PartsController extends RecordsController
{
    /** Last part of the address: catalog/{PARENT_AREA}/{id}/{PATH}. */
    protected const PATH = '';
    protected const PARENT_AREA = '';
    protected const PARENT_COLUMN = '';

    /** @var class-string<\App\Models\TenantModel> */
    protected const PARENT_MODEL = '';

    /** Table of this part, for the page of its owner. */
    public function section(array $owner): array
    {
        $this->prepare($owner);
        $parent = (int) $owner['id'];
        $records = model(static::MODEL, false);
        $rows = $records->where(static::PARENT_COLUMN, $parent)->orderBy(static::LABEL)->orderBy('id')->findAll();
        $can = auth_can('catalog.' . static::PARENT_AREA . '.update');

        return [
            'url' => site_url('catalog/' . static::PARENT_AREA . "/{$parent}/" . static::PATH),
            'can' => ['create' => $can, 'edit' => $can, 'delete' => $can],
            'pager' => null,
        ] + $this->table($rows);
    }

    /** When the fields depend on the owner. */
    protected function prepare(array $owner): void
    {
    }

    public function storeIn(int $parent)
    {
        return $this->within($parent, fn (string $page, array $owner) => $this->save($page, null, $owner));
    }

    public function updateIn(int $parent, int $id)
    {
        return $this->within($parent, fn (string $page, array $owner) => $this->save($page, $id, $owner));
    }

    public function deleteIn(int $parent, int $id)
    {
        return $this->within($parent, fn (string $page, array $owner) => $this->remove($page, $id, $owner));
    }

    private function within(int $parent, \Closure $action)
    {
        $list = 'catalog/' . static::PARENT_AREA;
        $owner = model(static::PARENT_MODEL, false)->find($parent);
        if (!$owner) {
            return $this->refuse($list, lang('Catalog.not_found'));
        }
        $this->prepare($owner);

        return $action("{$list}/{$parent}", [static::PARENT_COLUMN => $parent]);
    }
}
