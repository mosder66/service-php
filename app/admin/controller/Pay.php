<?php

namespace app\admin\controller;

use app\admin\enums\ProductEnum;
use app\admin\model\Order;
use think\db\exception\DataNotFoundException;
use think\db\exception\DbException;
use think\db\exception\ModelNotFoundException;
use think\facade\View;
use think\response\Json;
use think\response\Redirect;

/**
 * Class Pay
 * @package app\admin\controller
 * 支付相关
 */
class Pay
{
    public function index(): string
    {
        $product = ProductEnum::getMoneyProducts();
        View::assign('product', $product);
        return View::fetch();
    }

    /**
     * 支付提交
     * @return Json|Redirect
     * @throws DataNotFoundException
     * @throws DbException
     * @throws ModelNotFoundException
     */
    public function submit(): Json|Redirect
    {
        $order = new Order();
        $check = $order->where('admin_id', getUserId())->order('id', 'desc')->where('status', 0)->find();
        //判断上一次提交订单时间，create_time
        if ($check) {
            $time = $check->create_time;
            $now = time();
            $diff = $now - $time;
            if ($diff < 60) {
                return returnJson(400, '您有待支付订单，请不要重复提交');
            }
        }
        $input = input();
        if ($input['type'] == 'alipay') {
            $pay_type = 'alipay';
        } elseif ($input['type'] == 'wxpay') {
            $pay_type = 'wxpay';
        } else {
            return returnJson(400, 'error');
        }
        $out_trade_no = date('YmdHis');
        $amount = $input['money'];
        if ($amount <= 0 && $amount > 10000 && empty($input['param'])) {
            return returnJson(400, '充值金额不能小于0');
        }
        $url = get_pay_url($pay_type, '金额充值', $out_trade_no, $input['money'], $input['param'] ?? '');
        $order = new Order();
        $order->save([
            'order_id' => $out_trade_no,
            'user_id' => getUserId(),
            'money' => $input['money'],
            'pay_type' => $pay_type,
            'status' => 0,
            'type' => 'money'
        ]);
        return redirect($url);
    }

    public function notify(): Json
    {
        $input = input();
        $data = $input['data'] ?? '';
        $sign = $input['sign'] ?? '';
        $key = '123456';
        $sign_data = md5($data . $key);
        if ($sign_data == $sign) {
            $data = json_decode($data, true);
            $order = new \app\admin\model\Order();
            $order->where('order_id', $data['order_id'])->update(['status' => 3, 'pay_time' => time()]);
            return returnJson(200, 'success');
        } else {
            return returnJson(400, 'error');
        }
    }
}