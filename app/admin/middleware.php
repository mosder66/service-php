<?php
// 这是系统自动生成的middleware定义文件
use app\admin\middleware\CheckLogin;

return [
    // 验证是否登录
//    \app\admin\middleware\Auth::class,
    CheckLogin::class
];
