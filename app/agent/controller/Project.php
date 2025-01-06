<?php

namespace app\agent\controller;

use think\db\exception\DataNotFoundException;
use think\db\exception\DbException;
use think\db\exception\ModelNotFoundException;
use think\facade\View;
use think\response\Json;

class Project
{
    public function index()
    {
        return View::fetch();
    }

    /**
     * @return Json
     * @throws DataNotFoundException
     * @throws DbException
     * @throws ModelNotFoundException
     */
    public function data(): Json
    {
        $ap = new \app\admin\model\AgentProject();
        $data = $ap->where('agent_id', getAgent())->select();
        $res = [
            'rows' => $data,
            'total' => $ap->where('agent_id', getAgent())->count(),
        ];
        return json($res);
    }

    public function del(): Json
    {
        $ap = new \app\admin\model\AgentProject();
        $ap->where('agent_id', getAgent())->where('id', input('id'))->delete();
        if (empty($ap->where('agent_id', getAgent())->where('id', input('id'))->find())) {
            return returnJson(201, '删除失败');
        }
        return returnJson(200, '删除成功');
    }
}