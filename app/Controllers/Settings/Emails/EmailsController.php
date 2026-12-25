<?php

namespace App\Controllers\Settings\Emails;

use App\Controllers\BaseController;
use App\Models\Settings\Emails\EmailTemplateAdminModel;

class EmailsController extends BaseController
{
    private function repository(): EmailTemplateAdminModel
    {
        return model(EmailTemplateAdminModel::class);
    }

    private function reply(array $data, int $status = 200)
    {
        return $this->response
            ->setStatusCode($status)
            ->setHeader('Cache-Control', 'private, no-store')
            ->setJSON($data + ['csrfToken' => csrf_hash()]);
    }

    public function index()
    {
        $clientId = (int) current_tenant_id();
        if ($clientId < 1) {
            throw \CodeIgniter\Exceptions\PageNotFoundException::forPageNotFound();
        }
        $locales = config(\Config\App::class)->supportedLocales;
        $labels = lang('Admin/EmailEditor.ui');
        foreach (
            [
                'emails_title',
                'sender_name',
                'sender_email',
                'reply_email',
                'email_templates',
                'email_templates_description',
                'subject',
                'state',
                'active_template',
                'available_variables',
            ] as $key
        ) {
            $labels[$key] = lang('Admin/Settings.' . $key);
        }
        $sender = $this->repository()->senderForClient($clientId, $locales);
        // The older 'settings' templates are never sent, so they stay stored but out of the list.
        $templates = array_values(
            array_filter(
                $this->repository()->listingForClient($clientId, $this->request->getLocale()),
                static fn ($template) => $template['source'] === 'email',
            ),
        );
        $locale = in_array($this->request->getLocale(), $locales, true) ? $this->request->getLocale() : $locales[0];
        $config = [
            'signatures' => $sender['signatures'],
            'locale' => $locale,
            'labels' => $labels,
            'updateUrl' => site_url('settings/emails/update'),
            'templatesUrl' => site_url('settings/emails/templates'),
            'editorUrl' => base_url('dist/js/rich-text-editor.js'),
            'defaultEmail' => config(\Config\Email::class)->fromEmail,
            'csrfHeader' => csrf_header(),
            'csrfToken' => csrf_hash(),
            'canEdit' => auth_can('settings.emails.update'),
        ];

        return view('settings/emails/index', [
            'title' => $labels['emails_title'],
            'inlineSettingsBack' => true,
            'labels' => $labels,
            'sender' => $sender,
            'locales' => $locales,
            'activeLocale' => $locale,
            'templates' => $templates,
            'config' => json_encode(
                $config,
                JSON_UNESCAPED_UNICODE |
                    JSON_HEX_TAG |
                    JSON_HEX_AMP |
                    JSON_HEX_APOS |
                    JSON_HEX_QUOT |
                    JSON_THROW_ON_ERROR,
            ),
        ]);
    }

    public function template(string $source, string $code)
    {
        $clientId = (int) current_tenant_id();
        if ($clientId < 1) {
            return $this->reply(['success' => false], 403);
        }
        try {
            $variants = $this->repository()->variantsForClient($clientId, $source, $code);
        } catch (\InvalidArgumentException) {
            $variants = [];
        }

        return $variants
            ? $this->reply(['success' => true, 'variants' => $variants])
            : $this->reply(['success' => false, 'message' => lang('Admin/EmailEditor.ui.not_found')], 404);
    }

