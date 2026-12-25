<?php

return [
    'platform' => 'Platform',
    'search' => 'Search the manual',
    'index' => 'Topics',
    'print' => 'Print',
    'open' => 'Open page',
    'start' => [
        'title' => 'Getting started',
        'intro' => 'The shortest way to get your company ready.',
        'steps' => [
            'Open [[Setup.title]], on the first page or in [[Admin/SettingsNavigation.title]], and follow the order. Each step is ticked by itself once there is data.',
            'Use [[Shell.search_workspace]], at the top or with Ctrl K, to find pages, products, suppliers and passports.',
            '[[Shell.applications]] has every module of your plan.',
            'On the dashboard, see what is waiting for you and click to deal with it.',
        ],
        'tips' => [
            'You only see what your plan includes and what your access group allows.',
        ],
    ],
    'team' => [
        'title' => 'Team and permissions',
        'intro' => 'Each person should have their own account.',
        'steps' => [
            'In [[Admin/Menu.settings_users]] click [[Admin/UserAdmin.ui.new_user]] and enter the name and email.',
            'Choose the access group and save.',
            'Click [[Admin/UserAdmin.ui.invite]]. The person chooses their own password.',
            'For different rules, create a group in [[Admin/Menu.settings_permissions]] with [[Admin/Settings.new_group]].',
        ],
        'tips' => [
            'When someone leaves the company, make their account inactive. What they did stays in [[Admin/Menu.settings_audit]].',
        ],
    ],
    'plan' => [
        'title' => 'Plan and limits',
        'intro' => 'How much you have used and what your plan includes.',
        'steps' => [
            'In [[Admin/SettingsNavigation.plan_title]], [[Billing.current_usage]] shows each limit: users, storage, products, passports and others.',
            'The bar turns yellow near the limit and red when you reach it.',
            'To get more, click [[Billing.change_plan]] and send the request. The plan changes once it is approved, and we tell you by email.',
        ],
        'tips' => [
            'At the limit you cannot create more, but nothing is deleted.',
        ],
    ],
    'account' => [
        'title' => 'Your account',
        'intro' => 'Your details, password and security.',
        'steps' => [
            'Open the menu with your name, at the top, and choose [[Shell.profile]].',
            'To change the password, use [[Account.change_password]].',
            'In [[Account.two_factor]] click [[Account.turn_on]] and enter the code you receive by email.',
            'Change the language with the flag at the top.',
        ],
        'tips' => [
            'With two-step verification, knowing the password is not enough to sign in.',
        ],
    ],
];
