<?php

return [
    'platform' => 'Piattaforma',
    'search' => 'Cerca nel manuale',
    'index' => 'Argomenti',
    'print' => 'Stampa',
    'open' => 'Apri la pagina',
    'start' => [
        'title' => 'Iniziare',
        'intro' => 'La strada più breve per avere l’azienda pronta.',
        'steps' => [
            'Apra [[Setup.title]], nella pagina iniziale o in [[Admin/SettingsNavigation.title]], e segua l’ordine. Ogni passo si completa da solo quando ci sono dati.',
            'Usi [[Shell.search_workspace]], in alto o con Ctrl K, per trovare pagine, articoli, fornitori e passaporti.',
            'In [[Shell.applications]] ci sono tutti i moduli del suo piano.',
            'Nel pannello, veda cosa la aspetta e faccia clic per occuparsene.',
        ],
        'tips' => [
            'Vede solo ciò che il piano include e ciò che il suo gruppo di accesso consente.',
        ],
    ],
    'team' => [
        'title' => 'Team e permessi',
        'intro' => 'Ogni persona deve avere il proprio accesso.',
        'steps' => [
            'In [[Admin/Menu.settings_users]] faccia clic su [[Admin/UserAdmin.ui.new_user]] e scriva nome ed e-mail.',
            'Scelga il gruppo di accesso e salvi.',
            'Faccia clic su [[Admin/UserAdmin.ui.invite]]. La persona sceglie la propria password.',
            'Per regole diverse, crei un gruppo in [[Admin/Menu.settings_permissions]] con [[Admin/Settings.new_group]].',
        ],
        'tips' => [
            'Quando qualcuno lascia l’azienda, disattivi il suo accesso. Ciò che ha fatto resta in [[Admin/Menu.settings_audit]].',
        ],
    ],
    'plan' => [
        'title' => 'Piano e limiti',
        'intro' => 'Quanto ha usato e cosa include il piano.',
        'steps' => [
            'In [[Admin/SettingsNavigation.plan_title]], [[Billing.current_usage]] mostra ogni limite: utenti, spazio, articoli, passaporti e altri.',
            'La barra diventa gialla vicino al limite e rossa quando lo raggiunge.',
            'Per avere di più, faccia clic su [[Billing.change_plan]] e invii la richiesta. Il piano cambia quando viene approvata, e avvisiamo via e-mail.',
        ],
        'tips' => [
            'Raggiunto il limite non può creare altro, ma nulla viene cancellato.',
        ],
    ],
    'account' => [
        'title' => 'Il suo account',
        'intro' => 'I suoi dati, la password e la sicurezza.',
        'steps' => [
            'Apra il menu con il suo nome, in alto, e scelga [[Shell.profile]].',
            'Per cambiare la password, usi [[Account.change_password]].',
            'In [[Account.two_factor]] faccia clic su [[Account.turn_on]] e scriva il codice ricevuto per e-mail.',
            'Cambi la lingua con la bandiera in alto.',
        ],
        'tips' => [
            'Con la verifica in due passaggi, conoscere la password non basta per entrare.',
        ],
    ],
];
