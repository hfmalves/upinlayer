# CodeIgniter — base multiempresa

Base reutilizável em CodeIgniter 4 e PHP 8.2+ para iniciar projetos com autenticação e administração por empresa.

## Incluído

- Login, logout, recuperação de palavra-passe e bloqueio por tentativas falhadas.
- Autenticação de dois fatores por código enviado por email.
- Empresas, planos e registo de domínios por empresa.
- Utilizadores e roles base: titular, administrador e consulta.
- Grupos de acesso, permissões por área/ação e exceções individuais.
- Empresa, logótipo, emails, modelos e assinaturas traduzidas.
- Painel inicial, layout administrativo e seis idiomas existentes.
- Área de administração da plataforma para criar, editar, ativar e desativar empresas.

Foram removidos catálogo, produtos, stock, compradores, vendas, pagamentos, entregas, descontos e marketing, incluindo migrações, seeders, testes, menus e dependências específicas.

## Instalação

1. Executar `composer install`.
2. Copiar `env` para `.env` e configurar ambiente, URL, base de dados e SMTP.
3. Apontar o servidor para `public/`, com reescrita de URLs ativa.
4. Executar `php spark migrate` numa base de dados nova.
5. Em desenvolvimento, executar `php spark db:seed MainSeeder`.

```ini
CI_ENVIRONMENT = development
app.baseURL = 'https://condolayer.test/'
app.indexPage = ''
database.default.hostname = localhost
database.default.database = projeto_base
database.default.username = root
database.default.password = ''
database.default.DBDriver = MySQLi
database.default.port = 3306
email.protocol = smtp
email.SMTPHost = localhost
email.SMTPPort = 1025
email.SMTPCrypto = ''
email.fromEmail = 'app@example.test'
email.fromName = 'Aplicação'
```

O `.env` local foi preservado. Cada cópia do projeto deve usar a sua própria base de dados e configuração. O `docker-compose.yml` mantém a alternativa de desenvolvimento com Nginx, PHP, MySQL, Redis, Memcached e MailHog.

## Demonstração

O `MainSeeder` cria duas empresas, seis utilizadores (três por empresa), cinco planos e as configurações comuns. Cria também o administrador da plataforma `admin@demo.mvc-sync.local`. Pode ser repetido sem duplicar registos. Os seeders demo estão bloqueados em produção.

| Empresa | Perfil | Email |
| --- | --- | --- |
| Lisboa | Titular | `owner.demo-lisboa@demo.mvc-sync.local` |
| Lisboa | Administrador | `administrator.demo-lisboa@demo.mvc-sync.local` |
| Lisboa | Consulta | `viewer.demo-lisboa@demo.mvc-sync.local` |
| Porto | Titular | `owner.demo-porto@demo.mvc-sync.local` |
| Porto | Administrador | `administrator.demo-porto@demo.mvc-sync.local` |
| Porto | Consulta | `viewer.demo-porto@demo.mvc-sync.local` |

Para ter registos de exemplo em todas as tabelas, incluindo o Catálogo e os Canais:

```bash
php spark migrate --all
php spark db:seed DemoSeeder
```

O `DemoSeeder` cria as contas acima se faltarem, liga os módulos nos planos das empresas de demonstração e só acrescenta o que falta: pode ser repetido sem perder alterações. Um módulo novo junta os seus exemplos com uma classe `Database\Seeds\DemoSeeder` que estenda `App\Database\Seeds\DemoData`.

Palavra-passe de demonstração: `Password123`. O acesso de dois fatores requer SMTP configurado.

Os seeders de desenvolvimento podem repor perfis e regras dos grupos predefinidos; não os usar para gerir dados reais.

## Marca

O nome, logótipo, favicon, empresa do rodapé e cores do produto estão só em `app/Config/Brand.php`. Também podem ser definidos no `.env`:

```ini
brand.name = 'TraceLayer'
brand.logo = 'assets/tracelayer.svg'
brand.palette = 'green'
```

As cores são as do tema (azul, verde, laranja, etc.). Cada pessoa pode escolher outras em "Definições de aspeto"; quando a marca muda, todos recebem as novas.

## Plataforma (super admin)

