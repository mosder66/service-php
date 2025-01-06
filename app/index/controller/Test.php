<?php

namespace app\index\controller;

use easyWechat\Wechat;
use think\response\Json;

class Test
{
    public function index(string $code): Json
    {
        $wechat = new Wechat();
        $res = $wechat->miniapp_login($code);
        if (isset($res['errcode'])) {
            // 报错 $res['errmsg']
        }
        $openId = $res['openid'];
        // 业务处理
        return json($res);
    }

    public function pay()
    {
        $wechat = new Wechat();
        $payment = $wechat->payment();
        $res = $payment->prepay('1234567890', 'test');
        return json($res);
    }
}