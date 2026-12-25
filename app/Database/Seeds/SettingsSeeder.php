<?php

namespace App\Database\Seeds;

use App\Services\Platform\TenantProvisioner;
use CodeIgniter\Database\Seeder;

/** Completes the settings of the existing companies, without changing saved values. */
class SettingsSeeder extends Seeder
{
    private string $now;

    public function run()
    {
        $this->now = date('Y-m-d H:i:s');
        $provisioner = new TenantProvisioner($this->db);
        foreach ($this->db->table('clients')->select('id')->orderBy('id')->get()->getResultArray() as $client) {
            $provisioner->provision((int) $client['id']);
            $this->seedEmailTemplates((int) $client['id']);
        }
    }

    private function seedEmailTemplates(int $clientId): void
    {
        foreach ($this->getEmailTemplates() as $template) {
            $existing = $this->db
                ->table('settings_email_templates')
                ->select('id')
                ->where('client_id', $clientId)
                ->where('code', $template['code'])
                ->get()
                ->getRowArray();
            if ($existing) {
                continue;
            }
            $this->db->table('settings_email_templates')->insert([
                'client_id' => $clientId,
                'code' => $template['code'],
                'name' => $template['name'],
                'category' => $template['category'],
                'subject' => $template['subject'],
                'body_html' => $template['body_html'],
                'variables' => json_encode($template['variables'], JSON_UNESCAPED_UNICODE),
                'is_active' => 1,
                'created_at' => $this->now,
                'updated_at' => $this->now,
            ]);
        }
    }

    private function getEmailTemplates(): array
    {
        return [
            [
                'code' => 'user.welcome',
                'name' => 'Conta criada',
                'category' => 'Utilizadores',
                'subject' => 'Bem-vindo à plataforma',
                'body_html' =>
                    '<p>Olá {{user_name}},</p><p>A sua conta foi criada com sucesso.</p><p><a href="{{login_url}}">Iniciar sessão</a></p>',
                'variables' => ['user_name', 'login_url'],
            ],
            [
                'code' => 'user.password_reset',
                'name' => 'Recuperação de palavra-passe',
                'category' => 'Utilizadores',
                'subject' => 'Recuperação de palavra-passe',
                'body_html' =>
                    '<p>Olá {{user_name}},</p><p>Foi solicitado um pedido de recuperação de palavra-passe.</p><p><a href="{{reset_url}}">Definir nova palavra-passe</a></p>',
                'variables' => ['user_name', 'reset_url'],
            ],
        ];
    }
}