A área `/admin` gere as empresas. Tem contas próprias (`platform_admins`), login em `/admin/login` e sessão separada: uma conta de empresa nunca entra nela.

- Cada administrador muda o seu nome e a sua password em `/admin/account`. Em `/admin/admins` adicionam-se, ativam-se e desativam-se outros: quem é adicionado recebe um convite para definir a password. Estas alterações pedem a password de quem as faz e ninguém desativa a própria conta. Se ninguém conseguir entrar, usar `php spark admin:create`.
- Criar uma empresa gera as definições, perfis, grupos, permissões e assinaturas, e envia ao titular um convite para definir a palavra-passe. A lógica está em `App\Services\Platform\TenantProvisioner`, usada também pelos seeders.
- Desativar uma empresa bloqueia o login e termina o acesso de quem está ligado no pedido seguinte. Os dados mantêm-se.
- Os preços, limites e funcionalidades de cada plano editam-se em `/admin/plans`. Baixar um limite não apaga nada: as empresas acima dele só deixam de poder acrescentar.
- Depois do fim do plano há 7 dias de tolerância e a seguir a empresa só pode consultar os dados. Os titulares são avisados por email antes e depois. Os prazos estão em `app/Config/Plans.php` e os avisos saem todos os dias. Sem data de fim não há limite.
- "Exportar dados", na página da empresa, cria um ZIP com todas as tabelas que têm `client_id` (módulos incluídos) e os ficheiros, sem passwords nem chaves.
- A página da empresa mostra todas as pessoas dela. A plataforma adiciona, edita e remove os titulares; os outros utilizadores são geridos pela empresa. Tem de haver sempre um titular ativo, e remover nunca apaga a conta.
- O nome da empresa e o NIF só se alteram em `/admin`. A empresa vê-os em Definições, mas não os muda. Os outros dados (email, telefone, CAE, morada, idioma...) são os mesmos nos dois lados e quem os altera num lado altera também no outro.
- "Entrar para dar suporte", na página da empresa, mostra a conta tal como o titular a vê, durante 60 minutos no máximo e só para consulta. Pede um motivo, que fica com a data no registo de ações da empresa. Convém que o contrato com os clientes fale deste acesso.
- Cada utilizador liga a verificação em dois passos em Perfil: confirma a password e um código enviado por email. A partir daí o código é pedido em todos os logins.
- As faturas lançam-se na página da empresa, em "Faturas". Aqui só se registam os dados e o PDF: a fatura legal continua a ser emitida num programa de faturação certificado. A empresa consulta-as em Plano e subscrição.
- Ao lançar uma fatura, os titulares são avisados por email (pode desligar-se no formulário). Se passar do vencimento sem ser paga recebem outro aviso, uma só vez.
- "Eliminar empresa" só funciona com a empresa desativada e pede o nome escrito. Apaga os registos e ficheiros para sempre; fica apenas a prova no registo de ações. As faturas também são apagadas: exportar antes, se a lei obrigar a guardá-las.
- Todos os dias são apagados IPs, sessões, registos de ações e logs antigos (também com `php spark data:clean`). Os prazos estão em `app/Config/Retention.php`.
- Uma pasta nova com ficheiros de empresas tem de ser acrescentada em `App\Services\Platform\TenantFiles`.

### Produção

```bash
php spark migrate
php spark db:seed BaseSeeder
php spark admin:create
```

Depois da password é sempre pedido um código enviado por email (5 minutos, 5 tentativas). Sem email a funcionar no servidor não é possível entrar em `/admin`. Em desenvolvimento, o código aparece no Mailpit.

O `BaseSeeder` cria planos, permissões e modelos de email, sem contas, e não altera o que já existir.

## Domínios das empresas

Cada empresa pode ter endereços próprios, geridos na página da empresa em `/admin`. Nesses endereços o login mostra o nome e o logótipo da empresa, só entram utilizadores dela e `/admin` não existe. O endereço de `app.baseURL` continua a servir todas.

