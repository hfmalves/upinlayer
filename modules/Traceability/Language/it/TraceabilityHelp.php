<?php

return [
    'materials' => [
        'title' => 'Materiali e composizione',
        'intro' => 'Di cosa sono fatti gli articoli.',
        'steps' => [
            'In [[Traceability.materials]] registri ogni materiale, con l’origine, il fornitore e la percentuale di riciclato.',
            'Apra un articolo e, in [[Traceability.components]], aggiunga i materiali di ogni parte, con la percentuale.',
        ],
        'tips' => [
            'Ogni parte, come il tessuto principale o la fodera, deve sommare 100%.',
        ],
    ],
    'batches' => [
        'title' => 'Lotti e pezzi',
        'intro' => 'Per sapere quando e dove è stato fatto ogni pezzo.',
        'steps' => [
            'In [[Traceability.batches]] crei il lotto, con l’articolo, la fabbrica, la data e la quantità.',
            'Apra il lotto e aggiunga i materiali usati, con il lotto del fornitore.',
            'Per un numero di serie su ogni pezzo, usi [[Traceability.generate]].',
        ],
        'tips' => [
            'Se un lotto ha problemi, cambi lo stato in [[Traceability.status_recalled]].',
        ],
    ],
];
