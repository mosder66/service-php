<?php

namespace app\admin\controller;

use app\admin\enums\ProductEnum;
use app\admin\model\Order;
use think\facade\Cookie;
use think\facade\Session;
use think\Request;

class Test
{
    public function index(): \think\response\Json
    {
        $res = Session::all();
//        Session::clear();
        Cookie::getCookie();
        return json($res);
//        return app()->getRootPath();
//phpinfo();
//exit();
//        // 加载所有商品
//        $allProducts = ProductEnum::getMoneyProducts();
////        return json($allProducts);
//
//        // 获取 money 类型的商品
//        $moneyProducts = ProductEnum::getProductsByType('money');
//        dump($moneyProducts);
//
//        // 获取 card 类型的第一个商品
//        $cardProduct = ProductEnum::getProduct('card', 0);
//        dump($cardProduct);
//
//        // 获取 vip 类型的第二个商品
//        $vipProduct = ProductEnum::getProductByPriceAndType('vip', 3);
//        dump($vipProduct);
//        return ProductEnum::getProductByPriceAndType('card',2)['value'];
    }
}