<?php

return [
    'requests' => [
        'title' => '向供应商索取数据',
        'intro' => '供应商通过链接回复，无需账户。',
        'steps' => [
            '在 [[Requests.requests]] 中创建请求，填写供应商、其语言和截止日期。',
            '打开后添加问题。如选择产品字段，接受的答案会写入该字段。',
            '点击 [[Requests.send]]。',
            '收到回复后，使用 [[Requests.accept]]，或用 [[Requests.return]] 说明需更正之处。',
        ],
        'tips' => [
            '如邮件未送达，请复制链接发送。任何拥有链接的人都可回复。',
        ],
    ],
];
