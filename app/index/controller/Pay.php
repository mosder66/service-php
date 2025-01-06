<?php

namespace app\index\controller;

use app\admin\enums\ProductEnum;
use app\admin\model\Order;
use think\response\Json;

class Pay
{
    public function index()
    {
        return returnJson(200, '页面为保护名单，当前访问信息已被记录');
    }

    public function submit()
    {
        $input = input();
        $url = get_pay_url();
    }


    /**
     * 支付回调
     * @return Json
     */
    public function notify(): Json
    {
        $input = input();
        $check = pay_notify($input['type'], $input['out_trade_no'], $input['trade_no'], $input['name'], $input['money'], $input['param'], $input['trade_status'], $input['sign_type'], $input['sign']);
        if ($check) {
            $order = new Order();
            $order_info = $order->where('order_id', $input['out_trade_no'])->where('status', 1)->find();
            if (!$order_info) {
                return returnJson(400, '订单已完成');
            }
            if ($order_info['type'] == 'money') {
                $admin = new \app\admin\model\Admin();
                $admin->where('id', $order_info['user_id'])->setInc('money', $order_info['money']);
                $admin->save();
            } elseif ($order_info['type'] == 'card') {
                //发卡
                //创建一个对应类型的卡密
                $card = new \app\admin\model\Card();
                $product = ProductEnum::getProduct('card', $order_info['value']); // 示例商品索引
                $create = $card->create([
                    'type' => 1,
                    'card' => generateRandomString(16),
                    'status' => 0,
                    'value' => $product['value'],
                    'unlock' => 1,
                    'sell' => true
                ]);
                if ($create) {
                    $card_id = $create->id;
                    $card_info = $card->where('id', $card_id)->find();
                    return returnJson(200, '支付成功', $card_info);
                } else {
                    return returnJson(400, '创建卡密失败请联系客服');
                }
            } elseif ($order_info['type'] == 'vip') {
                //续费
                $user = new \app\admin\model\User();
                $user_info = $user->where('id', $order_info['user_id'])->find();
                $user->where('id', $order_info['user_id'])->update(['vip_time' => $user_info['vip_time'] + $order_info['money']]);
                $user->save();
                return returnJson(200, '支付成功');
            }
            $order->where('order_id', $input['out_trade_no'])->update(['status' => 1, 'pay_time' => time()]);
            $order->save();
            return returnJson(200, '支付成功');
        } else {
            return returnJson(400, '支付失败');
        }
    }

    public function pay()
    {
        //
    }

    public function return()
    {
        //
    }
}