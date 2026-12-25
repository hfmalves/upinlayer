<?php

namespace Modules\Catalog\Controllers;

use CodeIgniter\Exceptions\PageNotFoundException;

/** Records that belong to another one and are managed in its page, with the permission to edit it. */
abstract class PartsController extends RecordsController
{
    /** Last part of the address: {parentPath}/{id}/{PATH}. */
    protected const PATH = '';
    protected const PARENT_AREA = '';
    protected const PARENT_COLUMN = '';

    /** @var class-string<\App\Models\TenantModel> */
    protected const PARENT_MODEL = '';
    protected const PARENT_LABEL = 'name';

    /** Long lists have their own page instead of a table in the page of the owner. */
    protected const OWN_PAGE = false;

    /** Table of this part, for the page of its owner. */
    public function section(array $owner): array
    {
        $this->prepare($owner);
        $parent = (int) $owner['id'];
        $records = model(static::MODEL, false);
        $rows = $records->where(static::PARENT_COLUMN, $parent)->orderBy(static::LABEL)->orderBy('id')->findAll();

        return [
            'url' => site_url($this->parentPath() . "/{$parent}/" . static::PATH),
            'pager' => null,
        ] + $this->table($rows);
    }

    /** The list in its own page. */
    public function indexIn(int $parent)
    {
        $owner = model(static::PARENT_MODEL, false)->find($parent) ?? throw PageNotFoundException::forPageNotFound();
        $this->prepare($owner);
        $path = $this->parentPath() . '/' . $parent;

        return $this->listing(
            $path . '/' . static::PATH,
            ['title' => $this->text(static::AREA), 'parent' => [site_url($path), $owner[static::PARENT_LABEL]]],
            [static::PARENT_COLUMN => $parent],
        );
    }

    protected function parentPath(): string
    {
        return static::MODULE . '/' . static::PARENT_AREA;
    }

    /** Page of the owner, where the changes are made. */
    protected function ownerPage(int $parent): string
    {
        return $this->parentPath() . '/' . $parent;
    }

    /** Who can change these records. */
    protected function permission(): string
    {
        return static::MODULE . '.' . static::PARENT_AREA . '.update';
    }

    protected function table(array $rows): array
    {
        $can = auth_can($this->permission());

        return ['can' => ['create' => $can, 'edit' => $can, 'delete' => $can]] + parent::table($rows);
    }

    /** Leaves the fields ready for a record of this owner, before write() or dataOf(). */
    public function of(array $owner): static
    {
        $this->prepare($owner);

        return $this;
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
        $list = $this->parentPath();
        $owner = model(static::PARENT_MODEL, false)->find($parent);
        if (!$owner) {
            return $this->refuse($list, lang('Catalog.not_found'));
        }
        $this->prepare($owner);

        return $action($this->ownerPage($parent) . (static::OWN_PAGE ? '/' . static::PATH : ''), [static::PARENT_COLUMN => $parent]);
    }
}
