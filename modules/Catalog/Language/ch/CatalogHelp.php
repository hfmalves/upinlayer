<?php

return [
    'products' => [
        'title' => '产品与变体',
        'intro' => '产品是款式，变体是它的尺码和颜色。',
        'steps' => [
            '在 [[Catalog.products]] 中点击 [[Catalog.create]]，至少填写 SKU、名称和状态。',
            '选择分类：它会带来产品应有的属性。',
            '打开产品并添加 [[Catalog.variants]]，填写各自的 GTIN 或 RFID。',
            '添加照片，并用 [[Catalog.make_main]] 选择主图。',
            '填写成本价和销售价。没有价格的变体使用产品价格。',
        ],
        'tips' => [
            '产品很多？可通过渠道一次性导入。',
        ],
    ],
    'organise' => [
        'title' => '分类、属性与状态',
        'intro' => '平台不预设列表：由您创建公司所需的内容。',
        'steps' => [
            '在 [[Catalog.categories]] 中用 [[Catalog.parent_id]] 创建层级，例如 女装 › 裤子 › 牛仔裤。',
            '在 [[Catalog.attributes]] 中创建颜色、尺码等。列表类型的属性，请打开后添加选项。',
            '仅适用于部分产品的属性，请使用 [[Catalog.groups]] 并关联到分类。',
            '在 [[Catalog.statuses]] 中创建产品阶段：样品、采购、销售。',
        ],
        'tips' => [
            '在每个状态中注明产品是否参与导出。名称可自由填写，起作用的是这一选择。',
        ],
    ],
    'translations' => [
        'title' => '产品语言',
        'intro' => '名称和描述最多可有六种语言。',
        'steps' => [
            '在 [[Catalog.languages]] 中添加销售所用语言并标记主要语言。',
            '编辑产品、分类或选项时，在 [[Catalog.translations]] 的对应旗帜下填写各语言。',
            '未填写处使用主要文本，显示为灰色。',
        ],
        'tips' => [
            '更改主要语言不会翻译已有内容。',
        ],
    ],
    'partners' => [
        'title' => '供应商、运营商与设施',
        'intro' => '谁供货、谁对产品负责、在哪里生产。',
        'steps' => [
            '在 [[Catalog.suppliers]] 中添加供应商及接收请求的邮箱。',
            '在 [[Catalog.operators]] 中登记制造商、进口商等责任方。',
            '在 [[Catalog.facilities]] 中登记工厂和仓库。',
            '打开产品，在 [[Catalog.product_operators]] 中关联运营商。',
        ],
        'tips' => [
            '护照通常要求填写制造商或进口商。',
        ],
    ],
];
