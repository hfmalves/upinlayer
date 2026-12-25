<?php

return [
    'materials' => [
        'title' => 'Materiais e composição',
        'intro' => 'De que são feitos os artigos.',
        'steps' => [
            'Em [[Traceability.materials]] registe cada material, com a origem, o fornecedor e a percentagem de reciclado.',
            'Abra um artigo e, em [[Traceability.components]], junte os materiais de cada parte, com a percentagem.',
        ],
        'tips' => [
            'Cada parte, como o tecido principal ou o forro, deve somar 100%.',
        ],
    ],
    'batches' => [
        'title' => 'Lotes e peças',
        'intro' => 'Para saber quando e onde cada peça foi feita.',
        'steps' => [
            'Em [[Traceability.batches]] crie o lote, com o artigo, a fábrica, a data e a quantidade.',
            'Abra o lote e junte os materiais usados, com o lote do fornecedor.',
            'Para um número de série em cada peça, use [[Traceability.generate]].',
        ],
        'tips' => [
            'Se um lote tiver problemas, mude o estado para [[Traceability.status_recalled]].',
        ],
    ],
];
