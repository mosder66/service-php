<?php

namespace app\shop\controller;

use think\db\exception\DataNotFoundException;
use think\db\exception\DbException;
use think\db\exception\ModelNotFoundException;
use think\response\Json;

class Api
{
    public function index(): string
    {
        return '禁止访问2页面，访问记录已被系统记录并审核，请立即关闭当前页面。';
    }

    /**
     * @return Json
     * @throws DataNotFoundException
     * @throws DbException
     * @throws ModelNotFoundException
     */
    public function get_notice(): Json
    {
        $input = input('code', null);
        if (!$input) {
            return json(['code' => -1, 'msg' => '参数错误']);
        }
        $shopConfig = new \app\admin\model\ShopConfig();
        $config = $shopConfig->where('web_site_code', $input)->find();
        if (!$config) {
            return json(['code' => -2, 'msg' => '店铺不存在']);
        }
        $notice = $config['web_site_notice'];
        return json(['code' => 200, 'data' => $notice]);
    }
}