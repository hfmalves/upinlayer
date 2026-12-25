<?php

namespace App\Database\Seeds;

use App\Services\Access\PermissionCatalogSync;
use CodeIgniter\Database\Seeder;
use RuntimeException;

/** What every installation needs, production included: plans, permissions and email templates. No accounts. */
class BaseSeeder extends Seeder
{
    public function run()
    {
        $this->seedPlans();
        (new PermissionCatalogSync($this->db))->sync();
        $this->seedEmailTemplates();
    }

    /** Existing plans keep the prices and limits set by the platform administrator. */
    protected function seedPlans(): void
    {
        $now = date('Y-m-d H:i:s');
        foreach ($this->planDefinitions() as $definition) {
            if ($this->db->table('plans')->where('slug', $definition['slug'])->countAllResults()) {
                continue;
            }
            $this->db
                ->table('plans')
                ->insert(
                    $definition + [
                        'uuid' => PermissionCatalogSync::uuid(),
                        'currency' => 'EUR',
                        'is_active' => 1,
                        'created_at' => $now,
                        'updated_at' => $now,
                    ],
                );
        }
    }

    /** Global defaults, or a copy for each given company. Customised templates are kept. */
    protected function seedEmailTemplates(array $clientIds = [null]): void
    {
        $now = date('Y-m-d H:i:s');
        foreach ($clientIds as $clientId) {
            foreach ($this->emailTemplateDefinitions() as $template) {
                $existing = $this->db
                    ->table('email_templates')
                    ->select('id')
                    ->where('client_id', $clientId)
                    ->where('slug', $template['slug'])
                    ->where('locale', $template['locale'])
                    ->get()
                    ->getRowArray();

                $data = [
                    'client_id' => $clientId,
                    'name' => $template['name'],
                    'slug' => $template['slug'],
                    'locale' => $template['locale'],
                    'subject' => $template['subject'],
                    'body_html' => $template['body_html'],
                    'variables' => json_encode($template['variables'], JSON_UNESCAPED_UNICODE),
                    'is_system' => 1,
                    'is_active' => 1,
                    'updated_at' => $now,
                    'deleted_at' => null,
                ];

                if ($existing) {
                    // Preserve content and activation settings already customized by the client.
                    continue;
                }

                $data['uuid'] = PermissionCatalogSync::uuid();
                $data['created_at'] = $now;
                $this->db->table('email_templates')->insert($data);
            }
        }
    }

    protected function planDefinitions(): array
    {
        return [
            [
                'name' => 'Free',
                'slug' => 'free',
                'has_custom_domain' => 0,
                'description' => 'Plano gratuito para avaliação da plataforma.',
                'price_monthly' => 0,
                'price_yearly' => 0,
                'max_users' => 3,
                'max_storage_mb' => 500,
                'sort_order' => 1,
            ],
            [
                'name' => 'Starter',
                'slug' => 'starter',
                'has_custom_domain' => 0,
                'description' => 'Plano inicial para pequenas equipas.',
                'price_monthly' => 9,
                'price_yearly' => 90,
                'max_users' => 5,
                'max_storage_mb' => 1500,
                'sort_order' => 2,
            ],
            [
                'name' => 'Pro',
                'slug' => 'pro',
                'has_custom_domain' => 1,
                'description' => 'Plano profissional para equipas comerciais.',
                'price_monthly' => 29,
                'price_yearly' => 290,
                'max_users' => 20,
                'max_storage_mb' => 5000,
                'sort_order' => 3,
            ],
            [
                'name' => 'Business',
                'slug' => 'business',
                'has_custom_domain' => 1,
                'description' => 'Plano avançado para equipas.',
                'price_monthly' => 59,
                'price_yearly' => 590,
                'max_users' => 50,
                'max_storage_mb' => 20000,
                'has_automation' => 1,
                'sort_order' => 4,
            ],
            [
                'name' => 'Enterprise',
                'slug' => 'enterprise',
                'has_custom_domain' => 1,
                'description' => 'Plano completo sem limites operacionais.',
                'price_monthly' => 99,
                'price_yearly' => 990,
                'max_users' => 9999,
                'max_storage_mb' => 999999,
                'has_api_access' => 1,
                'has_automation' => 1,
                'has_priority_support' => 1,
                'sort_order' => 5,
            ],
        ];
    }

