<?php

return [
    'materials' => [
        'title' => 'Matériaux et composition',
        'intro' => 'De quoi sont faits les articles.',
        'steps' => [
            'Dans [[Traceability.materials]] enregistrez chaque matériau, avec l’origine, le fournisseur et le pourcentage recyclé.',
            'Ouvrez un article et, dans [[Traceability.components]], ajoutez les matériaux de chaque partie, avec le pourcentage.',
        ],
        'tips' => [
            'Chaque partie, comme le tissu principal ou la doublure, doit totaliser 100 %.',
        ],
    ],
    'batches' => [
        'title' => 'Lots et pièces',
        'intro' => 'Pour savoir quand et où chaque pièce a été faite.',
        'steps' => [
            'Dans [[Traceability.batches]] créez le lot, avec l’article, l’usine, la date et la quantité.',
            'Ouvrez le lot et ajoutez les matériaux utilisés, avec le lot du fournisseur.',
            'Pour un numéro de série sur chaque pièce, utilisez [[Traceability.generate]].',
        ],
        'tips' => [
            'Si un lot a un problème, passez son état à [[Traceability.status_recalled]].',
        ],
    ],
];
