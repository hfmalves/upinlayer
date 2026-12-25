<?php

return [
    'platform' => '平台',
    'search' => '搜索手册',
    'index' => '主题',
    'print' => '打印',
    'open' => '打开页面',
    'start' => [
        'title' => '开始使用',
        'intro' => '让贵公司尽快准备就绪。',
        'steps' => [
            '在首页或 [[Admin/SettingsNavigation.title]] 中打开 [[Setup.title]]，按顺序进行。有数据后步骤会自动完成。',
            '使用顶部的 [[Shell.search_workspace]] 或按 Ctrl K，查找页面、产品、供应商和护照。',
            '[[Shell.applications]] 中有您套餐的所有模块。',
            '在仪表板查看待处理事项，点击即可处理。',
        ],
        'tips' => [
            '您只能看到套餐包含且访问组允许的内容。',
        ],
    ],
    'team' => [
        'title' => '团队与权限',
        'intro' => '每个人都应有自己的账户。',
        'steps' => [
            '在 [[Admin/Menu.settings_users]] 中点击 [[Admin/UserAdmin.ui.new_user]]，填写姓名和邮箱。',
            '选择访问组并保存。',
            '点击 [[Admin/UserAdmin.ui.invite]]。对方自行设置密码。',
            '如需不同规则，在 [[Admin/Menu.settings_permissions]] 中用 [[Admin/Settings.new_group]] 创建组。',
        ],
        'tips' => [
            '有人离职时，请停用其账户。其操作记录仍保留在 [[Admin/Menu.settings_audit]] 中。',
        ],
    ],
    'plan' => [
        'title' => '套餐与限制',
        'intro' => '已使用多少，以及套餐包含什么。',
        'steps' => [
            '在 [[Admin/SettingsNavigation.plan_title]] 的 [[Billing.current_usage]] 中查看各项限制：用户、空间、产品、护照等。',
            '接近限制时进度条变黄，达到时变红。',
            '如需更多，点击 [[Billing.change_plan]] 并发送申请。批准后套餐才会更改，我们会通过邮件通知您。',
        ],
        'tips' => [
            '达到限制后不能再创建，但不会删除任何内容。',
        ],
    ],
    'account' => [
        'title' => '您的账户',
        'intro' => '个人资料、密码与安全。',
        'steps' => [
            '打开顶部带有您姓名的菜单，选择 [[Shell.profile]]。',
            '使用 [[Account.change_password]] 更改密码。',
            '在 [[Account.two_factor]] 中点击 [[Account.turn_on]]，输入邮件收到的验证码。',
            '点击顶部的旗帜更改语言。',
        ],
        'tips' => [
            '启用两步验证后，仅知道密码无法登录。',
        ],
    ],
];