    protected function emailTemplateDefinitions(): array
    {
        $templates = $this->portugueseEmailTemplateDefinitions();
        $translations = require __DIR__ . '/Data/email_template_translations.php';
        $result = [];
        foreach (config(\Config\App::class)->supportedLocales as $locale) {
            foreach ($templates as $template) {
                $template['locale'] = $locale;
                if ($locale !== 'pt') {
                    $translation = $translations[$locale][$template['slug']] ?? null;
                    if ($translation === null) {
                        throw new RuntimeException("Missing email translation: {$locale}/{$template['slug']}");
                    }
                    $template['name'] = $translation[0];
                    $template['subject'] = $translation[0];
                    $template['body_html'] = $translation[1];
                }
                $result[] = $template;
            }
        }

        return $result;
    }

    protected function portugueseEmailTemplateDefinitions(): array
    {
        return [
            $this->emailTemplate(
                'Login',
                'auth.login',
                'Novo login na sua conta',
                '<h2>Olá {{user_name}}</h2><p>Login efetuado. IP: {{ip}}</p>',
                ['user_name', 'ip'],
            ),
            $this->emailTemplate(
                'Novo Login',
                'auth.new_login',
                'Novo dispositivo detetado',
                '<h2>Olá {{user_name}}</h2><p>Dispositivo: {{device}}</p><p>IP: {{ip}}</p>',
                ['user_name', 'device', 'ip'],
            ),
            $this->emailTemplate(
                'Utilizador Criado',
                'auth.user_created',
                'Conta criada',
                '<h2>Bem-vindo {{user_name}}</h2><p>Email: {{email}}</p>',
                ['user_name', 'email'],
            ),
            $this->emailTemplate(
                'Utilizador Bloqueado',
                'auth.user_blocked',
                'Conta bloqueada',
                '<h2>Conta bloqueada</h2><p>Tentativas: {{attempts}}</p><p>Até: {{blocked_until}}</p>',
                ['user_name', 'attempts', 'blocked_until'],
            ),
            $this->emailTemplate(
                'Login Bloqueado',
                'auth.login_blocked',
                'Login bloqueado',
                '<h2>Login bloqueado</h2>',
                ['user_name'],
            ),
            $this->emailTemplate(
                'Código 2FA',
                'auth.2fa_code',
                'Código de verificação',
                '<h2>Olá {{user_name}}</h2><p>O seu código é:</p><h1>{{code}}</h1><p>Expira em {{minutes}} minutos.</p>',
                ['user_name', 'code', 'minutes'],
            ),
            $this->emailTemplate(
                'Verificação de Email',
                'auth.verify_email',
                'Verifique o seu email',
                '<h2>Olá {{user_name}}</h2><p>Use o código:</p><h1>{{code}}</h1>',
                ['user_name', 'code'],
            ),
            $this->emailTemplate(
                'Recuperar Password',
                'auth.reset_password',
                'Recuperação de password',
                '<h2>Olá {{user_name}}</h2><p><a href="{{reset_link}}">Redefinir password</a></p>',
                ['user_name', 'reset_link', 'minutes'],
            ),
            $this->emailTemplate(
                'Password Alterada',
                'auth.password_changed',
                'Password alterada com sucesso',
                '<h2>Olá {{user_name}}</h2><p>A sua password foi alterada em {{date}} a partir do IP {{ip}}.</p>',
                ['user_name', 'date', 'ip'],
            ),
            $this->emailTemplate(
                'Conta Desbloqueada',
                'auth.unblocked',
                'Conta desbloqueada',
                '<h2>Olá {{user_name}}</h2><p>A sua conta foi desbloqueada.</p>',
                ['user_name'],
            ),
            $this->emailTemplate(
                'Alteração de Email',
                'auth.email_changed',
                'Email alterado',
                '<h2>Olá {{user_name}}</h2><p>O seu email foi alterado para {{new_email}}.</p>',
                ['user_name', 'new_email'],
            ),
            $this->emailTemplate(
                'Convite de Utilizador',
                'auth.invite_user',
                'Foi convidado para a plataforma',
                '<h2>Olá {{user_name}}</h2><p>Foi convidado para {{company_name}}.</p><a href="{{invite_link}}">Aceitar convite</a>',
                ['user_name', 'company_name', 'invite_link'],
            ),
            $this->emailTemplate(
                'Alerta de Segurança',
                'auth.security_alert',
                'Atividade suspeita detetada',
                '<h2>Olá {{user_name}}</h2><p>IP: {{ip}}</p><p>Localização: {{location}}</p>',
                ['user_name', 'ip', 'location'],
            ),
            $this->emailTemplate(
                'Plano a terminar',
                'plan.ending',
                'O plano está a terminar',
                '<h2>Olá {{user_name}}</h2><p>O plano {{plan_name}} de {{company_name}} termina a {{end_date}}.</p><p>Se não for renovado, a partir de {{read_only_date}} só será possível consultar os dados.</p>',
                ['user_name', 'company_name', 'plan_name', 'end_date', 'read_only_date'],
            ),
            $this->emailTemplate(
                'Plano terminado',
                'plan.grace',
                'O plano terminou',
                '<h2>Olá {{user_name}}</h2><p>O plano {{plan_name}} de {{company_name}} terminou a {{end_date}}.</p><p>Pode continuar a trabalhar normalmente até {{read_only_date}}. A partir desse dia só será possível consultar os dados.</p>',
                ['user_name', 'company_name', 'plan_name', 'end_date', 'read_only_date'],
            ),
            $this->emailTemplate(
                'Empresa só em consulta',
                'plan.read_only',
                'A empresa está só em consulta',
                '<h2>Olá {{user_name}}</h2><p>O plano {{plan_name}} de {{company_name}} terminou a {{end_date}} e não foi renovado.</p><p>Desde {{read_only_date}} só é possível consultar os dados. Nada foi apagado e tudo volta ao normal com a renovação.</p>',
                ['user_name', 'company_name', 'plan_name', 'end_date', 'read_only_date'],
            ),
            $this->emailTemplate(
                'Nova fatura',
                'invoice.registered',
                'Nova fatura {{invoice_number}}',
                '<h2>Olá {{user_name}}</h2><p>A fatura {{invoice_number}} de {{company_name}}, no valor de {{total}}, já está disponível.</p><p>{{payment}}</p><p><a href="{{invoice_link}}">Ver fatura</a></p>',
                ['user_name', 'company_name', 'invoice_number', 'total', 'invoice_link', 'payment'],
            ),
            $this->emailTemplate(
                'Fatura vencida',
                'invoice.overdue',
                'Fatura {{invoice_number}} por pagar',
                '<h2>Olá {{user_name}}</h2><p>A fatura {{invoice_number}} de {{company_name}}, no valor de {{total}}, venceu a {{due_date}} e continua por pagar.</p><p>Se já pagou, ignore este email.</p><p><a href="{{invoice_link}}">Ver fatura</a></p>',
                ['user_name', 'company_name', 'invoice_number', 'total', 'invoice_link', 'due_date'],
            ),
            $this->emailTemplate(
                'Pedido a fornecedor',
                'supplier.request',
                '{{company_name}} pede-lhe informação: {{title}}',
                '<h2>Olá</h2><p>{{company_name}} precisa de informação sobre os produtos que fornece: <strong>{{title}}</strong>.</p><p>{{message}}</p><p>Responda até {{due_date}}. Não precisa de criar conta.</p><p><a href="{{link}}">Responder</a></p>',
                ['company_name', 'title', 'message', 'due_date', 'link'],
            ),
            $this->emailTemplate(
                'Lembrete a fornecedor',
                'supplier.reminder',
                'Lembrete: {{title}}',
                '<h2>Olá</h2><p>{{company_name}} ainda espera a sua resposta a <strong>{{title}}</strong>, com prazo até {{due_date}}.</p><p><a href="{{link}}">Responder</a></p>',
                ['company_name', 'title', 'due_date', 'link'],
            ),
            $this->emailTemplate(
                'Painel do fornecedor',
                'supplier.dashboard',
                'Os seus pedidos de {{company_name}}',
                '<h2>Olá</h2><p>Aqui tem todos os pedidos de {{company_name}}: o que falta responder, os prazos e os documentos que já enviou.</p><p>Guarde este email. Não precisa de criar conta, e quem tiver o link pode abrir o painel.</p><p><a href="{{link}}">Abrir o painel</a></p>',
                ['company_name', 'link'],
            ),
            $this->emailTemplate(
                'Respostas devolvidas ao fornecedor',
                'supplier.returned',
                'Falta corrigir respostas: {{title}}',
                '<h2>Olá</h2><p>{{company_name}} viu as suas respostas a <strong>{{title}}</strong>. É preciso corrigir:</p>{{items}}<p>O link é o mesmo e o resto fica guardado.</p><p><a href="{{link}}">Corrigir</a></p>',
                ['company_name', 'title', 'items', 'due_date', 'link'],
            ),
            $this->emailTemplate(
                'Respostas aceites do fornecedor',
                'supplier.accepted',
                'Respostas aceites: {{title}}',
                '<h2>Olá</h2><p>{{company_name}} aceitou todas as suas respostas a <strong>{{title}}</strong>. Obrigado, não precisa de fazer mais nada.</p><p><a href="{{link}}">Ver os seus pedidos</a></p>',
                ['company_name', 'title', 'link'],
            ),
            $this->emailTemplate(
                'Fornecedor respondeu',
                'request.answered',
                '{{supplier_name}} respondeu: {{title}}',
                '<h2>Olá {{user_name}}</h2><p>{{supplier_name}} respondeu ao pedido <strong>{{title}}</strong>. As respostas esperam pela sua revisão.</p><p><a href="{{link}}">Rever respostas</a></p>',
                ['user_name', 'company_name', 'supplier_name', 'title', 'link'],
            ),
            $this->emailTemplate(
                'Provas a terminar',
                'evidence.expiring',
                'Provas e certificados a precisar de atenção',
                '<h2>Olá {{user_name}}</h2><p>Estes documentos de {{company_name}} acabaram ou estão quase a acabar:</p>{{documents}}<p>Peça ao fornecedor a versão nova.</p><p><a href="{{link}}">Ver provas</a></p>',
                ['user_name', 'company_name', 'documents', 'link'],
            ),
            $this->emailTemplate(
                'Passaporte para aprovar',
                'passport.review',
                'Passaporte para aprovar: {{passport_name}}',
                '<h2>Olá {{user_name}}</h2><p>O passaporte <strong>{{passport_name}}</strong> de {{company_name}} espera pela sua aprovação.</p><p><a href="{{link}}">Rever passaporte</a></p>',
                ['user_name', 'company_name', 'passport_name', 'link'],
            ),
            $this->emailTemplate(
                'Decisão sobre o passaporte',
                'passport.decided',
                '{{message}}',
                '<h2>Olá {{user_name}}</h2><p>{{message}}</p><p><a href="{{link}}">Ver passaporte</a></p>',
                ['user_name', 'company_name', 'message', 'link'],
            ),
            $this->emailTemplate(
                'Importação com problemas',
                'channel.failed',
                'A importação de {{channel_name}} teve problemas',
                '<h2>Olá {{user_name}}</h2><p>A importação do canal <strong>{{channel_name}}</strong> terminou com problemas.</p><p>Criados: {{created}}. Atualizados: {{updated}}. Falharam: {{failed}}.</p><p><a href="{{link}}">Ver o que falhou</a></p>',
                ['user_name', 'company_name', 'channel_name', 'created', 'updated', 'failed', 'link'],
            ),
            $this->emailTemplate(
                'Cópia de segurança falhou',
                'platform.backup_failed',
                'A cópia de segurança falhou',
                '<h2>Olá {{user_name}}</h2><p>A cópia de segurança de hoje falhou: {{error}}</p><p>Vai ser tentada outra vez automaticamente.</p><p><a href="{{link}}">Ver cópias</a></p>',
                ['user_name', 'error', 'link'],
            ),
            $this->emailTemplate(
                'Convite de Administrador',
                'auth.invite_admin',
                'Convite para administrar a plataforma',
                '<h2>Olá {{user_name}}</h2><p>Foi convidado para administrar a plataforma. O link é válido durante {{days}} dias.</p><p><a href="{{invite_link}}">Definir password</a></p>',
                ['user_name', 'invite_link', 'days'],
            ),
        ];
    }

    protected function emailTemplate(
        string $name,
        string $slug,
        string $subject,
        string $bodyHtml,
        array $variables,
    ): array {
        return [
            'name' => $name,
            'slug' => $slug,
            'subject' => $subject,
            'body_html' => $bodyHtml,
            'variables' => $variables,
        ];
    }
}