- **Subdomínios** (`cliente.condolayer.pt`): apontar `*.condolayer.pt` para o servidor, com certificado para `*.condolayer.pt`, e só depois definir no `.env` `domains.base = 'condolayer.pt'`. As empresas novas recebem um automaticamente; para as que já existem, correr `php spark domains:create`.
- **Domínio próprio** (`gestao.cliente.pt`): só nos planos com essa opção. O cliente aponta o DNS para o servidor e o domínio fica ativo depois de "Confirmar". Se o servidor estiver atrás de outro endereço ou IP, indicá-lo em `domains.targets.0`.
- Os links dos convites e da recuperação de password usam o domínio principal da empresa.
- O servidor web tem de aceitar qualquer domínio e passar o `Host` original. Para certificados automáticos (por exemplo, `on_demand_tls` do Caddy), perguntar a `/domains/allowed?domain=...`: responde 200 só aos domínios ativos.

## Tarefas em segundo plano

O servidor tem de correr um comando por minuto. Trata da fila e das tarefas diárias (avisos de fim de plano, avisos de faturas vencidas e limpeza de registos, a partir das 07:00 UTC):

```bash
php spark key:generate   # uma vez, se o .env ainda não tiver encryption.key
* * * * * cd /caminho/do/projeto && php spark jobs:work >> /dev/null 2>&1
```

- Convites, recuperação de password e avisos vão para a fila, para a página não esperar pelo servidor de email. Os códigos de acesso são sempre enviados na hora.
- Sem o comando a correr (ou sem chave), os emails são enviados na hora e as tarefas diárias não correm.
- Uma tarefa que falhe é repetida até 5 vezes. Depois aparece em `/admin/jobs`, onde se pode repetir ou descartar. Os dados ficam cifrados: mudar `encryption.key` invalida as tarefas em espera.
- Em desenvolvimento, `php spark jobs:work --once` corre o que estiver em espera e termina.
- Tarefa nova: uma classe que implemente `App\Jobs\Job`, pedida com `service('jobs')->dispatch(MinhaTarefa::class, [...])`. Corre no contexto da empresa que a pediu. Para correr todos os dias, um módulo indica-a em `dailyJobs()`.

## Ligação a um ERP (SQL Server)

Num canal com a ligação **ERP (SQL Server)** o cliente escolhe o programa numa lista, põe o servidor, a base de dados, o utilizador e a palavra-passe, e a aplicação mostra as vistas, as colunas e os campos sugeridos. Só lê: nunca escreve no ERP. Crie no SQL Server um utilizador só de leitura.

O PHP do servidor precisa de `pdo_sqlsrv`, ou de `pdo_odbc` com o controlador ODBC da Microsoft. Por segurança, um servidor dentro da rede só é aceite se estiver autorizado:

```ini
channels.databaseHosts = '192.168.1.10, ERPSERVER'
channels.odbcDriver = 'ODBC Driver 18 for SQL Server'
```

### Importações automáticas

Um canal com API ou ERP pode importar sozinho de hora a hora, todos os dias ou todas as semanas, na hora local da empresa. Depende de `php spark jobs:work` estar agendado no servidor a cada minuto. Se uma importação falhar, quem gere os canais é avisado uma vez, até voltar a correr bem.

## API para outros sistemas

O módulo **API** funciona nos dois sentidos: os outros sistemas leem os artigos e os passaportes, e enviam artigos. Cada sistema tem a sua chave, criada em `/api/keys` e mostrada só uma vez. A explicação para programadores está em `/api/docs`, com os campos de cada empresa.

## Planos e limites

Em `/admin/plans` mudam-se preços, módulos e limites de cada plano: utilizadores, espaço, artigos, passaportes (QR codes), fotos, fornecedores e canais. Com 0 não há limite. Ao chegar ao máximo não se cria mais, nem pela API ou pelas importações, mas nada é apagado. Um módulo novo junta os seus limites em `Module::limits()`.

A empresa não muda de plano sozinha: envia um pedido, os administradores da plataforma recebem um email e aprovam ou recusam em `/admin/plan-requests`. O plano só muda com a aprovação.

## Manual de ajuda

Em `/help`, com ligação no fundo do menu, que abre no tema da página onde se está. Os textos estão em `Help.php` e em `{Módulo}Help.php`, nos seis idiomas. `[[Ficheiro.chave]]` escreve o nome de um botão a partir da sua tradução. Um módulo novo junta os seus temas em `Module::help()`.

