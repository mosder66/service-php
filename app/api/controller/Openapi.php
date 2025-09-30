<?php

declare(strict_types=1);

namespace app\api\controller;

use app\admin\model\Apis;
use app\admin\model\Card;
use app\admin\model\Clockin;
use app\admin\model\Logs;
use app\admin\model\Notice;
use app\admin\model\Project;
use app\admin\model\User;
use app\admin\model\VerifyCode;
use app\api\validate\Param;
use Exception;
use think\db\exception\DataNotFoundException;
use think\db\exception\DbException;
use think\db\exception\ModelNotFoundException;
use think\exception\ValidateException;
use think\response\Json;

class Openapi
{

    /**
     * 获取默认项目配置
     * @return Project
     */
    private function getDefaultProjectConfig()
    {
        $project = new Project();
        // 获取第一个项目作为默认项目
        $projectData = $project->where('id', input('project_id'))->find();

        if (!$projectData) {
            return json("项目不存在");
        }
        return $projectData;
    }
}