<?php

namespace App\Models\Settings\Emails;

use CodeIgniter\Model;
use InvalidArgumentException;
use RuntimeException;

/** Tenant-scoped administration of the templates used by the mail service and legacy notifications. */
class EmailTemplateAdminModel extends Model
{
    protected $table = 'email_templates';

    private function tenant(int $clientId): void
    {
        if ($clientId < 1) {
            throw new InvalidArgumentException('Invalid client.');
        }
    }

    private function templateRows(int $clientId): array
    {
        $this->tenant($clientId);

        return $this->db
            ->table('email_templates')
            ->where('deleted_at', null)
            ->groupStart()
            ->where('client_id', $clientId)
            ->orWhere('client_id', null)
            ->groupEnd()
            ->orderBy('client_id', 'ASC')
            ->orderBy('id')
            ->get()
            ->getResultArray();
    }

    public function listingForClient(int $clientId, string $locale): array
    {
        $groups = [];
        foreach ($this->templateRows($clientId) as $row) {
            $key = 'email:' . $row['slug'];
            $groups[$key]['source'] = 'email';
            $groups[$key]['code'] = $row['slug'];
            $groups[$key]['variants'][$row['locale']] = $row;
        }
        $this->tenant($clientId);
        foreach (
            $this->db
                ->table('settings_email_templates')
                ->where('client_id', $clientId)
                ->orderBy('id')
                ->get()
                ->getResultArray() as $row
        ) {
            $key = 'settings:' . $row['code'];
            $groups[$key]['source'] = 'settings';
            $groups[$key]['code'] = $row['code'];
            $groups[$key]['variants'][$row['locale']] = $row;
        }
        $result = [];
        foreach ($groups as $group) {
            $row = $group['variants'][$locale] ?? ($group['variants']['pt'] ?? reset($group['variants']));
            $result[] = [
                'source' => $group['source'],
                'code' => $group['code'],
                'name' => $row['name'],
                'locales' => array_keys($group['variants']),
                'active' =>
                    count(array_filter($group['variants'], static fn ($variant) => (bool) $variant['is_active'])) > 0,
            ];
        }
        usort($result, static fn ($a, $b) => strcasecmp($a['name'], $b['name']));

        return $result;
    }

    public function variantsForClient(int $clientId, string $source, string $code): array
    {
        $this->tenant($clientId);
        $result = [];
        if ($source === 'email') {
            $rows = array_filter($this->templateRows($clientId), static fn ($row) => $row['slug'] === $code);
        } elseif ($source === 'settings') {
            $rows = $this->db
                ->table('settings_email_templates')
                ->where('client_id', $clientId)
                ->where('code', $code)
                ->orderBy('id')
                ->get()
                ->getResultArray();
        } else {
            throw new InvalidArgumentException('Invalid source.');
        }
        foreach ($rows as $row) {
            $locale = $row['locale'];
            $variables = json_decode((string) ($row['variables'] ?? '[]'), true);
            $result[$locale] = [
                'name' => $row['name'],
                'subject' => $row['subject'],
                'body_html' => $row['body_html'],
                'is_active' => (bool) $row['is_active'],
                'variables' => is_array($variables)
                    ? array_values(
                        array_filter(
                            $variables,
                            static fn ($value) => is_string($value) && preg_match('/^[a-zA-Z0-9_.-]{1,100}$/D', $value),
                        ),
                    )
                    : [],
            ];
        }

        return $result;
    }

    public function senderForClient(int $clientId, array $locales): array
    {
        $this->tenant($clientId);
        $row = $this->db->table('settings_emails')->where('client_id', $clientId)->get()->getRowArray() ?? [];
        $signatures = array_fill_keys($locales, '');
        $signatures['pt'] = $row['email_signature'] ?? '';
        foreach (
            $this->db->table('settings_email_signatures')->where('client_id', $clientId)->get()->getResultArray() as $signature
        ) {
            if (array_key_exists($signature['locale'], $signatures)) {
                $signatures[$signature['locale']] = $signature['signature_html'];
            }
        }

        return [
            'sender_name' => $row['sender_name'] ?? 'APP',
            'sender_email' => $row['sender_email'] ?? '',
            'reply_to_email' => $row['reply_to_email'] ?? '',
            'signatures' => $signatures,
        ];
    }

