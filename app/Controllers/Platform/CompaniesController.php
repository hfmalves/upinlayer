<?php

namespace App\Controllers\Platform;

use App\Models\Clients\ClientsModel;
use App\Models\Plans\PlansModel;
use App\Models\Settings\Company\SettingsCompanyModel;
use App\Models\Settings\Permissions\SettingsPermissionGroupModel;
use App\Services\Access\AccessProfiles;
use App\Services\Platform\CompanyDetails;
use App\Services\Platform\CompanyOwners;
use App\Services\Platform\TenantData;
use App\Services\Platform\TenantProvisioner;
use App\Services\Plans\PlanRequests;
use App\Services\UserInvitationService;
use CodeIgniter\Exceptions\PageNotFoundException;

class CompaniesController extends PlatformController
{
    private const PER_PAGE = 20;

    private function companies(): ClientsModel
    {
        return model(ClientsModel::class);
    }

    public function index()
    {
        $filters = [
            'q' => trim((string) $this->request->getGet('q')),
            'plan' => (int) $this->request->getGet('plan'),
            'status' => (string) $this->request->getGet('status'),
        ];
        $rows = $this->companies()->directory($filters)->paginate(self::PER_PAGE);

        return view('platform/companies/index', [
            'title' => lang('Platform.companies'),
            'companies' => $rows,
            'filters' => $filters,
            'pager' => $this->companies()->pager,
            'plans' => $this->plans(),
        ]);
    }

    public function store()
    {
        $input = $this->input(['name', 'plan_id', 'owner_name', 'owner_email']);
        $rules = [
            'name' => 'required|max_length[150]',
            'plan_id' => 'required|is_natural_no_zero',
            'owner_name' => 'required|max_length[150]',
            'owner_email' => 'required|valid_email|max_length[150]',
        ];
        if (!$this->validateData($input, $rules)) {
            $errors = $this->fieldErrors([
                'name' => 'Platform.name',
                'plan_id' => 'Platform.plan',
                'owner_name' => 'Platform.owner_name',
                'owner_email' => 'Platform.owner_email',
            ]);

            return $this->refuse('admin', implode(' ', $errors), $input, $errors);
        }
        try {
            $created = (new TenantProvisioner(db_connect()))->create(
                ['name' => $input['name'], 'plan_id' => (int) $input['plan_id']],
                ['name' => $input['owner_name'], 'email' => $input['owner_email']],
            );
        } catch (\InvalidArgumentException $error) {
            $key = $error->getMessage();
            $message = lang('Platform.' . $key);
            $field = ['email_used' => 'owner_email', 'invalid_plan' => 'plan_id'][$key] ?? null;

            return $this->refuse('admin', $message, $input, $field === null ? [] : [$field => $message]);
        } catch (\Throwable $error) {
            log_message('error', 'Company creation failed: {message}', ['message' => $error->getMessage()]);

            return $this->refuse('admin', lang('Platform.save_error'), $input);
        }
        service('audit')->record(
            'create',
            'clients',
            $created['client_id'],
            [
                'name' => [null, $input['name']],
                'plan_id' => [null, $this->planName((int) $input['plan_id'])],
                'owner' => [null, $input['owner_email']],
            ],
            $input['name'],
            $created['client_id'],
        );
        $inviteError = (new UserInvitationService())->send($created['client_id'], $created['user_id']);

        return $this->done(
            'admin/companies/' . $created['client_id'],
            lang($inviteError ? 'Platform.created_no_invite' : 'Platform.created'),
            $inviteError !== null,
        );
    }

    public function show(int $id)
    {
        $company = $this->company($id);
        $settings = model(SettingsCompanyModel::class)->forTenant($id)->first();

        return view('platform/companies/show', [
            'title' => $company['name'],
            'company' => (new CompanyDetails())->complete($company, $settings ?? []),
            'plans' => $this->plans((int) $company['plan_id']),
            'people' => (new CompanyOwners(db_connect()))->people($id),
            'groups' => $this->otherGroups($id),
            'domains' => service('domains')->all($id),
        ]);
    }

