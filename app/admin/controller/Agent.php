<?php
declare (strict_types=1);

namespace app\admin\controller;

use think\facade\View;
use think\Request;

class Agent
{
    public function index()
    {
        $input = input('action', null);
        if ($input == 'data') {
            $agent = new \app\admin\model\AgentProject();
            $data = [
                'rows' => $agent->where('admin_id', getUserId())->with(['agent', 'card'])->order('id', 'desc')->select(),
                'total' => $agent->where('admin_id', getUserId())->count(),
            ];
            return json($data);
        } elseif ($input == 'save') {
            $input = input();
            $agent = new \app\admin\model\AgentProject();
            if (isset($input['id'])) {
                $agent->where('id', $input['id'])->update($input);
                return returnJson(200);
            } else {
                $user = new \app\admin\model\Agent();
                $user_data = $user->where('token', $input['token'])->find();
                if (empty($user_data)) {
                    return returnJson(400, '用户不存在');
                }
                $data = [
                    'admin_id' => getUserId(),
                    'agent_id' => $user_data['id'],
                    'project_id' => $input['project_id'],
                    'day_price' => $input['day_price'] ?? 0,
                    'week_price' => $input['week_price'] ?? 0,
                    'month_price' => $input['month_price'] ?? 0,
                    'year_price' => $input['year_price'] ?? 0,
                    'forever_price' => $input['forever_price'] ?? 0,
                    'wallet' => $input['wallet'] ?? 0,
                ];
                $agent->save($data);
                return returnJson(200);
            }
        } elseif ($input == 'del') {
            $input = input();
            $agent = new \app\admin\model\AgentProject();
            $agent->where('admin_id', getUserId())->where('id', $input['id'])->delete();
            return returnJson(200);
        }
        return View::fetch();
    }
}
