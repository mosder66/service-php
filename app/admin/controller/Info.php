<?php

namespace app\admin\controller;

use app\admin\model\Admin;
use think\db\exception\DataNotFoundException;
use think\db\exception\DbException;
use think\db\exception\ModelNotFoundException;
use think\facade\Filesystem;
use think\facade\Request;
use think\facade\View;

class Info
{
    public function index()
    {
        $admin = new Admin();
        $data = $admin->where('id', getUserId())->find();
        return View::fetch('', ['data' => $data]);
    }

    public function getInfo()
    {
        $admin = new Admin();
        try {
            $data = $admin->where('id', getUserId())->find();
        } catch (DataNotFoundException|ModelNotFoundException|DbException $e) {
            return returnJson(500, '服务器错误' . $e->getMessage());
        }
        return returnJson(200, '获取成功', $data);
    }

    public function pic()
    {
        // 检查是否有文件上传
        if (!Request::file('avatar')) {
            return returnJson(400, '未上传文件');
        }

        // 获取上传的文件
        $file = Request::file('avatar');

        // 验证文件是否合法
        if (!$file->validate(['size' => 1024 * 1024 * 2, 'ext' => 'jpg,png,gif'])) {
            return returnJson(400, '文件不合法');
        }

        // 移动文件到指定目录
        $info = $file->move(Filesystem::getDisk('public')->getAdapter()->getPathPrefix() . 'uploads/avatar');

        if ($info) {
            // 获取文件路径
            $filePath = '/uploads/avatar/' . $info->getFilename();

            // 更新数据库中的头像路径
            $admin = new Admin();
            $result = $admin->where('id', getUserId())->update(['avatar' => $filePath]);

            if ($result) {
                return returnJson(200, '上传成功', ['avatar' => $filePath]);
            } else {
                return returnJson(500, '更新失败');
            }
        } else {
            // 上传失败
            return returnJson(500, '上传失败');
        }
    }

    public function invite()
    {
        $input = input('action', null);
        if ($input == 'data') {
            $admin = new Admin();
            $data = [
                'rows' => $admin->where('invite', getUserId())->count(),
                'list' => $admin->where('invite', getUserId())->select()
            ];
            return json($data);
        }
        $admin = new Admin();
        $data = $admin->where('id', getUserId())->find();
        $url = 'http://' . $_SERVER['HTTP_HOST'] . '/admin/login/register?invite=' . $data['username'];
        $res = ['url' => $url, 'user' => $data];
        return View::fetch('', ['data' => $res]);
    }
}