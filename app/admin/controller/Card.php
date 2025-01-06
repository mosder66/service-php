<?php

namespace app\admin\controller;

use think\facade\View;

class Card
{
    public function index()
    {
        return View::fetch();
    }

    public function create()
    {
        $admin = new \app\admin\model\Admin();
        $card = $admin->where('id', getUserId())->find();
        $project = \app\admin\model\Project::where('admin_id', getUserId())->order('id', 'desc')->select();
        $data = [
            'admin' => $card,
            'project' => $project,
        ];
//        dd($data);
        return View::fetch('', ['data' => $data]);
    }

    public function data()
    {
        $card = new \app\admin\model\Card();
        $data = [
            'rows' => $card->order('id', 'desc')->select(),
            'total' => $card->count()
        ];
        return json($data);
    }

    public function save(): void
    {
        $input = input();
        $card = new \app\admin\model\Card();

    }

    public function del(): \think\response\Json
    {
        $input = input();
        $card = new \app\admin\model\Card();
        $card->where('id', $input['id'])->delete();
        return returnJson(200);
    }

    public function add()
    {
        $input = input();
        //判断数量是否为空或者大于1000，value是否为空，类型是否为空，项目是否为空
        if (empty($input['number'])) {
            return returnJson(400, '数量不能为空');
        }
        // 验证数量是否为正整数
        if (!is_numeric($input['number']) || $input['number'] <= 0 || floor($input['number']) != $input['number']) {
            return returnJson(400, '数量必须为正整数');
        }
        if ($input['number'] > 1000) {
            return returnJson(400, '数量不能大于1000');
        }
        if (empty($input['project'])) {
            return returnJson(400, '项目不能为空');
        }
        if (empty($input['value'])) {
            return returnJson(400, '面值不能为空');
        }
        if (empty($input['type'])) {
            return returnJson(400, '类型不能为空');
        }
        $project = new \app\admin\model\Project();
        $project_data = $project->where('admin_id', getUserId())->where('id', $input['project'])->find();
        if (empty($project_data)) {
            return returnJson(400, '项目不存在');
        }

        //额度计算
        $admin = new \app\admin\model\Admin();
        $admin_data = $admin->where('id', getUserId())->find();
        $balance = $admin_data['balance'] - $input['number'];
        if ($balance < 0) {
            return returnJson(400, '余额不足');
        }

        $out = [];
        for ($i = 0; $i <= $input['number']; $i++) {
            $cards = generateRandomString(16);
            $data = [
                'card' => $cards,
                'value' => $input['value'],
                'type' => $input['type'],
                'project_id' => $input['project'],
                'admin_id' => getUserId(),
                'unlock' => $input['type'] == 1 ?? $input['unlock'] ?? 0,
            ];
//            array_push($out,$cards.'</br>');
            $card = new \app\admin\model\Card();
            $card->save($data);
            if (empty($card)) {
                return returnJson(400, '添加失败');
            }
        }
        $admin->where('id', getUserId())->update(['card' => $balance]);
        return returnJson(200, '添加成功', $out);
    }
}