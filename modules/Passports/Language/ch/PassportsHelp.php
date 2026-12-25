<?php

return [
    'rules' => [
        'title' => '护照规则',
        'intro' => '需要哪些数据，谁可以查看。',
        'steps' => [
            '在 [[Passports.schemas]] 中为所有产品或某一分类创建规则。',
            '添加字段，并为每个字段选择重要性、是否需要证明以及谁可查看。',
            '点击 [[Passports.activate]]。',
            '在 [[Passports.readiness]] 中查看各产品缺少的内容，并向供应商索取。',
        ],
        'tips' => [
            '已使用的规则不能修改：请点击 [[Passports.new_version]]。',
            '平台帮助准备数据。请依据法律确认哪些内容对您是强制性的。',
        ],
    ],
    'publish' => [
        'title' => '发布护照',
        'intro' => '扫描二维码打开的公开页面。',
        'steps' => [
            '在 [[Passports.passports]] 中点击 [[Catalog.create]]，选择产品、批次或单件。',
            '打开后点击 [[Passports.submit_review]]。',
            '审批人点击 [[Passports.do_approve]]，然后点击 [[Passports.do_publish]]。',
            '如数据有变，点击 [[Passports.submit_version]]。二维码始终不变。',
        ],
        'tips' => [
            '缺少必填数据时无法发布。',
            '向欧洲登记处的提交目前仅为模拟。',
        ],
    ],
    'labels' => [
        'title' => '打印二维码标签',
        'intro' => '一次打印多张标签，支持卷纸或单页。',
        'steps' => [
            '在 [[Passports.print_labels]] 中勾选护照，或选择搜索结果的全部。',
            '选择格式和份数。如标签纸已使用一部分，请填写 [[Passports.skip]]。',
            '点击 [[Passports.see_labels]]，然后点击 [[Passports.print]]。',
            '如需其他尺寸，在 [[Passports.labels]] 中创建格式。',
        ],
        'tips' => [
            '打印时使用 100% 比例且无边距。先打印一张并用手机扫描，再打印全部。',
        ],
    ],
];
