<?php
// 这是系统自动生成的公共文件

/**
 * 获取当前登录的用户ID
 * @return mixed
 */
function getAgent(): int
{
    $userid = \think\facade\Session::get('agent');
    return $userid['id'];
}