## Etiquetas

Em **Passaportes → Imprimir etiquetas** escolhem-se vários passaportes, as cópias e o formato (rolo ou folha), e sai uma página pronta para a impressora. Há cinco formatos usuais e cada empresa cria os seus, em milímetros. Na impressora use escala 100% e sem margens.

## Textos legais

Em `/admin/legal` escrevem-se os termos, a política de privacidade e o acordo de tratamento de dados. Há rascunhos em português e inglês para um advogado rever: enquanto houver pontos entre `[ ]` não é possível publicar. Quando um texto é publicado aparece no rodapé, e o titular de cada empresa é convidado a aceitar os termos e o acordo. Fica guardado quem aceitou, quando e a versão.

```ini
legal.name = 'Empresa, Lda.'
legal.taxNumber = '500000000'
legal.address = 'Rua, código postal, cidade'
legal.email = 'privacidade@exemplo.pt'
```

## Cópias de segurança

O comando `jobs:work` faz uma cópia por dia, com a base de dados e os documentos de todas as empresas, e verifica-a antes de a guardar. Ficam as dos últimos 14 dias e a primeira de cada mês durante 6 meses. Veem-se em `/admin/backups`; se uma falhar, os administradores da plataforma recebem um email.

```ini
backup.password = 'uma senha longa'
backup.copyTo = '/mnt/outro-disco/copias'
```

- Sem `backup.copyTo`, as cópias perdem-se com o servidor.
- O `.env` não vai na cópia. Guardá-lo noutro sítio: sem `encryption.key` os dados cifrados não se abrem, e sem `backup.password` a cópia também não.
- Fazer já: `php spark backup:run`.
- Experimentar numa base de dados vazia, sem mexer na real: `php spark backup:restore <ficheiro> --try <base de dados>`.
- Repor tudo: `php spark backup:restore <ficheiro> --confirm <base de dados atual>`. Antes, guarda uma cópia do que existe.

## Ficheiros

Os documentos das empresas guardam-se sempre com `service('files')`. Ficam fora da pasta pública, em `writable/uploads/{empresa}`, contam para o armazenamento do plano e entram na exportação e eliminação da empresa.

```php
try {
    $file = service('files')->upload($this->request->getFile('document'), 'buildings', $id, 'buildings.buildings.view');
} catch (\App\Services\Files\FileException $error) {
    // $error->getMessage() já vem no idioma do utilizador.
}
model(FilesModel::class)->attachedTo('buildings', $id);
service('files')->delete($file['id']);
```

- O link é `site_url('files/' . $file['uuid'])`. Só abre para a própria empresa e, se for indicada, com a permissão pedida.
- Tipos aceites e tamanho máximo estão em `app/Config/Files.php`. O tipo é visto no conteúdo, não no nome. O PHP tem de aceitar o mesmo tamanho (`upload_max_filesize` e `post_max_size`).
- Os PDFs de faturação são da plataforma e não contam para o limite.

## Notificações

O sino mostra as últimas 20 notificações do utilizador. Já avisa os titulares do fim do plano e de acessos bloqueados por passwords erradas. Para criar uma:

```php
service('notifications')->notify([$userId], 'Buildings.document_added', [$nome], 'buildings/' . $id, 'bi-file-earmark');
```

O texto é uma chave de idioma, traduzida quando é vista. Fora de uma sessão de empresa, usar `service('tenantContext')->run(...)`.

## Novos módulos

Cada módulo vive na sua pasta em `modules/` e é ativado por plano. Para começar um:

```bash
php spark module:create Buildings
php spark migrate --all
php spark db:seed BaseSeeder
```

Depois, ativar em `/admin/plans`. O comando cria uma área de exemplo a funcionar (lista com modais para criar, editar e eliminar, gravados por AJAX), já nas seis línguas, para adaptar:

| Ficheiro | Para quê |
| --- | --- |
| `Module.php` | Identificador, nome, ícone, áreas com permissões e menu |
| `Config/Routes.php` | Rotas; cada uma indica a permissão, e `csrf` nas alterações |
| `Controllers`, `Models`, `Views`, `Language`, `Database/Migrations` | Código do módulo |

