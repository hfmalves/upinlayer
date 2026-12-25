<?php

return [
    'import' => [
        'title' => '从 Excel、XML 或 API 导入',
        'intro' => '渠道会记住每个供应商或商店的产品写法。',
        'steps' => [
            '在 [[Channels.channels]] 中点击 [[Catalog.create]]，选择方向和连接方式。',
            '打开渠道，在 [[Channels.fields]] 中说明对方如何称呼您的每个字段。请从 SKU 开始。',
            '添加文件；如为 API，直接点击 [[Channels.import_now]]。',
            '如有未匹配的名称，点击 [[Channels.solve]]：例如供应商的“黄色”是您的“焦绿色”。',
            '在 [[Channels.history]] 查看结果，在 [[Channels.see_errors]] 查看失败项。',
            '如需自动重复导入，请填写 [[Channels.schedule]]。',
        ],
        'tips' => [
            '新产品以草稿形式进入。文件中没有的内容保持不变。',
        ],
    ],
    'erp' => [
        'title' => '连接 ERP（SQL Server）',
        'intro' => '直接从您软件的数据库读取产品。',
        'steps' => [
            '创建连接方式为 [[Channels.connection_mssql]] 的渠道并选择软件。如不在列表中，请用 [[Channels.erp_other]]。',
            '填写服务器、数据库和只读用户。',
            '打开渠道并点击 [[Channels.db_open]]。',
            '选择视图，核对前几行，然后点击 [[Channels.use_suggested]]。',
            '检查字段后导入。',
        ],
        'tips' => [
            '建议的字段只是起点：全部导入前请逐一核对。',
            '平台只读取数据，绝不写入您的 ERP。',
        ],
    ],
    'export' => [
        'title' => '发送到商店并使用专属价格',
        'intro' => '每个商店收到自己的名称、语言和价格。',
        'steps' => [
            '创建方向为 [[Channels.direction_export]] 的渠道并选择语言。',
            '在 [[Channels.fields]] 中选择商店接收的内容。',
            '在 [[Channels.prices]] 中填写该商店的价格。未填写则使用普通价格。',
            '点击 [[Channels.download]]；如为 API，点击 [[Channels.export_now]]。',
        ],
        'tips' => [
            '只有状态标明可供应的产品才会导出。',
        ],
    ],
];
