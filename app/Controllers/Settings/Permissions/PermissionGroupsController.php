<?php

namespace App\Controllers\Settings\Permissions;

use App\Services\Access\AccessGuard;
use App\Controllers\BaseController;
use App\Controllers\Concerns\AnswersForms;
use App\Models\Settings\Permissions\SettingsPermissionGroupModel;
use App\Models\Settings\Permissions\SettingsPermissionModel;
use App\Models\Settings\Permissions\SettingsPermissionGroupRuleModel;

class PermissionGroupsController extends BaseController
{
    use AnswersForms;

    protected int $tenantId;
    protected SettingsPermissionGroupModel $SettingsPermissionGroupModel;
    protected SettingsPermissionModel $SettingsPermissionModel;
    protected SettingsPermissionGroupRuleModel $SettingsPermissionGroupRuleModel;
    protected $db;

    public function __construct()
    {
        helper('url');
        $this->tenantId = (int) current_tenant_id();
        $this->SettingsPermissionGroupModel = new SettingsPermissionGroupModel();
        $this->SettingsPermissionModel = new SettingsPermissionModel();
        $this->SettingsPermissionGroupRuleModel = new SettingsPermissionGroupRuleModel();
        $this->db = db_connect();
    }

    /** Permissions of modules outside the plan are neither shown nor changed. */
    private function permissionModules(): array
    {
        return service('modules')->permissionModules($this->tenantId);
    }

    /** Entry page: one card per group. */
    public function index()
    {
        // Older links selected the group in the query string.
        $selected = (int) $this->request->getGet('group_id');
        if ($selected > 0) {
            return redirect()->to(site_url('settings/permissions/groups/' . $selected));
        }
        $groups = $this->SettingsPermissionGroupModel
            ->where('deleted_at', null)
            ->orderBy('is_system', 'DESC')
            ->orderBy('name', 'ASC')
            ->findAll();
        $allowed = $this->db
            ->table('settings_permission_group_rules r')
            ->select('r.group_id, COUNT(DISTINCT r.permission_id) AS total')
            ->join('settings_permissions p', 'p.id = r.permission_id', 'inner')
            ->where('r.client_id', $this->tenantId)
            ->where('r.allowed', 1)
            ->where('p.is_active', 1)
            ->where('p.deleted_at', null)
            ->whereIn('p.module', $this->permissionModules())
            ->groupBy('r.group_id')
            ->get()
            ->getResultArray();

        return view('settings/permissions/index', [
            'inlineSettingsBack' => true,
            'title' => lang('Admin/Settings.access_groups'),
            'groups' => $groups,
            'membersByGroup' => $this->members(),
            'allowedCounts' => array_map('intval', array_column($allowed, 'total', 'group_id')),
            'permissionCount' => $this->SettingsPermissionModel
                ->forModules($this->permissionModules())
                ->countAllResults(),
            'initials' => $this->initials(...),
        ]);
    }

    /** Permissions of a single group. */
    public function show(int $groupId)
    {
        $group = $this->getGroup($groupId);
        if (!$group) {
            throw \CodeIgniter\Exceptions\PageNotFoundException::forPageNotFound();
        }
        $permissions = $this->SettingsPermissionModel
            ->forModules($this->permissionModules())
            ->orderBy('sort_order', 'ASC')
            ->findAll();
        $rules = $this->SettingsPermissionGroupRuleModel->where('group_id', $groupId)->findAll();

        return view('settings/permissions/show', [
            'inlineSettingsBack' => true,
            'title' => $group['name'],
            'group' => $group,
            'locked' => $this->lockedReason($group),
            'members' => $this->members($groupId)[$groupId] ?? [],
            'permissions' => $this->groupPermissions($permissions),
            'rules' => array_map('intval', array_column($rules, 'allowed', 'permission_id')),
            'initials' => $this->initials(...),
        ]);
    }

    public function store()
    {
        $data = $this->groupInput();
        if (isset($data['errors'])) {
            return $this->listReply(false, implode(' ', $data['errors']), $data['errors']);
        }
        // Names without Latin letters give no code, so they get a random one.
        $code = url_title($data['name'], '_', true) ?: 'group_' . bin2hex(random_bytes(4));
        if ($this->SettingsPermissionGroupModel->where('code', $code)->first()) {
            $message = lang('Admin/AccessGroups.ui.name_used');

            return $this->listReply(false, $message, ['name' => $message]);
        }
        $groupId = $this->SettingsPermissionGroupModel->insert(
            $data + ['code' => $code, 'is_system' => 0, 'is_active' => 1],
            true,
        );
        if (!$groupId) {
            return $this->listReply(false, lang('Admin/UserAdmin.ui.save_error'));
        }

        return $this->listReply(true, lang('Admin/AccessGroups.ui.created'));
    }

