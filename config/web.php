<?php

return [
    'jwtSecretKey' => 'BIEFOEBILSDV3FJK',
    'pay_url' => 'https://zpayz.cn/',
    'pay_id' => '20220726190052',
    'pay_key' => 'vg9ZRZN4FOKtDM06UfqH69GDJoG4gGIJ',
    'pay_notify' => '/api/pay/notify',
    'pay_return' => '/api/pay/return',
    'shop_url' => '',
    'bark_url' => 'https://notice.0el.cc/',
    'uapi' => [
        [
            'url' => 'https://api.day.app/',
            'label' => '官方接口'
        ],
        [
            'url' => 'https://api.day.app/',
            'label' => '宏利云加速'
        ],
        [
            'url' => 'https://api.day.app/',
            'label' => '移动优化'
        ],
    ],
    // 发送POST请求到Node.js服务器
    'node_url' => 'http://127.0.0.1:3000/',
    "github_oauth" => [
        "client_id" => "Ov23lii9cjoB4PIXMkvV",
        "client_secret" => "15fba111a553f1b484ea418623b254e69132d2cf",//c41cfb388723678a22929926ceafa56e7d2cb1dd
        "redirect_uri" => "http://localhost:8848/"
    ]
];
