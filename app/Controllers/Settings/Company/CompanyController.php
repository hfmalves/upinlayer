<?php

namespace App\Controllers\Settings\Company;

use App\Controllers\BaseController;
use App\Models\Settings\Company\SettingsCompanyModel;
use App\Models\Clients\ClientsModel;
use App\Models\Plans\PlansModel;
use App\Services\Plans\PlanLimits;
use App\Services\Platform\CompanyDetails;
use App\Services\Files\FileException;

class CompanyController extends BaseController
{
    protected int $tenantId;
    protected SettingsCompanyModel $SettingsCompanyModel;

    public function __construct()
    {
        $this->tenantId = (int) current_tenant_id();
        $this->SettingsCompanyModel = new SettingsCompanyModel();
    }

    public function index()
    {
        $settings = $this->SettingsCompanyModel->first();

        return view('settings/company/index', [
            'company' => (new CompanyDetails())->complete(
                (new ClientsModel())->find($this->tenantId) ?? [],
                $settings ?? [],
            ),
            'inlineSettingsBack' => true,
            'title' => lang('Admin/Settings.company_title'),
            'logoUrl' => company_logo_url($settings['logo'] ?? null),
        ]);
    }

    public function update()
    {
        if ($this->tenantId < 1) {
            return $this->jsonReply(['success' => false, 'message' => lang('Common.access_denied')], 403);
        }
        $rules = [
            'trade_name' => 'permit_empty|max_length[150]',
            'email' => 'permit_empty|valid_email|max_length[150]',
            'phone' => 'permit_empty|max_length[30]',
            'activity_code' => CompanyDetails::ACTIVITY_CODE_RULE,
            'address' => 'permit_empty|max_length[255]',
            'postal_code' => 'permit_empty|max_length[20]',
            'city' => 'permit_empty|max_length[100]',
            'country' => 'permit_empty|max_length[100]',
            'language' => 'required|max_length[10]',
            'timezone' => 'required|max_length[60]',
            'currency_code' => 'required|exact_length[3]',
        ];
        $logoFile = $this->request->getFile('logo_file');
        $hasLogo = $logoFile && $logoFile->getError() !== UPLOAD_ERR_NO_FILE;
        if ($hasLogo) {
            $rules['logo_file'] =
                'uploaded[logo_file]|max_size[logo_file,2048]|is_image[logo_file]|mime_in[logo_file,image/jpeg,image/png,image/webp]|ext_in[logo_file,jpg,jpeg,png,webp]';
        }
        if (!$this->validate($rules)) {
            $errors = $this->fieldErrors([
                'trade_name' => 'Admin/Settings.trade_name',
                'email' => 'Common.email',
                'phone' => 'Common.phone',
                'activity_code' => 'Platform.activity_code',
                'address' => 'Common.address',
                'postal_code' => 'Admin/Settings.postal_code',
                'city' => 'Admin/Settings.city',
                'country' => 'Admin/Settings.country',
                'language' => 'Common.language',
                'timezone' => 'Admin/Settings.timezone',
                'currency_code' => 'Admin/Settings.currency',
                'logo_file' => 'Admin/Settings.logo',
            ]);
            if (isset($errors['logo_file'])) {
                $errors['logo_file'] = lang('Admin/Settings.logo_upload_error');
            }
            if ($this->request->isAJAX()) {
                return $this->jsonReply(
                    [
                        'success' => false,
                        'errors' => $errors,
                        'message' => lang('Admin/Settings.company_save_error'),
                    ],
                    422,
                );
            }

            return redirect()->back()->withInput()->with('errors', $errors);
        }
        // The legal name and the tax number are changed only by the platform.
        $data = [
            'client_id' => $this->tenantId,
            'trade_name' => trim((string) $this->request->getPost('trade_name')) ?: null,
            'email' => trim((string) $this->request->getPost('email')) ?: null,
            'phone' => trim((string) $this->request->getPost('phone')) ?: null,
            'address' => trim((string) $this->request->getPost('address')) ?: null,
            'postal_code' => trim((string) $this->request->getPost('postal_code')) ?: null,
            'city' => trim((string) $this->request->getPost('city')) ?: null,
            'country' => trim((string) $this->request->getPost('country')) ?: null,
            'language' => trim((string) $this->request->getPost('language')),
            'timezone' => trim((string) $this->request->getPost('timezone')),
            'currency_code' => strtoupper(trim((string) $this->request->getPost('currency_code'))),
        ];
        $existing = $this->SettingsCompanyModel->first();
        if (!$existing) {
            $client = (new ClientsModel())->find($this->tenantId);
            $data += ['company_name' => $client['name'], 'tax_number' => $client['vat_number']];
        }
        if ($hasLogo) {
            $directory = FCPATH . 'uploads/company/' . $this->tenantId;
            try {
                service('files')->assertSpace($this->tenantId, (int) $logoFile->getSize());
                if (!is_dir($directory) && !mkdir($directory, 0755, true) && !is_dir($directory)) {
                    throw new \RuntimeException('Unable to create logo directory.');
                }
                $filename = $logoFile->getRandomName();
                $logoFile->move($directory, $filename);
                $data['logo'] = 'uploads/company/' . $this->tenantId . '/' . $filename;
            } catch (FileException $exception) {
                return $this->refuseLogo($exception->getMessage(), 422);
            } catch (\Throwable $exception) {
                log_message('error', 'Company logo upload failed: {message}', ['message' => $exception->getMessage()]);

                return $this->refuseLogo(lang('Admin/Settings.logo_upload_error'), 500);
            }
        }
        try {
            $saved = $existing
                ? $this->SettingsCompanyModel->update((int) $existing['id'], $data)
                : $this->SettingsCompanyModel->insert($data);
            if ($saved === false) {
                throw new \RuntimeException('Unable to save company settings.');
            }
            $activityCode = $this->request->getPost('activity_code');
            (new CompanyDetails())->copyToCompany(
                $this->tenantId,
                $data,
                is_string($activityCode) ? trim($activityCode) : null,
            );
        } catch (\Throwable $exception) {
            log_message('error', 'Company settings save failed: {message}', ['message' => $exception->getMessage()]);
            if (isset($filename) && isset($directory) && is_file($directory . '/' . $filename)) {
                unlink($directory . '/' . $filename);
            }
            if ($this->request->isAJAX()) {
                return $this->jsonReply(
                    ['success' => false, 'message' => lang('Admin/Settings.company_save_error')],
                    500,
                );
            }

            return redirect()
                ->back()
                ->withInput()
                ->with('errors', [lang('Admin/Settings.company_save_error')]);
        }
        if ($hasLogo) {
            $this->removeOldLogo($existing['logo'] ?? null);
        }
        if ($this->request->isAJAX()) {
            return $this->jsonReply([
                'success' => true,
                'message' => lang('Admin/Settings.company_saved'),
                'logoUrl' => company_logo_url($data['logo'] ?? ($existing['logo'] ?? null)),
            ]);
        }

        return redirect()
            ->to(site_url('settings/company'))
            ->with('success', lang('Admin/Settings.company_saved'));
    }

