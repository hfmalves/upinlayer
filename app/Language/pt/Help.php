<?php

return [
    'platform' => 'Plataforma',
    'search' => 'Procurar no manual',
    'index' => 'Temas',
    'print' => 'Imprimir',
    'open' => 'Abrir página',
    'start' => [
        'title' => 'Começar',
        'intro' => 'O caminho mais curto para ter a sua empresa pronta.',
        'steps' => [
            'Abra [[Setup.title]], na página inicial ou em [[Admin/SettingsNavigation.title]], e siga a ordem. Cada passo fica feito sozinho quando houver dados.',
            'Use [[Shell.search_workspace]], no topo ou com Ctrl K, para encontrar páginas, artigos, fornecedores e passaportes.',
            'Em [[Shell.applications]] tem todos os módulos do seu plano.',
            'No painel, veja o que está à espera de si e carregue para tratar.',
        ],
        'tips' => [
            'Só vê o que o seu plano inclui e o que o seu grupo de acesso permite.',
        ],
    ],
    'team' => [
        'title' => 'Equipa e permissões',
        'intro' => 'Cada pessoa deve ter o seu próprio acesso.',
        'steps' => [
            'Em [[Admin/Menu.settings_users]] carregue em [[Admin/UserAdmin.ui.new_user]] e escreva o nome e o email.',
            'Escolha o grupo de acesso e guarde.',
            'Carregue em [[Admin/UserAdmin.ui.invite]]. A pessoa escolhe a sua própria password.',
            'Para regras diferentes, crie um grupo em [[Admin/Menu.settings_permissions]] com [[Admin/Settings.new_group]].',
        ],
        'tips' => [
            'Quando alguém sair da empresa, ponha o acesso inativo. O que fez continua em [[Admin/Menu.settings_audit]].',
        ],
    ],
    'plan' => [
        'title' => 'Plano e limites',
        'intro' => 'Quanto já usou e o que o seu plano inclui.',
        'steps' => [
            'Em [[Admin/SettingsNavigation.plan_title]] veja em [[Billing.current_usage]] cada limite: utilizadores, espaço, artigos, passaportes e outros.',
            'A barra fica amarela perto do limite e vermelha quando o atinge.',
            'Para ter mais, carregue em [[Billing.change_plan]] e envie o pedido. O plano muda quando for aprovado, e avisamos por email.',
        ],
        'tips' => [
            'Ao atingir um limite não pode criar mais, mas nada é apagado.',
        ],
    ],
    'account' => [
        'title' => 'A sua conta',
        'intro' => 'Os seus dados, a password e a segurança.',
        'steps' => [
            'Abra o menu com o seu nome, no topo, e escolha [[Shell.profile]].',
            'Para trocar a password, use [[Account.change_password]].',
            'Em [[Account.two_factor]] carregue em [[Account.turn_on]] e escreva o código que recebe por email.',
            'Mude o idioma na bandeira do topo.',
        ],
        'tips' => [
            'Com a verificação em dois passos, saber a password não chega para entrar.',
        ],
    ],
];
