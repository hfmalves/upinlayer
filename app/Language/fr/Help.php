<?php

return [
    'platform' => 'Plateforme',
    'search' => 'Chercher dans le manuel',
    'index' => 'Sujets',
    'print' => 'Imprimer',
    'open' => 'Ouvrir la page',
    'start' => [
        'title' => 'Commencer',
        'intro' => 'Le chemin le plus court pour que votre entreprise soit prête.',
        'steps' => [
            'Ouvrez [[Setup.title]], sur la page d’accueil ou dans [[Admin/SettingsNavigation.title]], et suivez l’ordre. Chaque étape se coche seule dès qu’il y a des données.',
            'Utilisez [[Shell.search_workspace]], en haut ou avec Ctrl K, pour trouver pages, articles, fournisseurs et passeports.',
            '[[Shell.applications]] contient tous les modules de votre formule.',
            'Sur le tableau de bord, voyez ce qui vous attend et cliquez pour le traiter.',
        ],
        'tips' => [
            'Vous ne voyez que ce que votre formule comprend et ce que votre groupe d’accès permet.',
        ],
    ],
    'team' => [
        'title' => 'Équipe et permissions',
        'intro' => 'Chaque personne doit avoir son propre accès.',
        'steps' => [
            'Dans [[Admin/Menu.settings_users]] cliquez sur [[Admin/UserAdmin.ui.new_user]] et saisissez le nom et l’e-mail.',
            'Choisissez le groupe d’accès et enregistrez.',
            'Cliquez sur [[Admin/UserAdmin.ui.invite]]. La personne choisit son propre mot de passe.',
            'Pour d’autres règles, créez un groupe dans [[Admin/Menu.settings_permissions]] avec [[Admin/Settings.new_group]].',
        ],
        'tips' => [
            'Quand quelqu’un quitte l’entreprise, désactivez son accès. Ce qui a été fait reste dans [[Admin/Menu.settings_audit]].',
        ],
    ],
    'plan' => [
        'title' => 'Formule et limites',
        'intro' => 'Ce que vous avez utilisé et ce que comprend votre formule.',
        'steps' => [
            'Dans [[Admin/SettingsNavigation.plan_title]], [[Billing.current_usage]] montre chaque limite : utilisateurs, espace, articles, passeports et autres.',
            'La barre devient jaune près de la limite et rouge une fois atteinte.',
            'Pour en avoir plus, cliquez sur [[Billing.change_plan]] et envoyez la demande. L’offre change une fois approuvée, et nous vous prévenons par e-mail.',
        ],
        'tips' => [
            'À la limite, vous ne pouvez plus créer, mais rien n’est supprimé.',
        ],
    ],
    'account' => [
        'title' => 'Votre compte',
        'intro' => 'Vos données, le mot de passe et la sécurité.',
        'steps' => [
            'Ouvrez le menu à votre nom, en haut, et choisissez [[Shell.profile]].',
            'Pour changer le mot de passe, utilisez [[Account.change_password]].',
            'Dans [[Account.two_factor]] cliquez sur [[Account.turn_on]] et saisissez le code reçu par e-mail.',
            'Changez la langue avec le drapeau en haut.',
        ],
        'tips' => [
            'Avec la vérification en deux étapes, connaître le mot de passe ne suffit pas pour entrer.',
        ],
    ],
];