    public function update(int $groupId)
    {
        if (!$this->getGroup($groupId)) {
            return $this->listReply(false, lang('Admin/UserAdmin.ui.invalid_group'));
        }
        $data = $this->groupInput($groupId);
        if (isset($data['errors'])) {
            return $this->listReply(false, implode(' ', $data['errors']), $data['errors']);
        }
        $active = (bool) $this->request->getPost('is_active');
        try {
            $this->guard()->setGroupActive($groupId, $active);
        } catch (\InvalidArgumentException $error) {
            return $this->listReply(false, lang('Admin/UserAdmin.ui.' . $error->getMessage()));
        }
        $saved = $this->SettingsPermissionGroupModel->update($groupId, $data + ['is_active' => (int) $active]);

        return $this->listReply(
            (bool) $saved,
            lang($saved ? 'Admin/UserAdmin.ui.saved' : 'Admin/UserAdmin.ui.save_error'),
        );
    }

    public function delete(int $groupId)
    {
        $group = $this->getGroup($groupId);
        if (!$group) {
            return $this->listReply(false, lang('Admin/UserAdmin.ui.invalid_group'));
        }
        if ((int) $group['is_system'] === 1) {
            return $this->listReply(false, lang('Admin/AccessGroups.ui.system_locked'));
        }
        $users = $this->db
            ->table('settings_user_groups')
            ->where('client_id', $this->tenantId)
            ->where('group_id', $groupId)
            ->countAllResults();
        if ($users > 0) {
            return $this->listReply(false, lang('Admin/AccessGroups.ui.has_members'));
        }
        $this->SettingsPermissionGroupModel->delete($groupId);

        return $this->listReply(true, lang('Admin/AccessGroups.ui.deleted'));
    }

    /** @return array{name:string,description:?string}|array{errors:array<string,string>} */
    private function groupInput(int $groupId = 0): array
    {
        $input = [
            'name' => trim((string) $this->request->getPost('name')),
            'description' => trim((string) $this->request->getPost('description')),
        ];
        if (!$this->validateData($input, ['name' => 'required|max_length[120]', 'description' => 'max_length[1000]'])) {
            return ['errors' => $this->fieldErrors(['name' => 'Common.name', 'description' => 'Common.description'])];
        }
        $used = $this->SettingsPermissionGroupModel->where('name', $input['name'])->where('id !=', $groupId)->first();
        if ($used) {
            return ['errors' => ['name' => lang('Admin/AccessGroups.ui.name_used')]];
        }

        return ['name' => $input['name'], 'description' => $input['description'] ?: null];
    }

    /** @param array<string, string> $errors Message by field. */
    private function listReply(bool $success, string $message, array $errors = [])
    {
        return $success
            ? $this->done('settings/permissions', $message)
            : $this->refuse('settings/permissions', $message, [], $errors);
    }

    /** @return array<int, list<string>> Member names by group. */
    private function members(?int $groupId = null): array
    {
        $query = $this->db
            ->table('settings_user_groups sug')
            ->select('sug.group_id, u.id, u.name')
            ->distinct()
            ->join('users u', 'u.id = sug.user_id AND u.client_id = sug.client_id', 'inner')
            ->where('sug.client_id', $this->tenantId)
            ->where('sug.deleted_at', null)
            ->where('u.deleted_at', null)
            ->orderBy('u.name');
        if ($groupId !== null) {
            $query->where('sug.group_id', $groupId);
        }
        $result = [];
        foreach ($query->get()->getResultArray() as $row) {
            $result[(int) $row['group_id']][] = (string) $row['name'];
        }

        return $result;
    }

    private function initials(string $name): string
    {
        $parts = preg_split('/\s+/u', trim($name), -1, PREG_SPLIT_NO_EMPTY);

        return mb_strtoupper(
            mb_substr($parts[0] ?? '', 0, 1) . (count($parts) > 1 ? mb_substr(end($parts), 0, 1) : ''),
        );
    }

