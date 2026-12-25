<?php

return [
    'materials' => [
        'title' => '材料与成分',
        'intro' => '产品由什么制成。',
        'steps' => [
            '在 [[Traceability.materials]] 中登记每种材料的产地、供应商和回收比例。',
            '打开产品，在 [[Traceability.components]] 中添加各部分的材料和百分比。',
        ],
        'tips' => [
            '每个部分（如主面料或里料）合计应为 100%。',
        ],
    ],
    'batches' => [
        'title' => '批次与单件',
        'intro' => '了解每件产品的生产时间和地点。',
        'steps' => [
            '在 [[Traceability.batches]] 中创建批次，填写产品、工厂、日期和数量。',
            '打开批次，添加所用材料及供应商批次。',
            '如需为每件分配序列号，使用 [[Traceability.generate]]。',
        ],
        'tips' => [
            '如批次有问题，将状态改为 [[Traceability.status_recalled]]。',
        ],
    ],
];
