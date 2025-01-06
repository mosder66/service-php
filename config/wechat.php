<?php
return [
    'app_id' => '',
    'secret' => '',
    // 指定 API 调用返回结果的类型：array(default)/collection/object/raw/自定义类名
    'response_type' => 'array',
    // V2 支付配置
    'pay' => [
        'mch_id' => '',
        // V2 密钥
        'key' => '',
        // 绝对路径
        'cert_path' => '',
        // 绝对路径
        'key_path' => '',
        'notify_url' => ''
    ]
];