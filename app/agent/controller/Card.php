<?php

namespace app\agent\controller;

use app\admin\model\AgentProject;
use think\db\exception\DataNotFoundException;
use think\db\exception\DbException;
use think\db\exception\ModelNotFoundException;
use think\facade\View;
use think\response\Json;

class Card
{

    public function index()
    {
        return View::fetch();
    }

    public function data()
    {
        $card = new \app\admin\model\Card();
        $data = [
            'rows' => $card->where('make', getAgent())->order('id', 'desc')->select(),
            'total' => $card->where('make', getAgent())->count()
        ];
        return json($data);
    }

    /**
     * 卡密生成【数量，类型，面值|价格等于数量乘以面值】
     * @return Json
     * @throws DataNotFoundException
     * @throws DbException
     * @throws ModelNotFoundException
     */
    public function create(): Json
    {
        $input = input();
        $ap = new AgentProject();
        $user_ap = $ap->where('agent_id', getAgent())->where('project_id', $input['project_id'])->find();
        if (empty($user_ap)) {
            return returnJson(201, '该项目不存在');
        }
        //计算传入的生成卡密数量卡密类型卡密面值，
        if ($input['num'] > 1000) {
            return returnJson(201, '生成数量不能超过1000');
        }
        //计算卡密价格
        switch ($input['value']) {
            case '1':
                $jia = $input['num'] * $user_ap['day_price'];
                break;
            case '2':
                $jia = $input['num'] * $user_ap['week_price'];
                break;
            case '3':
                $jia = $input['num'] * $user_ap['month_price'];
                break;
            case '4':
                $jia = $input['num'] * $user_ap['year_price'];
                break;
            case '5':
                $jia = $input['num'] * $user_ap['forever_price'];
                break;
            default:
                return returnJson(201, '请选择卡密类型');
        }
        if ($jia - $user_ap['balance'] < 0) {
            return returnJson(201, '余额不足');
        }
        //卡密面值转换
        switch ($input['value']) {
            case '1':
                $value = '1';
                break;
            case '2':
                $value = '7';
                break;
            case '3':
                $value = '30';
                break;
            case '4':
                $value = '365';
                break;
            case '5':
                $value = '-1';
                break;
            default:
                return returnJson(201, '卡密类型有误');
        }
        switch ($input['type']) {
            case '1':
                $type = '1';
                break;
            case '2':
                $type = '2';
                break;
            default:
                return returnJson(201, '卡密类型有误');
        }
        $out = [];
        for ($i = 0; $i <= $input['num']; $i++) {
            $cards = generateRandomString(16);
            $data = [
                'card' => $cards,
                'value' => $value,
                'type' => $type,
                'project_id' => $user_ap['project_id'],
                'admin_id' => $user_ap['admin_id'],
                'unlock' => $input['type'] == 1 ?? $input['unlock'] ?? 0,
                'make' => getAgent()
            ];
            $card = new \app\admin\model\Card();
            $card->save($data);
            if (empty($card)) {
                return returnJson(400, '添加失败');
            }
        }
        $user_ap->balance = $user_ap['balance'] - $jia;
        $user_ap->save();

        return returnJson(200, '添加成功', $out);
    }
}