Para acrescentar um campo ao exemplo: a coluna na migração, o nome em `$allowedFields` do modelo, a regra e o texto em `save()` do controlador, e na vista o campo e o valor em `$record`, que preenche o modal de edição.

Um módulo fora do plano da empresa não aparece no menu nem nas permissões e as páginas dão 404. As permissões já atribuídas mantêm-se guardadas e voltam quando for reativado. O login e o plano são verificados em todos os controladores de módulos, mesmo que a rota não o peça.

- Guardar `client_id` nas tabelas de cada empresa e criar os modelos com `extends App\Models\TenantModel`. As leituras, alterações e eliminações ficam limitadas à empresa atual e as inserções recebem o `client_id`, sem filtros manuais.
- Fora de uma sessão de empresa (comandos, tarefas), usar `$modelo->forTenant($id)` ou `service('tenantContext')->run($id, fn () => ...)`. Sem empresa definida, o modelo dá erro em vez de devolver tudo. `acrossTenants()` retira o filtro e destina-se só à plataforma.
- Não usar `db_connect()->table()` nem `builder()` em dados de empresas: não são filtrados. `tests/integration/tenancy.php` falha se uma tabela com `client_id` não tiver um `TenantModel` ou for consultada diretamente fora da lista revista.
- Obter a empresa autenticada com `current_tenant_id()`. O contexto depende da sessão. No endereço de uma empresa, sessões de outras são terminadas.
As roles base são mantidas para compatibilidade. Os grupos de acesso e as exceções individuais completam as permissões efetivas; as exceções prevalecem sobre as regras do grupo.

## Registo de ações

Guarda quem alterou o quê, quando e em que empresa. Cada empresa vê o seu em Definições (permissão `settings.audit.view`, que o perfil Consulta não recebe) e a plataforma vê todos em `/admin/audit`.

- Os modelos que estendem `TenantModel` registam sozinhos criações, alterações e eliminações. Usar `protected bool $audited = false` para excluir uma tabela.
- Fora desses modelos, chamar `service('audit')->record('acao', 'tabela', $id, ['campo' => [$antes, $depois]], 'nome')`.
- Palavras-passe e tokens nunca são guardados e os textos longos são cortados. Não existe limpeza automática dos registos antigos.
- Numa instalação existente, executar `php spark migrate` e `php spark db:seed BaseSeeder` para criar a permissão.

## Testes

Executar `composer test:base`. Os testes de integração usam SQLite em memória, sem alterar a base local. Validam migrações, esquema sem tabelas comerciais, repetição do seeder, rotas, páginas das definições, utilizadores, roles, isolamento entre empresas, permissões e emails.

Os testes PHPUnit existentes mantêm-se disponíveis com `composer test`.

O GitHub corre tudo em cada push (`.github/workflows/tests.yml`): testes, avisos de segurança das dependências e uma instalação nova em MySQL. Os ficheiros do tema em `public/vendor` não estão no Git, por isso só são verificados localmente.

## Instalações antigas

A limpeza removeu os ficheiros e migrações dos módulos comerciais. Não apagou tabelas nem dados de uma instalação anterior. Para iniciar um projeto limpo, configurar uma base de dados nova e executar as migrações. Não executar rollback do histórico antigo com esta versão reduzida.

## Segurança das contas

- Passwords novas: 12 a 72 caracteres, qualquer símbolo (`App\Services\PasswordPolicy`).
- Cada sessão tem um registo em `users_tokens`. Mudar a password, ou marcar o registo como `revoked`, termina a sessão no pedido seguinte.
- Cinco passwords ou códigos errados bloqueiam a conta durante 15 minutos.
- Em produção os cookies só seguem por HTTPS.

Quem gere utilizadores e grupos (`App\Services\Access\AccessGuard`):

- Ninguém altera o próprio acesso nem dá permissões que não tem.
- Só um titular gere outro titular. O grupo dos titulares tem sempre todas as permissões e não pode ser desativado.
- Um grupo desativado não dá acesso a ninguém.
