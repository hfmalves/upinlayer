<?php

return [
    'import' => [
        'title' => 'Importer depuis Excel, XML ou une API',
        'intro' => 'Un canal retient comment chaque fournisseur ou boutique écrit les articles.',
        'steps' => [
            'Dans [[Channels.channels]] cliquez sur [[Catalog.create]] et choisissez le sens et la connexion.',
            'Ouvrez le canal et, dans [[Channels.fields]], indiquez comment il nomme chacun de vos champs. Commencez par le SKU.',
            'Ajoutez le fichier ou, pour une API, cliquez simplement sur [[Channels.import_now]].',
            'S’il y a des noms à relier, cliquez sur [[Channels.solve]] : par exemple, le « jaune » du fournisseur est votre « vert brûlé ».',
            'Voyez le résultat dans [[Channels.history]] et les échecs dans [[Channels.see_errors]].',
            'Pour répéter sans que personne ne clique, remplissez [[Channels.schedule]].',
        ],
        'tips' => [
            'Les nouveaux articles entrent comme brouillons. Ce qui n’est pas dans le fichier reste tel quel.',
        ],
    ],
    'erp' => [
        'title' => 'Connecter l’ERP (SQL Server)',
        'intro' => 'Lit les articles directement dans la base de données de votre logiciel.',
        'steps' => [
            'Créez un canal avec la connexion [[Channels.connection_mssql]] et choisissez le logiciel. S’il n’est pas dans la liste, utilisez [[Channels.erp_other]].',
            'Saisissez le serveur, la base de données et un utilisateur qui ne peut que lire.',
            'Ouvrez le canal et cliquez sur [[Channels.db_open]].',
            'Choisissez la vue, vérifiez les premières lignes et cliquez sur [[Channels.use_suggested]].',
            'Relisez les champs et importez.',
        ],
        'tips' => [
            'Les champs suggérés sont un point de départ : vérifiez chacun avant de tout importer.',
            'La plateforme ne fait que lire. Elle n’écrit jamais dans votre ERP.',
        ],
    ],
    'export' => [
        'title' => 'Envoyer aux boutiques, avec leurs prix',
        'intro' => 'Chaque boutique reçoit ses noms, sa langue et son prix.',
        'steps' => [
            'Créez un canal avec le sens [[Channels.direction_export]] et choisissez la langue.',
            'Dans [[Channels.fields]] choisissez ce que reçoit la boutique.',
            'Dans [[Channels.prices]] saisissez le prix dans cette boutique. Sans prix, le prix normal est envoyé.',
            'Cliquez sur [[Channels.download]] ou, pour une API, sur [[Channels.export_now]].',
        ],
        'tips' => [
            'Seuls partent les articles dont l’état indique qu’ils sont disponibles.',
        ],
    ],
];
