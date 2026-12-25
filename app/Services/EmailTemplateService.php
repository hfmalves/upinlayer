<?php

namespace App\Services;

use App\Models\Emails\EmailsModel;
use App\Models\Settings\Emails\SettingsEmailsModel;
use App\Models\Settings\Emails\SettingsEmailSignaturesModel;

class EmailTemplateService
{
    protected $EmailsModel;
    protected $email;

    public function __construct()
    {
        $this->EmailsModel = model(EmailsModel::class);
        $this->email = service('email');
    }

    public function send($to, $slug, array $data = [], ?int $clientId = null, ?string $locale = null)
    {
        $locale ??= service('request')->getLocale();
        $template = null;
        foreach (array_unique([$locale, config(\Config\App::class)->defaultLocale, 'pt']) as $candidate) {
            foreach ($clientId !== null ? [$clientId, null] : [null] as $templateClientId) {
                $template = $this->EmailsModel
                    ->where('slug', $slug)
                    ->where('client_id', $templateClientId)
                    ->where('locale', $candidate)
                    ->where('is_active', 1)
                    ->first();
                if ($template) {
                    break 2;
                }
            }
        }

        if (!$template) {
            throw new \Exception("Template não encontrado: {$slug}");
        }

        // validar variáveis obrigatórias
        $vars = json_decode($template['variables'], true) ?? [];
        foreach ($vars as $v) {
            if (!array_key_exists($v, $data)) {
                throw new \Exception("Falta variável: {$v}");
            }
        }

        // substituir {{var}}
        $body = $this->parse($template['body_html'], $data);

        $settings = [];
        if ($clientId !== null) {
            $settings = model(SettingsEmailsModel::class)->forTenant($clientId)->first() ?? [];
            // Match the signature to the language of the resolved template, including fallback.
            $signature = model(SettingsEmailSignaturesModel::class)
                ->forTenant($clientId)
                ->where('locale', $template['locale'])
                ->first();
            $signatureHtml = $signature['signature_html'] ?? '';
            if ($signature === null && $template['locale'] === 'pt') {
                $signatureHtml = $settings['email_signature'] ?? '';
            }
            if (trim($signatureHtml) !== '') {
                $footer = '<div class="email-signature">' . $signatureHtml . '</div>';
                $body =
                    stripos($body, '</body>') !== false
                        ? preg_replace_callback('~</body>~i', static fn () => $footer . '</body>', $body, 1)
                        : $body . $footer;
            }
        }

        $emailConfig = config(\Config\Email::class);
        $senderEmail =
            trim((string) ($settings['sender_email'] ?? '')) ?: ($emailConfig->fromEmail ?: 'test@local.com');
        $senderName = trim((string) ($settings['sender_name'] ?? '')) ?: ($emailConfig->fromName ?: brand()->name);

        $this->email->clear();
        $this->email->setMailType('html');
        $this->email->setFrom($senderEmail, $senderName);
        if (trim((string) ($settings['reply_to_email'] ?? '')) !== '') {
            $this->email->setReplyTo($settings['reply_to_email']);
        }
        $this->email->setTo($to);
        // The values come escaped for the body, and the subject is plain text on a single line.
        $subject = html_entity_decode($this->parse($template['subject'], $data), ENT_QUOTES | ENT_HTML5, 'UTF-8');
        $this->email->setSubject(trim(preg_replace('/\s+/u', ' ', $subject)));
        $this->email->setMessage($body);

        return $this->email->send();
    }

    private function parse($html, $data)
    {
        foreach ($data as $key => $value) {
            $html = str_replace('{{' . $key . '}}', $value, $html);
        }

        return $html;
    }
}
