<?php
declare (strict_types=1);

namespace app\agent\controller;

use think\facade\View;
use think\response\Json;

class Index
{
    /**
     * 首页
     * @return string
     */
    public function index(): string
    {
        $card = new \app\admin\model\Card();
        $project = new \app\admin\model\AgentProject();
        $res = [
            'card' => $card->where('make', getAgent())->count(),
            'project' => $project->where('agent_id', getAgent())->count(),
        ];
        return View::fetch('', ['data' => $res]);
    }
}
