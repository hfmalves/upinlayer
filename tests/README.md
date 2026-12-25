# Testes da base

Executar `composer test:base` para validar a instalação limpa e os componentes comuns:

- `integration/base.php`: migrações reais, tabelas, seeders, roles por empresa, rotas e páginas das definições.
- `integration/users.php`: utilizadores, palavras-passe, grupos, exceções e revogação de sessão.
- `integration/permission_catalog.php`: catálogo da base, negações explícitas e sincronização repetível.
- `integration/emails.php`: modelos, traduções, remetentes, assinaturas e isolamento por empresa.

Todos usam SQLite em memória. Requerem a extensão SQLite3 e as dependências de desenvolvimento.

Os testes PHPUnit em `unit`, `database` e `session` podem ser executados com `composer test`.
