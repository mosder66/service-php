<?php
// 这是系统自动生成的公共文件


function result($code, $msg, $data = []): \think\response\Json
{
    if (is_string($code)) {
        $data = $code;
        $code = 200;
    }

    return json([
        'code' => $code,
        'msg' => $msg,
        'data' => $data
    ]);
}