    public function update(int $id)
    {
        $company = $this->company($id);
        $rules = [
            'name' => 'required|max_length[150]',
            'email' => 'permit_empty|valid_email|max_length[150]',
            'phone' => 'permit_empty|max_length[30]',
            'vat_number' => 'permit_empty|max_length[30]',
            'activity_code' => CompanyDetails::ACTIVITY_CODE_RULE,
            'address' => 'permit_empty|max_length[255]',
            'postal_code' => 'permit_empty|max_length[20]',
            'city' => 'permit_empty|max_length[100]',
            'country' => 'permit_empty|max_length[100]',
            'plan_id' => 'required|is_natural_no_zero|is_not_unique[plans.id]',
            'plan_start_date' => 'permit_empty|valid_date[Y-m-d]',
            'plan_end_date' => 'permit_empty|valid_date[Y-m-d]',
        ];
        $input = $this->input(array_keys($rules));
        // Saved with the settings of the company, and only when the form has them.
        $settingRules = [
            'trade_name' => 'permit_empty|max_length[150]',
            'language' => 'in_list[' . implode(',', array_keys(CompanyDetails::LANGUAGES)) . ']',
            'timezone' => 'in_list[' . implode(',', CompanyDetails::TIMEZONES) . ']',
            'currency_code' => 'in_list[' . implode(',', CompanyDetails::CURRENCIES) . ']',
        ];
        $sent = fn (string $field): bool => is_string($this->request->getPost($field));
        $settingRules = array_filter($settingRules, $sent, ARRAY_FILTER_USE_KEY);
        $own = $this->input(array_keys($settingRules));
        if (!$this->validateData($input + $own, $rules + $settingRules)) {
            $labels = ['plan_id' => 'plan', 'plan_start_date' => 'plan_start', 'plan_end_date' => 'plan_end'];
            $labels += array_combine(array_keys($rules), array_keys($rules));
            $labels = array_map(static fn (string $key): string => 'Platform.' . $key, $labels);
            $errors = $this->fieldErrors(
                [
                    'name' => 'Admin/Settings.company_name',
                    'city' => 'Admin/Settings.city',
                    'trade_name' => 'Admin/Settings.trade_name',
                    'language' => 'Common.language',
                    'timezone' => 'Admin/Settings.timezone',
                    'currency_code' => 'Admin/Settings.currency',
                ] + $labels,
            );

            return $this->refuse('admin/companies/' . $id, implode(' ', $errors), $input + $own, $errors);
        }
        if (
            $input['plan_start_date'] &&
            $input['plan_end_date'] &&
            $input['plan_end_date'] < $input['plan_start_date']
        ) {
            $message = lang('Platform.invalid_dates');

            return $this->refuse('admin/companies/' . $id, $message, $input + $own, ['plan_end_date' => $message]);
        }
        $country = $input['country'];
        $input = array_map(static fn ($value) => $value === '' ? null : $value, $input);
        // The only one of these columns that cannot be null.
        $input['country'] = $country;
        $changes = service('audit')->diff($company, $input);
        $db = db_connect();
        $db->transBegin();
        try {
            $saved = $this->companies()->update($id, $input);
            (new CompanyDetails())->copyToSettings($id, array_filter($input, $sent, ARRAY_FILTER_USE_KEY), $own);
            $saved = $saved && $db->transStatus() && $db->transCommit();
        } catch (\Throwable $error) {
            log_message('error', 'Company save failed: {message}', ['message' => $error->getMessage()]);
            $saved = false;
        }
        if (!$saved) {
            $db->transRollback();
        }
        if (isset($changes['plan_id'])) {
            $changes['plan_id'] = [$company['plan_name'], $this->planName((int) $input['plan_id'])];
        }
        if ($saved && isset($changes['plan_id'])) {
            (new PlanRequests())->settle($id, (int) $input['plan_id'], (string) session('platform_admin.name'));
        }
        if ($saved && $changes) {
            service('audit')->record('update', 'clients', $id, $changes, $input['name'], $id);
        }

        return $saved
            ? $this->done('admin/companies/' . $id, lang('Platform.saved'))
            : $this->refuse('admin/companies/' . $id, lang('Platform.save_error'), $input);
    }

