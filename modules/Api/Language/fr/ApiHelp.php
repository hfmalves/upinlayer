<?php

return [
    'keys' => [
        'title' => 'Relier d’autres systèmes par l’API',
        'intro' => 'Pour qu’une boutique en ligne ou votre logiciel lise et envoie des articles.',
        'steps' => [
            'Dans [[Api.keys]] créez une clé pour chaque système et dites si elle lit seulement ou envoie aussi.',
            'Copiez la clé tout de suite : elle n’est plus affichée ensuite.',
            'Donnez à votre technicien la clé et la page [[Api.docs]].',
        ],
        'tips' => [
            'Si la clé tombe entre de mauvaises mains, passez son état à [[Api.status_revoked]].',
        ],
    ],
];
