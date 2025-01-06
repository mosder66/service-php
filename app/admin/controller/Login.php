<?php

declare(strict_types=1);

namespace app\admin\controller;

use app\admin\model\Admin;
use dh2y\qrcode\QRcode;
use think\db\exception\DataNotFoundException;
use think\db\exception\DbException;
use think\db\exception\ModelNotFoundException;
use think\facade\Cookie;
use think\facade\Session;
use think\facade\View;
use think\Response;
use think\response\Json;

class Login
{
    /**
     * 显示资源列表
     *
     * @param null $msg
     * @return string|Response
     */
    public function index($msg = null): string|Response
    {
        return View::fetch('login');
    }

    public function oauth(): void
    {
        // 获取参数
        $in = input();
        $url = $in['url'] ?? '';
        $code = $in['code'] ?? '';
        $state = $in['state'] ?? '';
        return;
    }

    /**
     * 显示创建资源表单页.
     *
     * @return Response
     * @throws DataNotFoundException
     * @throws DbException
     * @throws ModelNotFoundException
     */
    public function auth(): Response
    {
        $in = input();
        $adminModel = new Admin();
        $user = $adminModel->where('username', $in['username'])->find();
        if ($user['password'] == $in['password']) {
            $jwt = signToken($user);
            $data = [
                'username' => $user['username'],
                'nickname' => $user['nickname'],
                'id' => $user['id'],
                'accessToken' => signToken($user['id']),
            ];
            $auth = [
                'jwt' => $jwt,
                'token' => $user
            ];
            Session::clear();
            Session::set('user', $auth);
            Session::set('token', $jwt);
            Cookie::set('user', $user, 3600);
            return returnJson(200, '登录成功', $data);
        } else {
            return returnJson(400, '用户不存在');
        }
    }

    /**
     * @return Json
     */
    public function logout(): Json
    {
        Session::delete('token');
        Cookie::delete('token');
        return returnJson(200, '退出成功');
    }

    /**
     * @return Json
     * @throws DataNotFoundException
     * @throws DbException
     * @throws ModelNotFoundException
     */
    public function register(): Json
    {
        $in = input();
        $adminModel = new Admin();
        $user = $adminModel->where('username', $in['username'])->find();
        if ($user) {
            return returnJson(400, '用户名已存在');
        }
        $invite = $in['invite'] ?? '';
        if ($invite) {
            $inviteUser = $adminModel->where('username', $invite)->find();
            if (!$inviteUser) {
                return returnJson(400, '邀请码无效');
            }
        }
        $data = [
            'username' => $in['username'],
            'password' => $in['password'],
            'invite' => $in['invite'] ?? '',
            'useremail' => $in['useremail'] ?? '',
            'phone' => $in['phone'] ?? '',
            'nickname' => $in['nickname'] ?? '这个人居然没有昵称',
            'avatar' => '/uploads/avatar/default.png'
        ];
        $res = $adminModel->save($data);
        if ($res) {
            return returnJson(200, '注册成功');
        } else {
            return returnJson(400, '注册失败');
        }
    }

    /**
     * @return Json
     */
    public function getQrcode(): Json
    {
        $token = input('token', null);
        if ($token === null) return returnJson(400, '参数错误');
        // 获取 public 目录的绝对路径
        $code = new QRcode();
        $res = $code->png($token, false, 6)->logo(app()->getRootPath() . '/public/logo.png')->entry();

        return returnJson(200, '获取二维码成功', ['url' => $res]);
    }

    /**
     * @return Json
     * @throws DataNotFoundException
     * @throws DbException
     * @throws ModelNotFoundException
     */
    public function authQr(): Json
    {
        $in = input();
        $token = $in['token'] ?? '';
        if (!$token) return returnJson(400, '参数错误');
        //判断token有效性
        $res = checkToken($token);
        if (!$res) return returnJson(400, '二维码无效');
        if ($res['code'] != 200) return returnJson(400, '二维码无效');

        //开始解析token判断用户是否存在
        $adminModel = new Admin();
        $user = $adminModel->where('id', parseJwt($token)['id'])->find();
        if (empty($user)) {
            return returnJson(400, '用户不存在');
        }
        $jwt = signToken($token);
        $data = [
            'username' => 'admin',
            'id' => 1,
            'accessToken' => signToken($token),
            'token' => $jwt
        ];
        Session::set('token', $jwt);
        sendBarkNotification('登录提醒', '用户' . $user['username'] . '登录成功', $adminModel['bark']);
        return returnJson(200, '登录成功', $data);
    }
}