    public function status(int $id)
    {
        $company = $this->company($id);
        $active = $this->request->getPost('status') === '1';
        $saved = $this->companies()->update($id, ['status' => (int) $active]);
        if ($saved && (bool) $company['status'] !== $active) {
            service('audit')->record($active ? 'activated' : 'deactivated', 'clients', $id, [], $company['name'], $id);
        }

        return $saved
            ? $this->done('admin/companies/' . $id, lang('Platform.' . ($active ? 'activated' : 'deactivated')))
            : $this->refuse('admin/companies/' . $id, lang('Platform.save_error'));
    }

    public function export(int $id)
    {
        $company = $this->company($id);
        try {
            $file = (new TenantData(db_connect()))->export($id);
        } catch (\Throwable $error) {
            log_message('error', 'Company export failed: {message}', ['message' => $error->getMessage()]);

            return $this->refuse('admin/companies/' . $id, lang('Platform.export_error'));
        }
        register_shutdown_function(static fn () => @unlink($file));
        service('audit')->record('exported', 'clients', $id, [], $company['name'], $id);

        return $this->response
            ->download($file, null)
            ->setFileName($company['slug'] . '-' . date('Y-m-d') . '.zip')
            ->setHeader('Cache-Control', 'private, no-store');
    }

    public function delete(int $id)
    {
        $company = $this->company($id);
        $page = 'admin/companies/' . $id;
        if (trim((string) $this->request->getPost('confirm_name')) !== trim($company['name'])) {
            $message = lang('Platform.delete_wrong_name');

            return $this->refuse($page, $message, [], ['confirm_name' => $message]);
        }
        try {
            $complete = (new TenantData(db_connect()))->delete($id);
        } catch (\InvalidArgumentException $error) {
            return $this->refuse($page, lang('Platform.' . $error->getMessage()));
        } catch (\Throwable $error) {
            log_message('error', 'Company deletion failed: {message}', ['message' => $error->getMessage()]);

            return $this->refuse($page, lang('Platform.delete_error'));
        }
        // Kept without a company, as proof of the deletion.
        service('audit')->record('delete', 'clients', $id, [], $company['name']);

        return $this->done(
            'admin',
            lang($complete ? 'Platform.deleted' : 'Platform.deleted_files_left'),
            !$complete,
        );
    }

    public function invite(int $id, int $userId)
    {
        $this->company($id);
        if (!in_array($userId, array_map('intval', array_column($this->companies()->owners($id), 'id')), true)) {
            throw PageNotFoundException::forPageNotFound();
        }
        $error = (new UserInvitationService())->send($id, $userId);

        return $error === null
            ? $this->done('admin/companies/' . $id, lang('Admin/UserAdmin.ui.invite_sent'))
            : $this->refuse('admin/companies/' . $id, lang('Admin/UserAdmin.ui.' . $error));
    }

    private function company(int $id): array
    {
        return $this->companies()->directory()->where('clients.id', $id)->first() ??
            throw PageNotFoundException::forPageNotFound();
    }

    /** Access that an owner can keep after being removed. */
    private function otherGroups(int $id): array
    {
        return model(SettingsPermissionGroupModel::class)
            ->forTenant($id)
            ->where('is_active', 1)
            ->where('deleted_at', null)
            ->where('code !=', AccessProfiles::OWNER)
            ->orderBy('name')
            ->findAll();
    }

    private function planName(int $id): ?string
    {
        return model(PlansModel::class)->find($id)['name'] ?? null;
    }

    /** Plans on offer, plus the current one even when it was withdrawn. */
    private function plans(int $currentId = 0): array
    {
        return model(PlansModel::class)
            ->where('deleted_at', null)
            ->groupStart()
            ->where('is_active', 1)
            ->orWhere('id', $currentId)
            ->groupEnd()
            ->orderBy('sort_order')
            ->findAll();
    }

    private function input(array $fields): array
    {
        $result = [];
        foreach ($fields as $field) {
            $result[$field] = trim((string) $this->request->getPost($field));
        }

        return $result;
    }
}
