<?php

return [
    'rules' => [
        'title' => 'Règles du passeport',
        'intro' => 'Quelles données sont nécessaires et qui peut les voir.',
        'steps' => [
            'Dans [[Passports.schemas]] créez une règle pour tous les articles ou pour une catégorie.',
            'Ajoutez les champs. Pour chacun, choisissez l’importance, si une preuve est exigée et qui le voit.',
            'Cliquez sur [[Passports.activate]].',
            'Dans [[Passports.readiness]] voyez ce qui manque à chaque article et demandez-le au fournisseur.',
        ],
        'tips' => [
            'Une règle utilisée ne se modifie pas : cliquez sur [[Passports.new_version]].',
            'La plateforme aide à préparer les données. Vérifiez dans la loi ce qui est obligatoire pour vous.',
        ],
    ],
    'publish' => [
        'title' => 'Publier un passeport',
        'intro' => 'La page publique qui s’ouvre avec le code QR.',
        'steps' => [
            'Dans [[Passports.passports]] cliquez sur [[Catalog.create]] et choisissez l’article, le lot ou une seule pièce.',
            'Ouvrez-le et cliquez sur [[Passports.submit_review]].',
            'La personne qui approuve clique sur [[Passports.do_approve]] puis sur [[Passports.do_publish]].',
            'Si les données changent, cliquez sur [[Passports.submit_version]]. Le code QR reste toujours le même.',
        ],
        'tips' => [
            'Impossible de publier tant qu’il manque des données obligatoires.',
            'L’envoi au registre européen est, pour l’instant, une simulation.',
        ],
    ],
    'labels' => [
        'title' => 'Imprimer des étiquettes QR',
        'intro' => 'Beaucoup d’étiquettes à la fois, en rouleau ou en feuille.',
        'steps' => [
            'Dans [[Passports.print_labels]] cochez les passeports, ou choisissez tous ceux de la recherche.',
            'Choisissez le format et les copies. Sur une feuille entamée, remplissez [[Passports.skip]].',
            'Cliquez sur [[Passports.see_labels]] puis sur [[Passports.print]].',
            'Pour d’autres dimensions, créez un format dans [[Passports.labels]].',
        ],
        'tips' => [
            'À l’impression, utilisez l’échelle 100 % et sans marges. Imprimez-en une et lisez-la avec un téléphone avant de tout imprimer.',
        ],
    ],
];
