<?php

namespace App\Services;

/** Records who changed what. TenantModel calls it on every write; code that writes in another way calls record(). */
class AuditService
{
    private const SECRET = '/password|token|secret|code_hash/i';
    private const IGNORED = ['id', 'uuid', 'client_id', 'created_at', 'updated_at', 'deleted_at', 'overdue_notice_at'];
    /** Records of the platform itself. They never belong to a company. */
    public const PLATFORM_ENTITIES = ['platform_admins', 'plans', 'backups', 'legal_documents'];
    private const MAX_LENGTH = 300;

    private ?array $actor = null;

    /** Fixes who is acting, used by the platform area. */
    public function actAs(string $type, int $id, string $name): void
    {
        $this->actor = compact('type', 'id', 'name');
    }

    /** @param array<string, array{0: mixed, 1: mixed}> $changes Field => [before, after]. */
    public function record(
        string $action,
        string $entity,
        ?int $id = null,
        array $changes = [],
        ?string $label = null,
        ?int $clientId = null,
    ): void {
        $actor = $this->actor ?? $this->sessionActor();
        // The same browser may also have a company session open, which has nothing to do with the platform.
        if ($clientId === null && $actor['type'] !== 'platform' && !in_array($entity, self::PLATFORM_ENTITIES, true)) {
            $clientId = service('tenantContext')->currentId();
        }
        try {
            db_connect()
                ->table('audit_logs')
                ->insert([
                    'client_id' => $clientId,
                    'actor_type' => $actor['type'],
                    'actor_id' => $actor['id'],
                    'actor_name' => $this->cut($actor['name'], 150),
                    'action' => $action,
                    'entity' => $entity,
                    'entity_id' => $id,
                    'label' => $this->cut($label, 190),
                    'changes' =>
                        $changes === []
                            ? null
                            : json_encode(
                                $this->clean($changes),
                                JSON_UNESCAPED_UNICODE | JSON_INVALID_UTF8_SUBSTITUTE,
                            ),
                    'ip_address' => is_cli() && ENVIRONMENT !== 'testing' ? null : service('request')->getIPAddress(),
                    'created_at' => date('Y-m-d H:i:s'),
                ]);
        } catch (\Throwable $error) {
            log_message('error', 'Action log failed: {message}', ['message' => $error->getMessage()]);
        }
    }

    /** The log has a limited life. Used only by RetentionService. */
    public function deleteBefore(?string $date): int
    {
        if ($date === null) {
            return 0;
        }
        db_connect()->table('audit_logs')->where('created_at <', $date)->delete();

        return db_connect()->affectedRows();
    }

    public function clearAddressesBefore(string $date): int
    {
        db_connect()
            ->table('audit_logs')
            ->where('created_at <', $date)
            ->where('ip_address IS NOT NULL')
            ->update(['ip_address' => null]);

        return db_connect()->affectedRows();
    }

    /** Fields of $after that differ from $before. */
    public function diff(array $before, array $after): array
    {
        $changes = [];
        foreach ($after as $field => $value) {
            if (in_array($field, self::IGNORED, true)) {
                continue;
            }
            $old = $before[$field] ?? null;
            if ($this->text($old) !== $this->text($value)) {
                $changes[$field] = [$old, $value];
            }
        }

        return $changes;
    }

    /** Readable name of a record. */
    public function label(array $row): ?string
    {
        foreach (['name', 'title', 'company_name', 'subject', 'code', 'domain', 'invoice_number', 'email'] as $field) {
            if (!empty($row[$field]) && is_scalar($row[$field])) {
                return (string) $row[$field];
            }
        }

        return null;
    }

    private function sessionActor(): array
    {
        $support = is_cli() && ENVIRONMENT !== 'testing' ? null : session('support');
        if ($support) {
            // Inside a company the session has the name of its owner, who is not the one acting.
            return ['type' => 'platform', 'id' => $support['admin_id'], 'name' => $support['admin_name']];
        }
        $user = is_cli() && ENVIRONMENT !== 'testing' ? null : session('auth.user');

        return empty($user['id'])
            ? ['type' => 'system', 'id' => null, 'name' => null]
            : ['type' => 'user', 'id' => (int) $user['id'], 'name' => (string) ($user['name'] ?? '')];
    }

    private function clean(array $changes): array
    {
        foreach ($changes as $field => [$before, $after]) {
            $changes[$field] = preg_match(self::SECRET, (string) $field)
                ? ['***', '***']
                : [$this->cut($this->text($before)), $this->cut($this->text($after))];
        }

        return $changes;
    }

    private function text(mixed $value): ?string
    {
        if ($value === null || $value === '') {
            return null;
        }
        if (is_bool($value)) {
            return (string) (int) $value;
        }

        return is_scalar($value) || $value instanceof \Stringable
            ? (string) $value
            : json_encode($value, JSON_UNESCAPED_UNICODE);
    }

    private function cut(?string $value, int $length = self::MAX_LENGTH): ?string
    {
        return $value === null || mb_strlen($value) <= $length ? $value : mb_substr($value, 0, $length - 1) . '…';
    }
}
