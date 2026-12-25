<?php

namespace App\Services\Access;

use App\Models\Settings\Permissions\SettingsPermissionGroupModel;
use App\Models\Settings\Permissions\SettingsPermissionGroupRuleModel;
use App\Models\Settings\Permissions\SettingsPermissionModel;
use App\Models\Settings\Users\SettingsUserGroupModel;
use App\Models\Settings\Users\SettingsUserPermissionOverrideModel;
use InvalidArgumentException;

/**
 * Rules about who can change the access of whom. Having permission to edit users or groups is not enough:
 * nobody changes their own access or gives away more than they have, and only owners manage owners.
 *
 * Every refusal is an InvalidArgumentException whose message is a key of Admin/UserAdmin.ui.
 */
class AccessGuard
{
    public function __construct(private int $clientId, private int $actorId)
    {
    }

    /** Editing the account of someone else: their data, state or first password. */
    public function manageUser(int $userId): void
    {
        if ($userId === $this->actorId) {
            return;
        }
        if ($this->isOwner($userId) && !$this->isOwner($this->actorId)) {
            throw new InvalidArgumentException('owner_only');
        }
        // Changing the email of an account is enough to take it over.
        $this->requireHeld(array_keys(array_filter(service('roles')->permissions($userId, true))));
    }

    public function assignGroup(int $userId, int $groupId): void
    {
        $current = $this->groupOf($userId);
        if ((int) ($current['id'] ?? 0) === $groupId) {
            return;
        }
        $this->changeAccessOf($userId);
        $group = $this->group($groupId);
        if ($group === null) {
            throw new InvalidArgumentException('invalid_group');
        }
        if ($group['code'] === AccessProfiles::OWNER) {
            if (!$this->isOwner($this->actorId)) {
                throw new InvalidArgumentException('owner_only');
            }

            return;
        }
        $this->requireHeld($this->groupPermissions($groupId));
    }

    /** @param array<int|string, mixed> $overrides Choice by permission id: inherit, 1 or 0. */
    public function saveOverrides(int $userId, array $overrides): void
    {
        $this->changeAccessOf($userId);
        if ($this->isOwner($userId)) {
            throw new InvalidArgumentException('owner_locked');
        }
        $rows = model(SettingsUserPermissionOverrideModel::class)
            ->forTenant($this->clientId)
            ->where('user_id', $userId)
            ->where('deleted_at', null)
            ->findAll();
        $current = array_column($rows, 'allowed', 'permission_id');
        $changed = [];
        foreach ($overrides as $permissionId => $value) {
            if ((string) $value !== (string) ($current[$permissionId] ?? 'inherit')) {
                $changed[] = (int) $permissionId;
            }
        }
        // A choice left out of the request is removed, which is also a change.
        $changed = array_merge($changed, array_keys(array_diff_key($current, $overrides)));
        $this->requireHeld($this->permissionKeys($changed));
    }

    /** @param list<string> $changedKeys Permissions switched on or off. */
    public function saveGroupRules(int $groupId, array $changedKeys): void
    {
        $this->changeGroup($groupId);
        $this->requireHeld($changedKeys);
    }

    public function setGroupActive(int $groupId, bool $active): void
    {
        $group = $this->group($groupId);
        if ($group === null) {
            throw new InvalidArgumentException('invalid_group');
        }
        if ((bool) $group['is_active'] === $active) {
            return;
        }
        // An owner group that was deactivated in the past can always be switched on again.
        if ($group['code'] === AccessProfiles::OWNER && $active) {
            return;
        }
        $this->changeGroup($groupId);
        $this->requireHeld($this->groupPermissions($groupId));
    }

    /** Whether a rule would let the action through. Used to disable fields. */
    public function allows(string $rule, mixed ...$arguments): bool
    {
        try {
            $this->{$rule}(...$arguments);

            return true;
        } catch (InvalidArgumentException) {
            return false;
        }
    }

    public function changeAccessOf(int $userId): void
    {
        if ($userId === $this->actorId) {
            throw new InvalidArgumentException('self_access');
        }
        $this->manageUser($userId);
    }

    public function changeGroup(int $groupId): void
    {
        $group = $this->group($groupId);
        if ($group === null) {
            throw new InvalidArgumentException('invalid_group');
        }
        if ($group['code'] === AccessProfiles::OWNER) {
            throw new InvalidArgumentException('owner_locked');
        }
        if ((int) ($this->groupOf($this->actorId)['id'] ?? 0) === $groupId) {
            throw new InvalidArgumentException('self_access');
        }
    }

    public function isOwner(int $userId): bool
    {
        return ($this->groupOf($userId)['code'] ?? null) === AccessProfiles::OWNER;
    }

    /** @param list<string> $keys */
    private function requireHeld(array $keys): void
    {
        $held = service('roles')->permissions($this->actorId, true);
        foreach ($keys as $key) {
            if (empty($held[$key])) {
                throw new InvalidArgumentException('insufficient_access');
            }
        }
    }

    private function group(int $groupId): ?array
    {
        return model(SettingsPermissionGroupModel::class)
            ->forTenant($this->clientId)
            ->where('deleted_at', null)
            ->find($groupId);
    }

    private function groupOf(int $userId): ?array
    {
        $assignment = model(SettingsUserGroupModel::class)
            ->forTenant($this->clientId)
            ->where('user_id', $userId)
            ->where('deleted_at', null)
            ->first();

        return $assignment ? $this->group((int) $assignment['group_id']) : null;
    }

    /** @return list<string> */
    private function groupPermissions(int $groupId): array
    {
        $rules = model(SettingsPermissionGroupRuleModel::class)
            ->forTenant($this->clientId)
            ->where('group_id', $groupId)
            ->where('allowed', 1)
            ->where('deleted_at', null)
            ->findAll();

        return $this->permissionKeys(array_map('intval', array_column($rules, 'permission_id')));
    }

    /**
     * Only permissions in use by the company: the ones of modules outside its plan give nothing.
     *
     * @param list<int> $ids
     *
     * @return list<string>
     */
    private function permissionKeys(array $ids): array
    {
        $permissions = model(SettingsPermissionModel::class)
            ->forModules(service('modules')->permissionModules($this->clientId))
            ->whereIn('id', $ids ?: [0])
            ->findAll();

        return array_column($permissions, 'permission_key');
    }
}
