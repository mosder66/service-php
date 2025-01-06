<?php

namespace app\agent\controller;

use think\facade\View;

class Info
{

    public function index()
    {
        $user = new \app\admin\model\Agent();
        $data = $user->where('id', getAgent())->find();
        return View::fetch('', ['data' => $data]);
    }

    public function save()
    {
        $user = new \app\admin\model\Agent();
        $data = $user->where('id', getAgent())->find();
        $data->save($_POST);
        return returnJson(200, '修改成功');
    }
}