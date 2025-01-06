<?php
declare (strict_types=1);

namespace app\shop\controller;

use think\facade\View;
use think\Request;

class Index
{
    public function index($code = null): string
    {
        if (!$code) {
            return 'introduce';
        }
        $shopConfig = new \app\admin\model\ShopConfig();
        $config = $shopConfig->where('web_site_code', $code)->find();
        if (!$config) {
            return View::fetch('error');
        }
        $shopGoods = new \app\admin\model\ShopGoods();
        $goods = $shopGoods->where('admin_id', $config['admin_id'])->select();
        // 解析轮播图数据
        $carouselImages = json_decode($config['img'], true);
        $data = [
            'config' => $config,
            'shop' => $goods,
            'code' => $code,
            'carouselImages' => $carouselImages,
        ];
        return View::fetch('', $data);
    }

    public function order(Request $request)
    {
        $code = $request->param('code');
        // 处理订单逻辑
        // 例如：
        // $orderModel = new \app\admin\model\Order();
        // $order = $orderModel->where('shop_code', $code)->find();

        // 返回视图或其他响应
        return View::fetch('order', ['code' => $code]);
    }
}
