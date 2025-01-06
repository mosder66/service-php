<?php
declare (strict_types=1);

namespace app\admin\controller;

use app\admin\model\Card;
use app\admin\model\Logs;
use app\admin\model\Order;
use app\admin\model\Project;
use app\admin\model\User;
use think\facade\View;

class Index
{
    public function index()
    {
        return View::fetch('public/index');
    }

    public function main()
    {
        $user = new User();
        $project = new Project();
        $card = new Card();
        $order = new Order();

        $orderModel = new Order();
        // 获取当前日期和一周前的日期
        $today = date('Y-m-d');
        $oneWeekAgo = date('Y-m-d', strtotime('-6 days')); // 注意：一周前应该是6天前

// 查询一周以来的每一天的新增订单总数
        $ordersCount = $orderModel
            ->where('create_time', '>=', $oneWeekAgo . ' 00:00:00')
            ->where('create_time', '<=', $today . ' 23:59:59')
            ->field('DATE(create_time) as date, COUNT(*) as count')
            ->group('DATE(create_time)')
            ->order('date')
            ->select();

        // 将结果转换为数组格式
        $ordersCountArray = [];
        foreach ($ordersCount as $order) {
            $ordersCountArray[date('w', strtotime($order['date']))] = $order['count'];
        }

// 填充缺失的天数（如果一周不完整）
        for ($i = 0; $i < 7; $i++) {
            if (!isset($ordersCountArray[$i])) {
                $ordersCountArray[$i] = 0;
            }
        }
// 重新索引数组
        $ordersCountArray = array_values($ordersCountArray);

        // 获取当前日期和一周前的日期
        $today = date('Y-m-d');
        $oneWeekAgo = date('Y-m-d', strtotime('-6 days')); // 注意：一周前应该是6天前

// 查询一周以来的每一天的新增订单总数
        $userCount = $user
            ->where('create_time', '>=', $oneWeekAgo . ' 00:00:00')
            ->where('create_time', '<=', $today . ' 23:59:59')
            ->field('DATE(create_time) as date, COUNT(*) as count')
            ->group('DATE(create_time)')
            ->order('date')
            ->select();

        // 将结果转换为数组格式
        $userCountArray = [];
        foreach ($userCount as $order) {
            $userCountArray[date('w', strtotime($order['date']))] = $order['count'];
        }

// 填充缺失的天数（如果一周不完整）
        for ($i = 0; $i < 7; $i++) {
            if (!isset($userCountArray[$i])) {
                $userCountArray[$i] = 0;
            }
        }
// 重新索引数组
        $userCountArray = array_values($userCountArray);
        // 查询 active 最新时间戳小于 300 秒的数据列表
        $active = new Logs();
        $currentTime = time();
        $thresholdTime = $currentTime - 300;
        $adminId = getUserId();

        $activeList = $active
            ->where('active', '<', $thresholdTime)
            ->where('admin_id', $adminId)
            ->order('active', 'desc')
            ->select();
        // 数据
        $data = [
            'user' => $user->count(),
            'project' => $project->count(),
            'card' => $card->count(),
            'order' => $order->count(),
            'money' => $order->where('status', 3)->sum('money'),
            // 准备前端需要的数据
            'dashChartBarsData' => [
                'labels' => ['周一', '周二', '周三', '周四', '周五', '周六', '周日'],
                'datasets' => [
                    [
                        'label' => '订单数量',
                        'data' => $ordersCountArray
                    ],
                    [
                        'label' => '注册用户',
                        'data' => $userCountArray
                    ]
                ]
            ],
            'activeList' => $activeList
        ];
        return View::fetch('', ['data' => $data]);
    }
}
