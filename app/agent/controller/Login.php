<?php

namespace app\agent\controller;

use app\admin\model\Agent;
use think\db\exception\DataNotFoundException;
use think\db\exception\DbException;
use think\db\exception\ModelNotFoundException;
use think\facade\Session;
use think\facade\View;
use think\response\Json;

class Login
{

    public function index()
    {
        return View::fetch();
    }

    public function login(): Json
    {
        $input = input();
        $agent = new Agent();
        $data = $agent->where(['username' => $input['username'], 'password' => $input['password']])->find();
        if (empty($data)) {
            return returnJson(201, '用户名或密码错误');
        }
        Session::set('agent', $data);
        return returnJson(200, '登录成功');
    }

    /**
     * @throws ModelNotFoundException
     * @throws DbException
     * @throws DataNotFoundException
     */
    public function register(): Json
    {
        $input = input();
        $agent = new Agent();
        $data = $agent->where(['username' => $input['username']])->find();
        if (!empty($data)) {
            return returnJson(201, '用户名已存在');
        }
        $res = [
            'username' => $input['username'],
            'password' => $input['password'],
            'token' => generateRandomString(16),
            'reg_ip' => request()->ip(),
            'useremail' => $input['useremail'] ?? '',
        ];

        $agent->save($res);
        return returnJson(200, '注册成功');
    }
}