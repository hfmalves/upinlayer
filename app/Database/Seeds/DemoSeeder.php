<?php

namespace App\Database\Seeds;

use App\Jobs\NotifyInvoices;
use App\Models\Clients\ClientDomainModel;
use App\Models\Files\FilesModel;
use App\Models\Notifications\NotificationsModel;
use App\Modules\Module;
use App\Services\Jobs\JobQueue;
use Config\App;
use Config\Database;
use Config\Jobs;
use Config\Services;
use RuntimeException;

/**
 * Sample records in every table, to try the application: "php spark db:seed DemoSeeder". Each module adds its own with
 * a class Database\Seeds\DemoSeeder that extends DemoData, and is found without being registered here.
 */
class DemoSeeder extends DemoData
{
    public function run()
    {
        if (ENVIRONMENT === 'production') {
            throw new RuntimeException('O DemoSeeder cria dados de demonstração e não pode executar em produção.');
        }
        // The records pass by the checks of the forms, which need a web request.
        Services::resetSingle('request');
        Services::createRequest(config(App::class));
        // MainSeeder resets the demonstration accounts, so it only runs when they are missing.
        $existing = $this->db->table('clients')->whereIn('slug', self::COMPANIES)->countAllResults();
        $this->call($existing === count(self::COMPANIES) ? BaseSeeder::class : MainSeeder::class);
        $this->openModules();
        parent::run();
        $this->platform();
        $done = [];
        foreach (service('modules')->all() as $module) {
            $this->seedModule($module, $done);
        }
    }

    protected function company(int $id, string $slug): void
    {
        $users = $this->db->table('users')->where('client_id', $id)->where('deleted_at', null)->orderBy('id')->get()->getResultArray();
        $domains = model(ClientDomainModel::class, false);
        // ".example" never exists on the internet. It waits for verification, so it is not used.
        $domain = "passaporte.{$slug}.example";
        if ($domains->where('domain', $domain)->countAllResults() === 0) {
            $domains->insert([
                'domain' => $domain,
                'context' => ClientDomainModel::CONTEXT,
                'type' => 'custom',
                'is_primary' => 0,
                'is_verified' => 0,
                'status' => 1,
            ]);
        }
        foreach ($users as $user) {
            $this->user($id, $user);
        }
        // Already answered, so that it does not wait in the platform area.
        $plan = $this->db->table('plans')->where('slug', 'enterprise')->get()->getRowArray();
        $this->once('plan_requests', ['client_id' => $id], [
            'from_plan' => 'Pro',
            'plan_id' => $plan['id'],
            'plan_name' => $plan['name'],
            'status' => 'cancelled',
            'user_id' => $users[0]['id'],
            'user_name' => $users[0]['name'],
            'decided_by' => $users[0]['name'],
            'decided_at' => date('Y-m-d H:i:s'),
            'created_at' => date('Y-m-d H:i:s', strtotime('-1 day')),
        ]);
        $this->file('notas-de-demonstracao.txt', "Documento de demonstração.\nPode ser apagado.\n");
        $this->file('fornecedores-exemplo.csv', "codigo;nome;pais\nF001;Fornecedor exemplo;PT\nF002;Outro fornecedor;ES\n");
    }

    private function user(int $clientId, array $user): void
    {
        $userId = (int) $user['id'];
        $now = date('Y-m-d H:i:s');
        if (model(NotificationsModel::class, false)->where('user_id', $userId)->countAllResults() === 0) {
            foreach (['Maria Exemplo' => null, 'João Exemplo' => $now] as $name => $read) {
                model(NotificationsModel::class, false)->insert([
                    'user_id' => $userId,
                    'message' => 'Notifications.user_blocked',
                    'data' => json_encode([$name], JSON_UNESCAPED_UNICODE),
                    'url' => 'settings/users',
                    'icon' => 'bi-shield-lock',
                    'read_at' => $read,
                    'created_at' => $now,
                ]);
            }
        }
        // Already expired and revoked: it opens nothing.
        $this->once('users_tokens', ['user_id' => $userId, 'type' => 'demo'], [
            'token' => hash('sha256', random_bytes(32)),
            'name' => 'Demonstração',
            'expires_at' => date('Y-m-d H:i:s', strtotime('-1 day')),
            'revoked' => 1,
            'created_at' => $now,
        ]);
        if (!str_starts_with($user['email'], 'viewer.')) {
            return;
        }
        // One exception to the group of the user, in the current table and in the one of older versions.
        $key = 'settings.audit.view';
        $setting = $this->db->table('settings_permissions')->where('permission_key', $key)->get()->getRowArray()
            ?? $this->db->table('settings_permissions')->orderBy('id')->get(1)->getRowArray();
        $this->once('settings_user_permission_overrides', ['client_id' => $clientId, 'user_id' => $userId, 'permission_id' => $setting['id']], [
            'allowed' => 1,
            'created_at' => $now,
            'updated_at' => $now,
        ]);
        $permission = $this->db->table('permissions')->orderBy('id')->get(1)->getRowArray();
        $this->once('roles_user_permissions', ['user_id' => $userId, 'permission_id' => $permission['id']], [
            'allowed' => 1,
            'created_at' => $now,
        ]);
    }

    private function file(string $name, string $content): void
    {
        if (model(FilesModel::class, false)->where('name', $name)->countAllResults() > 0) {
            return;
        }
        $source = tempnam(sys_get_temp_dir(), 'demo');
        try {
            file_put_contents($source, $content);
            service('files')->store($source, $name);
        } finally {
            unlink($source);
        }
    }

    /** The companies only see a module when their plan has it. */
    private function openModules(): void
    {
        $clients = $this->db->table('clients')->select('plan_id')->whereIn('slug', self::COMPANIES)->get()->getResultArray();
        // A plan that already has modules stays as the platform chose.
        $plans = array_diff(array_unique(array_column($clients, 'plan_id')), array_keys(service('modules')->byPlan()));
        foreach ($plans as $plan) {
            foreach (service('modules')->all() as $module) {
                $this->once('plan_modules', ['plan_id' => $plan, 'module_key' => $module->key()]);
            }
        }
        service('modules')->reset();
    }

    /** Pages of the platform administrator. */
    private function platform(): void
    {
        // Failed, so that the worker does not run it by itself.
        $this->once('jobs', ['job' => NotifyInvoices::class, 'last_error' => 'Demonstração: tarefa falhada de exemplo.'], [
            'status' => JobQueue::FAILED,
            'attempts' => 3,
            'available_at' => date('Y-m-d H:i:s'),
            'created_at' => date('Y-m-d H:i:s'),
        ]);
        foreach (config(Jobs::class)->daily as $job) {
            $this->once('task_runs', ['name' => $job], ['last_run_at' => date('Y-m-d H:i:s', strtotime('-1 day'))]);
        }
    }

    /** The modules that it needs come first. @param array<string, true> $done */
    private function seedModule(Module $module, array &$done): void
    {
        if (isset($done[$module->key()])) {
            return;
        }
        $done[$module->key()] = true;
        foreach (service('modules')->all() as $other) {
            if (in_array($other->key(), $module->requires(), true)) {
                $this->seedModule($other, $done);
            }
        }
        $class = substr($module::class, 0, -strlen('\\Module')) . '\\Database\\Seeds\\DemoSeeder';
        if (is_subclass_of($class, DemoData::class)) {
            Database::seeder()->setSilent($this->silent)->call($class);
        }
    }

    private function once(string $table, array $key, array $data = []): void
    {
        if ($this->db->table($table)->where($key)->countAllResults() === 0) {
            $this->db->table($table)->insert($key + $data);
        }
    }
}
