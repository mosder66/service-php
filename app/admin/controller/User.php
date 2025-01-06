<?php
declare (strict_types=1);

namespace app\admin\controller;

use think\facade\View;
use think\Request;

class User
{
    /**
     * 显示资源列表
     *
     * @return string|\think\Response
     */
    public function index()
    {
        //判断是否携带action参数，data为获取数据，find为查询数据，save为更新或新增数据，为空则返回模板
        $input = input();
        $action = input('action', null);
        if ($action === 'data') {
            $userModel = new \app\admin\model\User();
            $data = [
                'rows' => $userModel->where('admin_id', getUserId())->select(),
                'total' => $userModel->where('admin_id', getUserId())->count()
            ];
            return json($data);
        } elseif ($action === 'find') {
            $input = input();
            $userModel = new \app\admin\model\User();
            $data = $userModel->where('admin_id', getUserId())->where('id', $input['id'])->find();
            return json($data);
        } elseif ($action === 'save') {
            $input = input();
            $userModel = new \app\admin\model\User();
            //判断是否携带id参数，为空则为新增，不为空则为更新
            if (isset($input['id'])) {
                $update = [
                    'status' => $input['status'] ?? 'y',
                ];
                $userModel->where('id', $input['id'])->update($update);
                return returnJson(200);
            }
            $check = $userModel->where('admin_id', getUserId())->where('username', $input['username'])->find();
            if ($check) {
                return returnJson(400, '用户名已存在');
            }
            $data = [
                'username' => $input['username'],
                'password' => md5($input['password']),
                'nickname' => $input['nickname'] ?? '',
                'email' => $input['email'] ?? '',
                'phone' => $input['phone'] ?? '',
                'status' => $input['status'] ?? 'y',
            ];
            $userModel->where('admin_id', getUserId())->save($data);
            return returnJson(200);
        } elseif ($action === 'del') {
            $input = input();
            $userModel = new \app\admin\model\User();
            $userModel->where('admin_id', getUserId())->where('id', $input['id'])->delete();
            return returnJson(200);
        }
        return View::fetch();

    }

}
