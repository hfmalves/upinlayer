<?php

return [
    'platform' => 'Plataforma',
    'search' => 'Buscar en el manual',
    'index' => 'Temas',
    'print' => 'Imprimir',
    'open' => 'Abrir página',
    'start' => [
        'title' => 'Empezar',
        'intro' => 'El camino más corto para tener su empresa lista.',
        'steps' => [
            'Abra [[Setup.title]], en la página inicial o en [[Admin/SettingsNavigation.title]], y siga el orden. Cada paso se marca solo cuando hay datos.',
            'Use [[Shell.search_workspace]], arriba o con Ctrl K, para encontrar páginas, artículos, proveedores y pasaportes.',
            'En [[Shell.applications]] están todos los módulos de su plan.',
            'En el panel, vea lo que le espera y haga clic para resolverlo.',
        ],
        'tips' => [
            'Solo ve lo que incluye su plan y lo que permite su grupo de acceso.',
        ],
    ],
    'team' => [
        'title' => 'Equipo y permisos',
        'intro' => 'Cada persona debe tener su propio acceso.',
        'steps' => [
            'En [[Admin/Menu.settings_users]] pulse [[Admin/UserAdmin.ui.new_user]] y escriba el nombre y el correo.',
            'Elija el grupo de acceso y guarde.',
            'Pulse [[Admin/UserAdmin.ui.invite]]. La persona elige su propia contraseña.',
            'Para reglas distintas, cree un grupo en [[Admin/Menu.settings_permissions]] con [[Admin/Settings.new_group]].',
        ],
        'tips' => [
            'Cuando alguien deje la empresa, desactive su acceso. Lo que hizo sigue en [[Admin/Menu.settings_audit]].',
        ],
    ],
    'plan' => [
        'title' => 'Plan y límites',
        'intro' => 'Cuánto ha usado y qué incluye su plan.',
        'steps' => [
            'En [[Admin/SettingsNavigation.plan_title]] vea en [[Billing.current_usage]] cada límite: usuarios, espacio, artículos, pasaportes y otros.',
            'La barra se pone amarilla cerca del límite y roja al alcanzarlo.',
            'Para tener más, pulse [[Billing.change_plan]] y envíe la solicitud. El plan cambia cuando se apruebe, y avisamos por correo.',
        ],
        'tips' => [
            'Al alcanzar un límite no puede crear más, pero no se borra nada.',
        ],
    ],
    'account' => [
        'title' => 'Su cuenta',
        'intro' => 'Sus datos, la contraseña y la seguridad.',
        'steps' => [
            'Abra el menú con su nombre, arriba, y elija [[Shell.profile]].',
            'Para cambiar la contraseña, use [[Account.change_password]].',
            'En [[Account.two_factor]] pulse [[Account.turn_on]] y escriba el código que recibe por correo.',
            'Cambie el idioma en la bandera de arriba.',
        ],
        'tips' => [
            'Con la verificación en dos pasos, saber la contraseña no basta para entrar.',
        ],
    ],
];
