<?php

namespace App\Models;

use App\Exceptions\TenantException;
use Closure;
use CodeIgniter\Database\BaseBuilder;
use CodeIgniter\Database\Exceptions\DatabaseException;
use CodeIgniter\Model;

/**
 * Base of every model whose table has a client_id. Reads, updates and deletes are limited to the current
 * company and inserts receive its id, so a forgotten filter never reaches another company.
 *
 * Without a company it throws instead of returning everything. Outside a company session use
 * forTenant($id), or acrossTenants() when the task really covers all of them.
 *
 * builder() and $this->db->table() are not filtered: do not use them for company data.
 */
abstract class TenantModel extends Model
{
    /** Builder methods that reach the database directly through the model. */
    private const FILTERED = ['get', 'getwhere', 'getcompiledselect'];
    private const BLOCKED = [
        'countall',
        'truncate',
        'emptytable',
        'upsert',
        'upsertbatch',
        'deletebatch',
        'increment',
        'decrement',
        'getcompiledinsert',
        'getcompiledupdate',
        'getcompileddelete',
    ];

    /** Every write goes to the action log. Turn off only for tables that record it in another way. */
    protected bool $audited = true;

    private ?int $tenantId = null;
    private bool $allTenants = false;

    /** A copy of the model fixed to one company. */
    public function forTenant(int $clientId): static
    {
        if ($clientId < 1) {
            throw new TenantException('Invalid company.');
        }
        $copy = $this->copy();
        $copy->tenantId = $clientId;
        $copy->allTenants = false;

        return $copy;
    }

    /** A copy without the filter, for platform tasks. Inserts must then include client_id. */
    public function acrossTenants(): static
    {
        $copy = $this->copy();
        $copy->allTenants = true;

        return $copy;
    }

    private function copy(): static
    {
        $copy = clone $this;
        $copy->builder = null;

        return $copy;
    }

    private function tenant(): int
    {
        return $this->tenantId ?? service('tenantContext')->clientId();
    }

    /** Adds the company to the query, keeping any OR condition of the caller inside parentheses. */
    private function limit(): void
    {
        if ($this->allTenants) {
            return;
        }
        $tenant = $this->tenant();
        $builder = $this->builder();
        Closure::bind(
            static function () use ($builder): void {
                if ($builder->QBWhere === []) {
                    return;
                }
                array_unshift($builder->QBWhere, ['condition' => '(', 'escape' => false]);
                $builder->QBWhere[] = ['condition' => ')', 'escape' => false];
            },
            null,
            BaseBuilder::class,
        )();
        $builder->where($this->table . '.client_id', $tenant);
    }

    /** The company filter must not count as the condition that CodeIgniter requires. */
    private function requireCondition(mixed $id): void
    {
        if (($id === null || $id === []) && $this->builder()->getCompiledQBWhere() === []) {
            throw new DatabaseException('Updates and deletes need an id or a "where" condition.');
        }
    }

    private function own(array $row, bool $insert): array
    {
        if ($this->allTenants) {
            if ($insert && (int) ($row['client_id'] ?? 0) < 1) {
                throw new TenantException('client_id is required.');
            }

            return $row;
        }
        if (isset($row['client_id']) && (int) $row['client_id'] !== $this->tenant()) {
            throw new TenantException('The record belongs to another company.');
        }
        if ($insert) {
            return ['client_id' => $this->tenant()] + $row;
        }
        unset($row['client_id']);

        return $row;
    }

    protected function doFind(bool $singleton, $id = null)
    {
        $this->limit();

        return parent::doFind($singleton, $id);
    }

    protected function doFindAll(?int $limit = null, int $offset = 0)
    {
        $this->limit();

        return parent::doFindAll($limit, $offset);
    }

    protected function doFirst()
    {
        $this->limit();

        return parent::doFirst();
    }

    public function countAllResults(bool $reset = true, bool $test = false)
    {
        $this->limit();

        return parent::countAllResults($reset, $test);
    }

    public function chunk(int $size, Closure $userFunc)
    {
        $this->limit();
        parent::chunk($size, $userFunc);
    }

    protected function doInsert(array $row)
    {
        $row = $this->own($row, true);
        $saved = parent::doInsert($row);
        if ($saved && $this->audited) {
            service('audit')->record(
                'create',
                $this->table,
                (int) $this->insertID,
                service('audit')->diff([], $row),
                service('audit')->label($row),
                (int) $row['client_id'],
            );
        }

        return $saved;
    }

    protected function doInsertBatch(
        ?array $set = null,
        ?bool $escape = null,
        int $batchSize = 100,
        bool $testing = false,
    ) {
        $rows = array_map(fn (array $row): array => $this->own($row, true), $set ?? []);
        $saved = parent::doInsertBatch($rows, $escape, $batchSize, $testing);
        if ($saved && $this->audited && !$testing) {
            foreach ($rows as $row) {
                service('audit')->record(
                    'create',
                    $this->table,
                    null,
                    service('audit')->diff([], $row),
                    service('audit')->label($row),
                    (int) $row['client_id'],
                );
            }
        }

        return $saved;
    }

    protected function doUpdate($id = null, $row = null): bool
    {
        $this->requireCondition($id);
        $row = $this->own((array) $row, false);
        $this->limit();

        $before = $this->affected($id);
        $saved = parent::doUpdate($id, $row);
        foreach ($saved ? $before : [] as $old) {
            $changes = service('audit')->diff($old, $row);
            if ($changes !== []) {
                service('audit')->record(
                    'update',
                    $this->table,
                    (int) $old[$this->primaryKey],
                    $changes,
                    service('audit')->label($row + $old),
                    (int) $old['client_id'],
                );
            }
        }

        return $saved;
    }

    protected function doDelete($id = null, bool $purge = false)
    {
        $this->requireCondition($id);
        $this->limit();

        $before = $this->affected($id);
        $deleted = parent::doDelete($id, $purge);
        foreach ($deleted ? $before : [] as $old) {
            if (!$purge && !empty($old[$this->deletedField])) {
                continue;
            }
            service('audit')->record(
                'delete',
                $this->table,
                (int) $old[$this->primaryKey],
                [],
                service('audit')->label($old),
                (int) $old['client_id'],
            );
        }

        return $deleted;
    }

    /** Records that an update or delete is about to change, for the action log. */
    private function affected(mixed $id): array
    {
        if (!$this->audited) {
            return [];
        }
        $builder = clone $this->builder();
        if (is_array($id) && $id !== []) {
            $builder->whereIn($this->table . '.' . $this->primaryKey, $id);
        }

        return $builder
            ->select($this->table . '.*')
            ->get()
            ->getResultArray();
    }

    protected function doPurgeDeleted()
    {
        $this->limit();

        return parent::doPurgeDeleted();
    }

    protected function doUpdateBatch(
        ?array $set = null,
        ?string $index = null,
        int $batchSize = 100,
        bool $returnSQL = false,
    ) {
        throw new TenantException('updateBatch() cannot be limited to a company. Update each record.');
    }

    protected function doReplace(?array $row = null, bool $returnSQL = false)
    {
        throw new TenantException('replace() cannot be limited to a company. Use save().');
    }

    public function __call(string $name, array $params)
    {
        $method = strtolower($name);
        if (in_array($method, self::BLOCKED, true)) {
            throw new TenantException($name . '() is not available for company data.');
        }
        if (in_array($method, self::FILTERED, true)) {
            $this->limit();
        }

        return parent::__call($name, $params);
    }
}
