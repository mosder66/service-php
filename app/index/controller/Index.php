<?php
declare (strict_types=1);

namespace app\index\controller;

use think\facade\Cache;

class Index
{
    public function index()
    {
        phpinfo();
        exit();
//        $check = Cache::get("code_mosder6@hotmail.com");
//        dump($check);
//        $mail = sendEmail('mosder6@hotmail.com', '好友列表', '你不玩这个游戏了吗',  'smtp.163.com','az16cn@163.com', 'TRXCFVJPRUYLOCIS', 465);
//        $mail = sendEmail('mosder6@hotmail.com', '好友列表', '你不玩这个游戏了吗',  'smtp.qq.com','952867293@qq.com', 'gdlubloburywbeii', 465);
////        $mail = sendMail('好友列表','你不玩这个游戏了吗？', 'mosder6@hotmail.com');
//
//        dump($mail);


//        $notice = '谢谢回顾';
//        $prizeList = [
//            1 => 1, //一等奖中奖概率10%
//            2 => 50,//二等奖中奖概率50%
//            3 => 20,//三等奖中奖概率20%
//            4 => 20//四等奖中奖概率20%
//        ];
//
//        $prizeName = [
//            1 => '一等奖',
//            2 => '二等奖',
//            3 => '三等奖',
//            4 => '四等奖',
//        ];
////奖项的设置和概率可以手动设置化;
//        $total = array_sum($prizeList);
//
//        foreach ($prizeList as $key => $value) {
//            $randNumber = mt_rand(1, $total);
//            if ($randNumber <= $value) {
//                $notice = $prizeName[$key];
//                break;
//            } else {
//                $total -= $value;
//            }
//        }
//
//        var_dump($notice);


//        $city = getCity();
//        return json($city);
//        Cache::clear();
//        exit();
//        $value = 'hello1';
//        //会话id为键值，链接token为值
//        Cache::tag('qr')->set('name1', $value, 300);
////        通过查询地址去判断会话id否登录成功
//        $res = Cache::get('name1');
//        return json($res);
//        $res = sendBark('测试消息', '测试消息内容', 'ckoGA8opuCidvcyFxqAVUU');

//        return json(Session::get('user'));

//        $to = 'mosder6@hotmail.com';
//        $subject = '测试邮件';
//        $body = '测试邮件内容';
//        $username = '952867293@qq.com';
//        $password = 'khpyroenwoitbfdi';
//        $host = 'smtp.qq.com';
//        $port = 465;
//        $mail = sendEmail($to, $subject, $body,  $host,$username, $password, $port);
//        dump($mail);
//        return '您好！这是一个[index]示例应用';
    }
}