    public function saveRules(int $groupId)
    {
        $group = $this->getGroup($groupId);
        if (!$group) {
            return $this->rulesReply(false, lang('Admin/UserAdmin.ui.invalid_group'), $groupId, 404);
        }
        $allowedIds = array_map('intval', (array) $this->request->getPost('permissions'));
        $permissions = $this->SettingsPermissionModel->forModules($this->permissionModules())->findAll();
        $current = array_column(
            $this->SettingsPermissionGroupRuleModel->where('group_id', $groupId)->findAll(),
            'allowed',
            'permission_id',
        );
        $changedKeys = [];
        foreach ($permissions as $permission) {
            $allowed = in_array((int) $permission['id'], $allowedIds, true);
            if ($allowed !== (bool) ($current[$permission['id']] ?? false)) {
                $changedKeys[] = $permission['permission_key'];
            }
        }
        try {
            $this->guard()->saveGroupRules($groupId, $changedKeys);
        } catch (\InvalidArgumentException $error) {
            return $this->rulesReply(false, lang('Admin/UserAdmin.ui.' . $error->getMessage()), $groupId, 422);
        }
        $before = $after = [];
        $this->db->transBegin();
        try {
            foreach ($permissions as $permission) {
                $permissionId = (int) $permission['id'];
                $existing = $this->SettingsPermissionGroupRuleModel
                    ->where('group_id', $groupId)
                    ->where('permission_id', $permissionId)
                    ->first();
                $data = [
                    'group_id' => $groupId,
                    'permission_id' => $permissionId,
                    'allowed' => (int) in_array($permissionId, $allowedIds, true),
                ];
                $saved = $existing
                    ? $this->SettingsPermissionGroupRuleModel->update((int) $existing['id'], $data)
                    : $this->SettingsPermissionGroupRuleModel->insert($data);
                $before[$permission['permission_key']] = (int) ($existing['allowed'] ?? 0);
                $after[$permission['permission_key']] = $data['allowed'];
                if ($saved === false) {
                    throw new \RuntimeException('Group permissions save failed.');
                }
            }
            if (!$this->db->transStatus()) {
                throw new \RuntimeException('Group permissions save failed.');
            }
            $this->db->transCommit();
            $changes = service('audit')->diff($before, $after);
            if ($changes) {
                service('audit')->record(
                    'permissions_changed',
                    'settings_permission_groups',
                    $groupId,
                    $changes,
                    $group['name'],
                );
            }
            service('roles')->refreshSession((int) auth_user()['id']);

            return $this->rulesReply(true, lang('Admin/UserAdmin.ui.saved'), $groupId);
        } catch (\Throwable $error) {
            $this->db->transRollback();
            log_message('error', 'Group permissions save failed: {message}', ['message' => $error->getMessage()]);

            return $this->rulesReply(false, lang('Admin/UserAdmin.ui.save_error'), $groupId, 500);
        }
    }

    private function guard(): AccessGuard
    {
        return new AccessGuard($this->tenantId, (int) auth_user()['id']);
    }

    /** Why the group cannot be changed by this user, as a key of Admin/UserAdmin.ui. */
    private function lockedReason(array $group): ?string
    {
        try {
            $this->guard()->changeGroup((int) $group['id']);

            return null;
        } catch (\InvalidArgumentException $error) {
            return $error->getMessage();
        }
    }

    private function rulesReply(bool $success, string $message, int $groupId, int $status = 200)
    {
        if ($this->request->isAJAX()) {
            return $this->response
                ->setStatusCode($status)
                ->setHeader('Cache-Control', 'private, no-store')
                ->setJSON([
                    'success' => $success,
                    'message' => $message,
                    'csrfName' => csrf_token(),
                    'csrfToken' => csrf_hash(),
                ]);
        }

        return redirect()
            ->to(site_url('settings/permissions/groups/' . $groupId))
            ->with($success ? 'success' : 'error', $message);
    }

    private function getGroup(int $groupId): ?array
    {
        return $this->SettingsPermissionGroupModel->where('deleted_at', null)->find($groupId);
    }

    private function groupPermissions(array $permissions): array
    {
        $grouped = [];
        foreach (\App\Services\Access\PermissionCatalog::ordered($permissions) as $permission) {
            $module = $permission['module'];
            $area = $permission['area'] ?: $module;
            $labels = \App\Services\Access\PermissionCatalog::labels($permission);
            $grouped[$module] ??= ['name' => $labels['module'], 'permissions' => [], 'rows' => []];
            $grouped[$module]['rows'][$area] ??= ['name' => $labels['area'], 'actions' => []];
            $grouped[$module]['permissions'][] = $permission;
            $grouped[$module]['rows'][$area]['actions'][$permission['action']] = $permission;
        }

        return $grouped;
    }
}
