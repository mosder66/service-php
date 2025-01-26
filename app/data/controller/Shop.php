<?php

namespace app\data\controller;

use app\admin\model\Card;
use app\admin\model\Order;
use app\admin\model\ShopConfig;
use app\admin\model\ShopGoods;
use think\db\exception\DataNotFoundException;
use think\db\exception\DbException;
use think\db\exception\ModelNotFoundException;
use think\response\Json;

/**
 * 发卡网对接接口
 * Class Shop
 */
class Shop
{
    public function index(): string
    {
        return '此页面禁止访问，本次访问信息已被记录：' . request()->ip();
    }

    /**
     * 提卡接口，所需传递参数如下
     * 1，支付订单号 order_id
     * 2，支付金额 money
     * 3，商户订单号
     * 4，购买账号|手机号|邮件【可留空但要谨慎】
     * 5，需要提卡类型【类型，面值】 shopList商品ID
     * 返回参数code（200成功data下返回卡密）
     * 此方法不会进行校验支付状态仅做签名数据完整性，商户端业务逻辑需要自行校验支付状态本方法仅做提卡需求
     * @param $id
     * @return Json
     * @throws DataNotFoundException
     * @throws DbException
     * @throws ModelNotFoundException
     */
    function deliver($id): Json
    {
        $input = input();
        //需要传入订单id，金额，签名，商品id
        if (empty($input['order_id']) || empty($input['goods_id']) || empty($input['money']) || empty($input['sign'] || empty($input['account']))) {
            return result(1, '参数错误');
        }
        $shopConfig = new ShopConfig();
        $shopData = $shopConfig->where('api_code', $id)->find();
        if (empty($shopData)) {
            return result(1, '商户不存在');
        }
        if ($shopData['status'] != 0) {
            return result(1, '商户状态异常');
        }
        //计算签名
        $sign = md5($shopData['api_key'] . $input['order_id'] . $input['goods_id'] . $input['money']);
        if ($sign !== $input['sign']) {
            return result(1, '签名错误');
        }
        //开始生成对应shop list卡密下的卡密
        $shopList = new ShopGoods();
        $shopListData = $shopList->where('id', $input['goods_id'])->where('status', 0)->where('admin_id', $shopData['admin_id'])->find();
        if (empty($shopListData)) {
            return result(1, '商品不存在');
        }
        //得到商品列表数据开始生成对应卡密
        $cardCode = generateRandomString(16);
        $cardModel = new Card();
        $cardData = [
            'admin_id' => $shopData['admin_id'],
            'project_id' => $shopListData['project_id'],
            'card' => $cardCode,
            'value' => $shopListData['value'],
            'status' => 1,
            'type' => $shopListData['type']
        ];
        if ($cardModel->save($cardData)) {
            $orderModel = new Order();
            $orderData = [
                'admin_id' => $shopData['admin_id'],
                'order_id' => $input['order_id'],
                'goods_id' => $input['goods_id'],
                'money' => $input['money'],
                'status' => 1,
                'type_id' => $cardModel->id,
                'pay' => $input['pay'] ?? "未提供",
                'account' => $input['account'] ?? null,
                'value' => $shopListData['value'],
                'type' => $shopListData['type'],
                'ip' => $input['ip'] ?? null,
            ];
            $orderModel->save($orderData);
            return result(200, '提卡成功', ['card' => $cardCode]);
        }
        return result(1, '生成卡密失败');
    }

    public function findOrder($id): Json
    {
        $input = input();
        if (empty($input['order_id']) || empty($input['sign'])) {
            return result(1, '参数错误');
        }
        $shopConfig = new ShopConfig();
        $shopData = $shopConfig->where('api_code', $id)->find();
        if (empty($shopData)) {
            return result(1, '商户不存在');
        }
        //计算签名
        $sign = md5($shopData['api_key'] . $input['order_id']);
        if ($sign !== $input['sign']) {
            return result(1, '签名错误');
        }
        $orderModel = new Order();
        $orderData = $orderModel->where('order_id', $input['order_id'])->where('admin_id', $shopData['admin_id'])->find();
        if (empty($orderData)) {
            return result(1, '订单不存在');
        }
        return result(200, 'success', $orderData);
    }

    public function getGoods($id): Json
    {
        $input = input();
        if (empty($input['sign'])) {
            return result(1, '参数错误');
        }
        $shopConfig = new ShopConfig();
        $shopData = $shopConfig->where('api_code', $id)->find();
        if (empty($shopData)) {
            return result(1, '商户不存在');
        }
        $sign = md5($shopData['api_key'] . $id);
        if ($sign !== $input['sign']) {
            return result(1, '签名错误');
        }
        $shopGoods = new ShopGoods();
        $shopGoodsData = $shopGoods->where('admin_id', $shopData['admin_id'])->where('status', 0)->select();
        return result(200, 'success', $shopGoodsData);
    }
}