    private function refuseLogo(string $message, int $status)
    {
        return $this->request->isAJAX()
            ? $this->jsonReply(['success' => false, 'message' => $message], $status)
            : redirect()->back()->withInput()->with('errors', [$message]);
    }

    /** The replaced image would keep using the storage of the plan. */
    private function removeOldLogo(?string $logo): void
    {
        $pattern = '~^uploads/company/' . $this->tenantId . '/[\w-]+\.(jpe?g|png|webp)$~Di';
        if ($logo && preg_match($pattern, $logo) && is_file(FCPATH . $logo)) {
            @unlink(FCPATH . $logo);
        }
    }

    private function jsonReply(array $payload, int $status = 200)
    {
        return $this->response
            ->setStatusCode($status)
            ->setHeader('Cache-Control', 'private, no-store')
            ->setJSON($payload + ['csrfName' => csrf_token(), 'csrfToken' => csrf_hash()]);
    }

    public function upgradePlan()
    {
        if (!auth_can('settings.company.update')) {
            return $this->jsonReply(['success' => false, 'message' => lang('Common.access_denied')], 403);
        }
        $input = $this->request->getJSON(true) ?? [];
        if (!$this->validateData($input, ['plan_id' => 'required|is_natural_no_zero'])) {
            return $this->jsonReply(['success' => false, 'message' => lang('Billing.invalid_upgrade')], 422);
        }
        try {
            // Only a request: the plan changes when the platform approves it.
            (new \App\Services\Plans\PlanRequests())->ask($this->tenantId, (int) $input['plan_id'], session('auth.user'));

            return $this->jsonReply(['success' => true, 'message' => lang('Billing.request_sent')]);
        } catch (\InvalidArgumentException $error) {
            return $this->jsonReply(['success' => false, 'message' => lang('Billing.' . $error->getMessage())], 422);
        } catch (\Throwable $error) {
            log_message('error', 'Plan request failed: {message}', ['message' => $error->getMessage()]);

            return $this->jsonReply(['success' => false, 'message' => lang('Billing.upgrade_error')], 409);
        }
    }

    public function cancelPlanRequest()
    {
        try {
            (new \App\Services\Plans\PlanRequests())->cancel($this->tenantId, (string) session('auth.user.name'));
        } catch (\InvalidArgumentException $error) {
            return redirect()->to(site_url('settings/company/plan'))->with('error', lang('Billing.' . $error->getMessage()));
        }

        return redirect()->to(site_url('settings/company/plan'))->with('success', lang('Billing.request_cancelled'));
    }

    public function plan()
    {
        $client = (new ClientsModel())->find($this->tenantId) ?? [];
        $plan = !empty($client['plan_id']) ? (new PlansModel())->find((int) $client['plan_id']) : [];
        $billingHistory = (new \App\Models\Clients\ClientBillingHistoryModel())->forClient($this->tenantId);

        return view('settings/company/plan', [
            'client' => $client,
            'plan' => $plan ?: [],
            'usage' => (new \App\Services\PlanUsageService())->forClient($this->tenantId, $plan ?: []),
            'billingCompany' => $this->SettingsCompanyModel->where('client_id', $this->tenantId)->first() ?? [],
            'title' => lang('Admin/SettingsNavigation.plan_title'),
            'planLimits' => array_map(
                static fn (array $other): string => PlanLimits::text($other, service('modules')->byPlan()[(int) $other['id']] ?? []),
                array_column((new PlansModel())->findAll(), null, 'id'),
            ),
            'planModules' => array_map(
                static fn (array $keys): array => array_values(array_map(
                    static fn (\App\Modules\Module $module): string => $module->name(),
                    array_intersect_key(service('modules')->all(), array_flip($keys)),
                )),
                service('modules')->byPlan(),
            ),
            'upgradePlans' => (new \App\Services\PlanUpgradeService())->available($plan ?: null),
            'planRequest' => model(\App\Models\Plans\PlanRequestsModel::class)->last(),
            'billingHistory' => $billingHistory,
        ]);
    }
}
