<?php

namespace App\Services\Platform;

use App\Models\Clients\ClientsModel;
use App\Models\Settings\Permissions\SettingsPermissionGroupModel;
use App\Models\Settings\Users\SettingsUserGroupModel;
use App\Models\Settings\Users\UserManagementModel;
use App\Models\Users\UsersTokensModel;
use App\Services\Access\AccessProfiles;
use CodeIgniter\Database\BaseConnection;
use InvalidArgumentException;
use RuntimeException;

/**
 * The platform adds, changes and removes the owners of a company. There is always one who can sign in.
 *
 * Every refusal is an InvalidArgumentException whose message is a key of Admin/UserAdmin.ui.
 */
final class CompanyOwners
{
    private UserManagementModel $users;

    public function __construct(private BaseConnection $db)
    {
        $this->users = model(UserManagementModel::class);
    }

    /** Everyone in the company, owners first. */
    public function people(int $clientId): array
    {
        $owners = array_map('intval', array_column($this->owners($clientId), 'id'));
        $people = $this->users->listingForClient($clientId)['data'];
        foreach ($people as &$person) {
            $person['owner'] = in_array($person['id'], $owners, true);
        }
        unset($person);
        usort($people, static fn (array $a, array $b): int => $b['owner'] <=> $a['owner']);

        return $people;
    }

    /** Creates the account, or makes owner the user of the company who already has this email. */
    public function add(int $clientId, string $name, string $email): int
    {
        $email = mb_strtolower($email);
        $existing = $this->db->table('users')->where('email', $email)->get()->getRowArray();
        if ($existing) {
            if ((int) $existing['client_id'] !== $clientId || $existing['deleted_at'] !== null) {
                throw new InvalidArgumentException('email_used');
            }
            $this->promote($clientId, (int) $existing['id']);

            return (int) $existing['id'];
        }

        return $this->together(function () use ($clientId, $name, $email): int {
            $data = ['name' => $name, 'email' => $email, 'status' => 1, 'group_id' => $this->ownerGroup($clientId)];
            $id = $this->users->saveProfile($clientId, 0, $data, 0);
            $this->setRole($clientId, $id, AccessProfiles::OWNER);

            return $id;
        });
    }

    public function promote(int $clientId, int $id): void
    {
        $user = $this->users->userForClient($clientId, $id) ?? throw new InvalidArgumentException('not_found');
        if ($this->isOwner($clientId, $id)) {
            throw new InvalidArgumentException('already_owner');
        }
        $this->together(function () use ($clientId, $id, $user): void {
            if (!$user['status']) {
                $this->users->saveProfile($clientId, $id, ['status' => 1] + $user, 0);
            }
            $this->users->assignGroup($clientId, $id, $this->ownerGroup($clientId));
            $this->setRole($clientId, $id, AccessProfiles::OWNER);
        });
    }

    /**
     * @param array{name:string, email:string, phone:string, status:int} $input
     *
     * @return bool Whether the email changed.
     */
    public function update(int $clientId, int $id, array $input): bool
    {
        $user = $this->owner($clientId, $id);
        if (!$input['status']) {
            $this->requireAnother($clientId, $id);
        }
        $input['email'] = mb_strtolower($input['email']);
        if (!$this->users->emailAvailable($input['email'], $id)) {
            throw new InvalidArgumentException('email_used');
        }
        $emailChanged = strcasecmp($user['email'], $input['email']) !== 0;
        $this->together(function () use ($clientId, $id, $input, $emailChanged): void {
            $this->users->saveProfile($clientId, $id, $input, 0);
            // Links sent to the previous address must stop working.
            if ($emailChanged || !$input['status']) {
                model(UsersTokensModel::class)->revokeAll($id);
            }
        });

        return $emailChanged;
    }

    /** @param int $groupId Access that the user keeps. With 0 the account is disabled. It is never deleted. */
    public function remove(int $clientId, int $id, int $groupId): void
    {
        $user = $this->owner($clientId, $id);
        $this->requireAnother($clientId, $id);
        if ($groupId === $this->ownerGroup($clientId)) {
            throw new InvalidArgumentException('invalid_group');
        }
        $this->together(function () use ($clientId, $id, $groupId, $user): void {
            $this->setRole($clientId, $id, AccessProfiles::DEFAULT_ROLE);
            if ($groupId > 0) {
                $this->users->assignGroup($clientId, $id, $groupId);

                return;
            }
            $this->users->saveProfile($clientId, $id, ['status' => 0] + $user, 0);
            model(SettingsUserGroupModel::class)->forTenant($clientId)->where('user_id', $id)->delete();
            model(UsersTokensModel::class)->revokeAll($id);
        });
    }

    private function owners(int $clientId): array
    {
        return model(ClientsModel::class)->owners($clientId);
    }

    private function isOwner(int $clientId, int $id): bool
    {
        return in_array($id, array_map('intval', array_column($this->owners($clientId), 'id')), true);
    }

    private function owner(int $clientId, int $id): array
    {
        $user = $this->users->userForClient($clientId, $id);
        if (!$user || !$this->isOwner($clientId, $id)) {
            throw new InvalidArgumentException('not_found');
        }

        return $user;
    }

    private function requireAnother(int $clientId, int $id): void
    {
        foreach ($this->owners($clientId) as $owner) {
            if ((int) $owner['id'] !== $id && $owner['status']) {
                return;
            }
        }
        throw new InvalidArgumentException('last_owner');
    }

    private function ownerGroup(int $clientId): int
    {
        $group = model(SettingsPermissionGroupModel::class)
            ->forTenant($clientId)
            ->where('code', AccessProfiles::OWNER)
            ->where('deleted_at', null)
            ->first();

        return (int) ($group['id'] ?? throw new RuntimeException('Company has no owner group.'));
    }

    /** The base role also gives permissions, so it follows the group. */
    private function setRole(int $clientId, int $userId, string $slug): void
    {
        $role = $this->db->table('roles')->where('client_id', $clientId)->where('slug', $slug)->get()->getRowArray();
        if (!$role) {
            throw new RuntimeException('Company has no role ' . $slug . '.');
        }
        $this->db->table('roles_users')->where('user_id', $userId)->delete();
        $this->db
            ->table('roles_users')
            ->insert(['user_id' => $userId, 'role_id' => $role['id'], 'created_at' => date('Y-m-d H:i:s')]);
    }

    /** Everything is saved, or nothing is. */
    private function together(callable $task): mixed
    {
        $this->db->transBegin();
        try {
            $result = $task();
            if (!$this->db->transStatus()) {
                throw new RuntimeException('Owner save failed.');
            }
            $this->db->transCommit();

            return $result;
        } catch (\Throwable $error) {
            $this->db->transRollback();
            throw $error;
        }
    }
}
