<?php

namespace App\Models;

use App\Services\AuditService;

/** Reads the action log. Only AuditService writes to it, and records are only removed when they get too old. */
class AuditLogModel extends TenantModel
{
    protected $table = 'audit_logs';
    protected $returnType = 'array';
    protected $protectFields = false;
    protected bool $audited = false;

    /** @param bool $forPlatform Companies cannot search by the name of a platform administrator. */
    public function search(array $filters, bool $forPlatform = false): static
    {
        $filters += ['q' => '', 'who' => '', 'record' => '', 'action' => '', 'entity' => '', 'from' => '', 'to' => ''];
        if (!$forPlatform) {
            $this->whereNotIn('audit_logs.entity', AuditService::PLATFORM_ENTITIES);
        }
        if ($filters['q'] !== '') {
            $this->groupStart();
            $this->whereActor($filters['q'], $forPlatform);
            $this->orLike('audit_logs.label', $filters['q'])->groupEnd();
        }
        if ($filters['who'] !== '') {
            $this->whereActor($filters['who'], $forPlatform);
        }
        if ($filters['record'] !== '') {
            $this->like('audit_logs.label', $filters['record']);
        }
        foreach (['action', 'entity'] as $field) {
            if ($filters[$field] !== '') {
                $this->where('audit_logs.' . $field, $filters[$field]);
            }
        }
        if ($filters['from'] !== '') {
            $this->where('audit_logs.created_at >=', $filters['from'] . ' 00:00:00');
        }
        if ($filters['to'] !== '') {
            $this->where('audit_logs.created_at <=', $filters['to'] . ' 23:59:59');
        }

        return $this->sort($filters['sort'] ?? 'date', ($filters['dir'] ?? 'desc') === 'asc' ? 'ASC' : 'DESC');
    }

    /** Matches what the page shows: the name of the person, or the words for the platform and the system. */
    private function whereActor(string $text, bool $forPlatform): void
    {
        $types = array_filter(
            $forPlatform ? ['system'] : ['platform', 'system'],
            static fn (string $type): bool => mb_stripos(lang('Audit.' . $type), $text) !== false,
        );
        $this->groupStart()
            ->groupStart()
            ->like('audit_logs.actor_name', $text)
            ->whereIn('audit_logs.actor_type', $forPlatform ? ['user', 'platform'] : ['user'])
            ->groupEnd();
        if ($types !== []) {
            $this->orWhereIn('audit_logs.actor_type', $types);
        }
        $this->groupEnd();
    }

    private function sort(string $field, string $direction): static
    {
        if ($field === 'company') {
            $clients = $this->db->prefixTable('clients');
            $logs = $this->db->prefixTable('audit_logs');
            $this->orderBy(
                '(SELECT name FROM ' . $clients . ' WHERE id = ' . $logs . '.client_id) ' . $direction,
                '',
                false,
            );
        } elseif ($field === 'who') {
            $this->orderBy('audit_logs.actor_type', $direction)->orderBy('audit_logs.actor_name', $direction);
        } elseif ($field === 'record') {
            $this->orderBy('audit_logs.label', $direction);
        } elseif ($field === 'action' || $field === 'entity') {
            $this->orderBy($this->byTranslation($field) . ' ' . $direction, '', false);
        }

        return $this->orderBy('audit_logs.id', $direction);
    }

    /** Follows the translated names on the page instead of the identifiers in the table. */
    private function byTranslation(string $field): string
    {
        $order = 'CASE ' . $this->db->prefixTable('audit_logs') . '.' . $field;
        foreach (array_keys(audit_options($field === 'action' ? 'actions' : 'entities')) as $position => $key) {
            $order .= ' WHEN ' . $this->db->escape((string) $key) . ' THEN ' . $position;
        }

        return $order . ' ELSE 9999 END';
    }

    protected function doInsert(array $row)
    {
        $this->readOnly();
    }

    protected function doInsertBatch(
        ?array $set = null,
        ?bool $escape = null,
        int $batchSize = 100,
        bool $testing = false,
    ) {
        $this->readOnly();
    }

    protected function doUpdate($id = null, $row = null): bool
    {
        $this->readOnly();
    }

    protected function doDelete($id = null, bool $purge = false)
    {
        $this->readOnly();
    }

    private function readOnly(): never
    {
        throw new \LogicException('The action log is read-only.');
    }
}