    public function update()
    {
        $input = $this->request->getJSON(true) ?? [];
        $rules = [
            'sender_name' => 'required|max_length[150]',
            'sender_email' => 'permit_empty|valid_email|max_length[190]',
            'reply_to_email' => 'permit_empty|valid_email|max_length[190]',
        ];
        if (!$this->validateData($input, $rules)) {
            $errors = $this->fieldErrors([
                'sender_name' => 'Admin/EmailEditor.ui.sender_name',
                'sender_email' => 'Admin/EmailEditor.ui.sender_email',
                'reply_to_email' => 'Admin/EmailEditor.ui.reply_email',
            ]);

            return $this->reply(['success' => false, 'message' => implode(' ', $errors), 'errors' => $errors], 422);
        }
        if (!is_array($input['signatures'] ?? null)) {
            return $this->reply(['success' => false, 'message' => lang('Admin/EmailEditor.ui.save_error')], 422);
        }
        foreach ($input['signatures'] as $locale => $signature) {
            if (
                !in_array($locale, config(\Config\App::class)->supportedLocales, true) ||
                !is_string($signature) ||
                strlen($signature) > 20000
            ) {
                return $this->reply(['success' => false, 'message' => lang('Admin/EmailEditor.ui.save_error')], 422);
            }
        }
        $input += ['sender_email' => '', 'reply_to_email' => ''];

        return $this->persist(fn () => $this->repository()->saveSenderForClient((int) current_tenant_id(), $input));
    }

    public function saveTemplate(string $source, string $code)
    {
        $input = $this->request->getJSON(true) ?? [];
        $translations = $input['translations'] ?? null;
        if (
            !is_array($translations) ||
            !$translations ||
            count($translations) > count(config(\Config\App::class)->supportedLocales)
        ) {
            return $this->reply(['success' => false, 'message' => lang('Admin/EmailEditor.ui.save_error')], 422);
        }
        foreach ($translations as $locale => $data) {
            if (
                !is_array($data) ||
                !in_array($locale, config(\Config\App::class)->supportedLocales, true) ||
                !is_string($data['subject'] ?? null) ||
                trim($data['subject']) === '' ||
                mb_strlen($data['subject']) > 255 ||
                !is_string($data['body_html'] ?? null) ||
                trim($data['body_html']) === '' ||
                strlen($data['body_html']) > 500000 ||
                !is_bool($data['is_active'] ?? null)
            ) {
                return $this->reply(['success' => false, 'message' => lang('Admin/EmailEditor.ui.save_error')], 422);
            }
        }

        return $this->persist(
            fn () => $this->repository()->saveTemplateForClient(
                (int) current_tenant_id(),
                $source,
                $code,
                $translations,
            ),
        );
    }

    // Preserve the old endpoint without permitting writes to another client's template.
    public function updateTemplate(int $id)
    {
        $clientId = (int) current_tenant_id();
        if ($clientId < 1) {
            return $this->reply(['success' => false], 403);
        }
        $row = model(\App\Models\Settings\Emails\SettingsEmailTemplatesModel::class)->find($id);
        if (!$row) {
            return $this->reply(['success' => false, 'message' => lang('Admin/EmailEditor.ui.not_found')], 404);
        }
        $input = $this->request->getPost();
        if (!$this->validateData($input, ['subject' => 'required|max_length[255]', 'body_html' => 'required'])) {
            return $this->reply(['success' => false, 'message' => lang('Admin/EmailEditor.ui.save_error')], 422);
        }

        return $this->persist(
            fn () => $this->repository()->saveTemplateForClient($clientId, 'settings', $row['code'], [
                $row['locale'] => [
                    'subject' => $input['subject'],
                    'body_html' => $input['body_html'],
                    'is_active' => !empty($input['is_active']),
                ],
            ]),
        );
    }

    private function persist(callable $operation)
    {
        if ((int) current_tenant_id() < 1 || !auth_can('settings.emails.update')) {
            return $this->reply(['success' => false], 403);
        }
        try {
            $operation();

            return $this->reply(['success' => true, 'message' => lang('Admin/EmailEditor.ui.saved')]);
        } catch (\InvalidArgumentException) {
            return $this->reply(['success' => false, 'message' => lang('Admin/EmailEditor.ui.not_found')], 422);
        } catch (\Throwable $error) {
            log_message('error', 'Email settings save failed: {message}', ['message' => $error->getMessage()]);

            return $this->reply(['success' => false, 'message' => lang('Admin/EmailEditor.ui.save_error')], 500);
        }
    }
}