    public function saveSenderForClient(int $clientId, array $input): void
    {
        $this->tenant($clientId);
        $this->db->transBegin();
        try {
            $row = $this->db->table('settings_emails')->where('client_id', $clientId)->get()->getRowArray();
            $data = [
                'sender_name' => trim($input['sender_name']),
                'sender_email' => trim($input['sender_email']) ?: null,
                'reply_to_email' => trim($input['reply_to_email']) ?: null,
                'email_signature' => $input['signatures']['pt'] ?? ($row['email_signature'] ?? ''),
                'updated_at' => date('Y-m-d H:i:s'),
            ];
            $changes = service('audit')->diff($row ?? [], array_diff_key($data, ['email_signature' => 1]));
            if ($row) {
                $this->db
                    ->table('settings_emails')
                    ->where('client_id', $clientId)
                    ->where('id', $row['id'])
                    ->update($data);
            } else {
                $this->db
                    ->table('settings_emails')
                    ->insert($data + ['client_id' => $clientId, 'created_at' => date('Y-m-d H:i:s')]);
            }
            foreach ($input['signatures'] as $locale => $html) {
                $existing = $this->db
                    ->table('settings_email_signatures')
                    ->where('client_id', $clientId)
                    ->where('locale', $locale)
                    ->get()
                    ->getRowArray();
                $changes += service('audit')->diff(
                    ['signature_' . $locale => $existing['signature_html'] ?? null],
                    ['signature_' . $locale => $html],
                );
                $data = ['signature_html' => $html, 'updated_at' => date('Y-m-d H:i:s')];
                if ($existing) {
                    $this->db
                        ->table('settings_email_signatures')
                        ->where('client_id', $clientId)
                        ->where('id', $existing['id'])
                        ->update($data);
                } else {
                    $this->db
                        ->table('settings_email_signatures')
                        ->insert(
                            $data + [
                                'client_id' => $clientId,
                                'locale' => $locale,
                                'created_at' => date('Y-m-d H:i:s'),
                            ],
                        );
                }
            }
            if (!$this->db->transStatus()) {
                throw new RuntimeException('Sender save failed.');
            }
            $this->db->transCommit();
            if ($changes) {
                service('audit')->record(
                    'update',
                    'settings_emails',
                    (int) ($row['id'] ?? 0) ?: null,
                    $changes,
                    trim($input['sender_name']),
                    $clientId,
                );
            }
        } catch (\Throwable $error) {
            $this->db->transRollback();
            throw $error;
        }
    }

    public function saveTemplateForClient(int $clientId, string $source, string $code, array $translations): void
    {
        $available = $this->variantsForClient($clientId, $source, $code);
        if (!$available) {
            throw new InvalidArgumentException('Unavailable template.');
        }
        foreach (array_keys($translations) as $locale) {
            if (!in_array($locale, config(\Config\App::class)->supportedLocales, true)) {
                throw new InvalidArgumentException('Unsupported language.');
            }
        }
        // New translations take their name and variables from the Portuguese version, or the first one.
        $base = $available['pt'] ?? reset($available);
        $category =
            $source === 'settings'
                ? $this->db
                        ->table('settings_email_templates')
                        ->where('client_id', $clientId)
                        ->where('code', $code)
                        ->get()
                        ->getRowArray()['category'] ?? ''
                : null;
        $changes = [];
        $this->db->transBegin();
        try {
            foreach ($translations as $locale => $data) {
                $table = $source === 'email' ? 'email_templates' : 'settings_email_templates';
                $query = $this->db
                    ->table($table)
                    ->where('client_id', $clientId)
                    ->where($source === 'email' ? 'slug' : 'code', $code)
                    ->where('locale', $locale);
                if ($source === 'email') {
                    $query->where('deleted_at', null);
                }
                $existing = $query->get()->getRowArray();
                $values = [
                    'subject' => trim($data['subject']),
                    'body_html' => $data['body_html'],
                    'is_active' => (int) $data['is_active'],
                    'updated_at' => date('Y-m-d H:i:s'),
                ];
                $current = $existing ?? ($available[$locale] ?? []);
                foreach (service('audit')->diff($current, $values) as $field => $change) {
                    $changes[$field . '_' . $locale] = $change;
                }
                if ($existing) {
                    $this->db
                        ->table($table)
                        ->where('client_id', $clientId)
                        ->where('id', $existing['id'])
                        ->update($values);
                } elseif ($source === 'settings') {
                    $this->db
                        ->table($table)
                        ->insert(
                            $values + [
                                'client_id' => $clientId,
                                'code' => $code,
                                'locale' => $locale,
                                'name' => $base['name'],
                                'category' => $category,
                                'variables' => json_encode($base['variables']),
                                'created_at' => date('Y-m-d H:i:s'),
                            ],
                        );
                } else {
                    // Editing a global default creates an override owned by this client.
                    $hex = bin2hex(random_bytes(16));
                    $uuid =
                        substr($hex, 0, 8) .
                        '-' .
                        substr($hex, 8, 4) .
                        '-4' .
                        substr($hex, 13, 3) .
                        '-8' .
                        substr($hex, 17, 3) .
                        '-' .
                        substr($hex, 20);
                    $this->db
                        ->table('email_templates')
                        ->insert(
                            $values + [
                                'client_id' => $clientId,
                                'slug' => $code,
                                'locale' => $locale,
                                'name' => ($available[$locale] ?? $base)['name'],
                                'variables' => json_encode(($available[$locale] ?? $base)['variables']),
                                'uuid' => $uuid,
                                'is_system' => 0,
                                'created_at' => date('Y-m-d H:i:s'),
                            ],
                        );
                }
            }
            if (!$this->db->transStatus()) {
                throw new RuntimeException('Template save failed.');
            }
            $this->db->transCommit();
            if ($changes) {
                service('audit')->record('update', 'email_templates', null, $changes, $base['name'], $clientId);
            }
        } catch (\Throwable $error) {
            $this->db->transRollback();
            throw $error;
        }
    }
}
