<?php

namespace app\admin\controller;

use app\admin\model\Apis;
use app\admin\model\Logs;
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

    public function create()
    {
        $admin = new \app\admin\model\Admin();
        $data = [
            'admin' => $admin->where('id', getUserId())->find()
        ];
        return View::fetch('', ['data' => $data]);
    }

    public function data()
    {
        $pro = new \app\admin\model\Project();

        $data = [
            'rows' => $pro->select(),
            'total' => $pro->count()
        ];
        return json($data);
    }

    public function notice()
    {
        return View::fetch();
    }

    public function apis()
    {
        // 获取输入参数，action 默认值为 null
        $action = input('action', null);
        if ($action === 'data') {
            $apiModel = new Apis();
            $userId = getUserId();
            // 一次性查询数据和总数
            $rows = $apiModel->where('project_id', $userId)->select();
            $total = count($rows);
            $data = [
                'rows' => $rows,
                'total' => $total
            ];
            return json($data);
        } elseif ($action === 'save') {
            $input = input();
            $apiModel = new Apis();
            //判断是否携带id参数
            if (isset($input['id'])) {
                $update = [
                    'status' => $input['status'] ?? 'y',
                ];
                $apiModel->where('id', $input['id'])->update($update);
                return returnJson(200);
            }
            //判断project_id是否为空则为创建接口
            if (empty($input['project_id'])) {
                return returnJson(400, '项目id不能为空');
            }
            if (empty($input['path'])) {
                return returnJson(400, '接口路径不能为空');
            }
            $check = $apiModel->where('path', $input['path'])->where('project_id', $input['project_id'])->find();
            if ($check) {
                return returnJson(400, '接口已存在');
            }
            $data = [
                'path' => $input['path'],
                'code' => generateRandomString(5),
                'visit' => 0,
                'project_id' => $input['project_id'],
                'admin_id' => getUserId(),
            ];
            $apiModel->save($data);
            return returnJson(200);
        } elseif ($action === 'del') {
            $input = input();
            $apiModel = new Apis();
            $apiModel->where('admin_id', getUserId())->where('id', $input['id'])->delete();
            return returnJson(200);
        } elseif ($action === 'find') {
            $input = input();
            $apiModel = new Apis();
            $data = $apiModel->where('admin_id', getUserId())->where('id', $input['id'])->find();
            return returnJson(200, '', $data);
        }
        $project = new \app\admin\model\Project();
        $data = [
            'project' => $project->where('admin_id', getUserId())->select()
        ];
        return View::fetch('', ['data' => $data]);
    }

    public function save()
    {
        $input = input();
        //判断name，icon是否为空
        if (empty($input['name']) || empty($input['icon'])) {
            return returnJson(400, '参数错误');
        }
        $admin = new \app\admin\model\Admin();
        $admin_data = $admin->where('id', getUserId())->find();
        $pro = $admin_data['project'] - 1;
        if ($pro < 0) {
            if ($admin_data['balance'] - 20 < 0.01) {
                return returnJson(400, '余额不足/项目额度不足');
            }
            $admin->where('id', getUserId())->update(['balance' => $admin_data['balance'] - 20]);
        } else {
            $admin->where('id', getUserId())->update(['project' => $pro]);
        }

        $model = new \app\admin\model\Project();
        $data = [
            'name' => $input['name'],
            'icon' => $input['icon'],
            'key' => generateRandomString(16),
            'notes' => $input['notes'] ?? '',
            'secure_type' => $input['secure_type'] ?? '0',
            'secure_key' => $input['secure_key'] ?? generateRandomString(32),
            'admin_id' => getUserId(),
        ];
        $model->save($data);
        return returnJson(200);
    }

    /**
     * @return Json|string
     * @throws DataNotFoundException
     * @throws DbException
     * @throws ModelNotFoundException
     */
    public function logs(): Json|string
    {
        $input = input('action', null);
        if ($input === 'data') {
            $logs = new Logs();
            $data = [
                'rows' => $logs->where('admin_id', getUserId())->order('id', 'desc')->select(),
                'total' => $logs->where('admin_id', getUserId())->count()
            ];
            return json($data);
        } elseif ($input === 'del') {
            $input = input();
            $logs = new Logs();
            $logs->where('admin_id', getUserId())->where('id', $input['id'])->delete();
            return returnJson(200);
        } elseif ($input == 'save') {
            $input = input();
            $logs = new Logs();
            if (isset($input['id'])) {
                $update = [
                    'content' => $input['content']
                ];
                $logs->where('id', $input['id'])->update($update);
                return returnJson(200);
            } else {
                $data = [
                    'content' => $input['content'],
                    'admin_id' => getUserId()
                ];
                $logs->save($data);
                return returnJson(200);
            }
        }
        return View::fetch();
    }
}