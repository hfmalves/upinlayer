<?php

return [
    'materials' => [
        'title' => 'Materiales y composición',
        'intro' => 'De qué están hechos los artículos.',
        'steps' => [
            'En [[Traceability.materials]] registre cada material, con el origen, el proveedor y el porcentaje de reciclado.',
            'Abra un artículo y, en [[Traceability.components]], añada los materiales de cada parte, con el porcentaje.',
        ],
        'tips' => [
            'Cada parte, como el tejido principal o el forro, debe sumar 100 %.',
        ],
    ],
    'batches' => [
        'title' => 'Lotes y piezas',
        'intro' => 'Para saber cuándo y dónde se hizo cada pieza.',
        'steps' => [
            'En [[Traceability.batches]] cree el lote, con el artículo, la fábrica, la fecha y la cantidad.',
            'Abra el lote y añada los materiales usados, con el lote del proveedor.',
            'Para un número de serie en cada pieza, use [[Traceability.generate]].',
        ],
        'tips' => [
            'Si un lote tiene problemas, cambie el estado a [[Traceability.status_recalled]].',
        ],
    ],
];
