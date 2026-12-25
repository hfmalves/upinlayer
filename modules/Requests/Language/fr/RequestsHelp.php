<?php

return [
    'requests' => [
        'title' => 'Demander des données aux fournisseurs',
        'intro' => 'Le fournisseur répond par un lien, sans compte.',
        'steps' => [
            'Dans [[Requests.requests]] créez la demande, avec le fournisseur, sa langue et le délai.',
            'Ouvrez-la et ajoutez les questions. Si vous choisissez un champ de l’article, la réponse acceptée y va.',
            'Cliquez sur [[Requests.send]].',
            'À la réponse, utilisez [[Requests.accept]], ou [[Requests.return]] en disant quoi corriger.',
        ],
        'tips' => [
            'Si l’e-mail n’arrive pas, copiez le lien et envoyez-le. Toute personne ayant le lien peut répondre.',
        ],
    ],
];
