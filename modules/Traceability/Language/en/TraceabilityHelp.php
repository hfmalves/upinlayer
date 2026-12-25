<?php

return [
    'materials' => [
        'title' => 'Materials and composition',
        'intro' => 'What the products are made of.',
        'steps' => [
            'In [[Traceability.materials]] register each material, with its origin, supplier and recycled percentage.',
            'Open a product and, in [[Traceability.components]], add the materials of each part, with the percentage.',
        ],
        'tips' => [
            'Each part, such as the main fabric or the lining, should add up to 100%.',
        ],
    ],
    'batches' => [
        'title' => 'Batches and items',
        'intro' => 'To know when and where each item was made.',
        'steps' => [
            'In [[Traceability.batches]] create the batch, with the product, factory, date and quantity.',
            'Open the batch and add the materials used, with the supplier\'s batch.',
            'For a serial number on each item, use [[Traceability.generate]].',
        ],
        'tips' => [
            'If a batch has problems, change its status to [[Traceability.status_recalled]].',
        ],
    ],
];
