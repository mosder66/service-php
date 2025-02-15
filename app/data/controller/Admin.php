<?php

namespace app\data\controller;

use app\admin\model\Action;
use app\admin\model\Agent;
use app\admin\model\AgentProject;
use app\admin\model\Apis;
use app\admin\model\Card;
use app\admin\model\Clockin;
use app\admin\model\FeedBack;
use app\admin\model\Goods;
use app\admin\model\LoginLog;
use app\admin\model\Logs;
use app\admin\model\Notice;
use app\admin\model\Order;
use app\admin\model\Project;
use app\admin\model\Rank;
use app\admin\model\ShopConfig;
use app\admin\model\ShopGoods;
use app\admin\model\User;
use Exception;
use think\db\exception\DataNotFoundException;
use think\db\exception\DbException;
use think\db\exception\ModelNotFoundException;
use think\exception\ValidateException;
use think\facade\Cache;
use think\facade\Filesystem;
use think\facade\Request;
use think\facade\Validate;
use think\response\Json;

class Admin
{
    public function index(): string
    {
//        return phpinfo();
        return request()->ip();
    }

    public function login(): Json
    {
        $input = input();
        $user = new \app\admin\model\Admin();
        $check = $user->where(['username' => $input['username'], 'password' => $input['password']])->find();
        if ($check) {
            // 查询最近五分钟内的登录记录
            $fiveMinutesAgo = date('Y-m-d H:i:s', strtotime('-5 minutes'));
            $log = new LoginLog();
            $recentLog = $log->where('userid', $check['id'])
                ->where('create_time', '>=', $fiveMinutesAgo)
                ->find();

//            if ($recentLog) {
//                return returnJson(400, '登录过于频繁，请5分钟后再试');
//            }
            $token = signToken($check);
            $data = [
                'avatar' => $check['avatar'],
                'username' => "admin",
                'nickname' => "小铭",
                'accessToken' => $token,
                'refreshToken' => "eyJhbGciOiJIUzUxMiJ9.adminRefresh",
                'expires' => "2030/10/30 00:00:00",
            ];
            $request = [
                'userid' => $check['id'],
                'ip' => request()->ip(),
                'type' => '1',
                'token' => $token,
                'system' => getOS(),
                'browser' => getBrowser(),
                'login_type' => 'pass'
            ];
            $log->save($request);
//            sendBark('登录成功', '您的账号已在IP：' . request()->ip() . '登录', $check['bark'] ?? '');
            return returnJson(200, '登录成功', $data);
        } else {
            return returnJson(400, '账号或密码错误');
        }
    }

    public function register(): Json
    {
        $input = input();
        $check = Cache::get("code_{$input['email']}");
        if ($check != $input['verifyCode']) {
            return returnJson(400, '验证码错误');
        }
        //判断前端传入的用户名密码邮箱是否为空
        if (empty($input['username']) || empty($input['email']) || empty($input['password'])) {
            return returnJson(400, '请填写完整');
        }
        $user = new \app\admin\model\Admin();
        $check = $user->where(['username' => $input['username'], 'useremail' => $input['email']])->find();
        if ($check) {
            return returnJson(400, '账号或邮箱已存在');
        }
        $data = [
            'username' => $input['username'],
            'useremail' => $input['email'],
            'password' => $input['password'],
            'nickname' => $input['username'],
            'avatar' => '/static/images/avatar.png',
            'ip' => request()->ip(),
        ];
        $user->save($data);
        return returnJson(200, '注册成功');
    }

    /**
     * 请求更改密码
     *
     * 该方法用于处理用户请求更改密码的过程它首先验证用户是否存在，
     * 然后生成一个验证码，并将其发送给用户，同时确保用户不会在短时间内重复发送请求
     *
     * @return Json 返回一个JSON对象，包含请求状态和消息
     * @throws DataNotFoundException
     * @throws DbException
     * @throws ModelNotFoundException
     */
    public function requestChangePassword(): Json
    {
        // 通过令牌获取用户ID
        $userId = getUserIdByToken();
        // 实例化Admin用户模型
        $user = new \app\admin\model\Admin();
        // 根据用户输入的邮箱查找用户数据
        $userData = $user->where('useremail', input('email'))->find();
        // 如果用户不存在，返回错误信息
        if (!$userData) {
            return returnJson(400, '用户不存在');
        }
        // 检查缓存中是否存在未过期的验证码，以防止重复发送
        $check = Cache::get("pass_{$userId}");
        if ($check) {
            return returnJson(400, '请勿重复发送');
        }
        // 生成验证码
        $verificationCode = rand(100000, 999999);
        // 将验证码存储到 Redis，设置过期时间为 5 分钟缓存在3600秒之后过期
        Cache::set("pass_{$userId}", $verificationCode, 3600);
        // 返回成功信息
        return returnJson(200, '验证码已发送');
    }

    public function ChangePassword(): Json
    {
        $input = input();
        $admin = new \app\admin\model\Admin();
        $check = $admin->where(['useremail' => $input['email']])->find();
        if ($check) {
            $getCode = Cache::get("pass_{$check['id']}");
            if ($getCode == $input['verifyCode']) {
                $admin->save(['password' => $input['password']]);
                Cache::delete("pass_{$check['id']}");
                return returnJson(200, '密码修改成功');
            } else {
                return returnJson(400, '验证码错误');
            }
        } else {
            return returnJson(400, '账号或邮箱错误');
        }
    }

    public function sendVerifyCode(): Json
    {
        $input = input();
        $verificationCode = rand(100000, 999999);
        $send = sendMailVerifyCode($input['email'], $verificationCode);
        if (!$send['status']) {
            return returnJson(400, '发送失败');
        }
        $check = Cache::get("code_{$input['email']}");
        if ($check) {
            return returnJson(400, '请勿重复发送');
        }
        Cache::set("code_{$input['email']}", $verificationCode, 180);
        return returnJson(200, '验证码已发送');
    }

    public function getQrCode(): Json
    {
        $token = generateRandomString(32);
        $url = request()->domain() . '/data/admin/authQr?token=' . $token;
        $qsign = generateRandomString(16);
        //将token保存到缓存的键中，将qsign作为值，并且时间为三分钟
        Cache::set($qsign, $token, 180);
        return returnJson(200, '获取二维码成功', ['url' => $url, 'qsign' => $qsign]);
    }

    public function getQrCodeStatus(): Json
    {
        $input = input();
        $token = input('qsign');
        try {
            $cacheKey = Cache::get($token);
        } catch (Exception $e) {
            return returnJson(400, '请求错误：' . $e->getMessage());
        }
        if (empty($cacheKey)) {
            return returnJson(401, '二维码已失效');
        } else {
            if (!isset($input['auth'])) {
                return returnJson(400, '等待扫码');
            }
            $jwt = parseJwt($input['auth']);
            if ($jwt['code'] == 200) {
//                return returnJson(200, '扫码成功', $jwt['decoded_token']['data']['id']);
                $admin = \app\admin\model\Admin::where('id', $jwt['decoded_token']['data']['id'])->find();
                $token = signToken($admin);
                $data = [
                    'avatar' => $admin['avatar'],
                    'username' => "admin",
                    'nickname' => "小铭",
                    'accessToken' => $token,
                    'refreshToken' => "eyJhbGciOiJIUzUxMiJ9.adminRefresh",
                    'expires' => "2030/10/30 00:00:00",
                ];
                $request = [
                    'userid' => $admin['id'],
                    'ip' => request()->ip(),
                    'type' => '1',
                    'token' => $token,
                    'system' => getOS(),
                    'browser' => getBrowser(),
                    'login_type' => 'qrLogin'
                ];
                $log = new LoginLog();
                $log->save($request);
                sendBark('登录成功', '您的账号通过扫方式在IP：' . request()->ip() . '登录成功', $admin['bark']);
                if ($admin) {
                    return returnJson(200, '登录成功', $data);
                } else {
                    return returnJson(400, '用户不存在');
                }
            } else {
                return returnJson(400, '身份验证失败');
            }
        }
    }


    public function getAdminInfo(): Json
    {
        $user = new \app\admin\model\Admin();
        $data = $user->where('id', getUserIdByToken())->find();
        $res = $data->toArray();
        return returnJson(200, '获取成功', $res);
    }

    public function getAdminLogList(): Json
    {
        $log = new LoginLog();
        $data = $log->where('userid', getUserIdByToken())->order('id desc')->paginate(10)->toArray();
        return returnJson(200, '获取成功', $data);
    }

    public function sendBark()
    {
        $input = input();
        $res = new \app\admin\model\Admin();
        $check = $res->where('id', getUserIdByToken())->find();
        $verificationCode = rand(100000, 999999);
        sendBark('绑定账户', '您的验证码为：' . $verificationCode, $input['key']);
        Cache::set('bark_' . $check['id'], $verificationCode, 180);
        return returnJson(200, '发送成功', (array)$res);
    }

    public function getBark()
    {
        $input = input();
        $userId = getUserIdByToken();
        $bark = Cache::get('bark_' . $userId);
        if ($bark == $input['code']) {
            $res = new \app\admin\model\Admin();
            $res->find($userId);
            $user = $res->save(['bark' => $input['key']]);
            Cache::delete('bark_' . $userId);
            return returnJson(200, '绑定成功');
        }
        return returnJson(400, '验证码错误');
    }

    public function clockinList(): Json
    {
        $userId = getUserIdByToken();
        $clocking = new Clockin();

        // 查询所有签到记录
        $data = $clocking->where('user_id', $userId)
            ->order('create_time desc')
            ->select();

        $consecutiveDays = 0;
        $previousDate = null;

        foreach ($data as $record) {
            $currentDate = date('Y-m-d', strtotime($record['create_time']));

            if ($previousDate === null) {
                $consecutiveDays = 1;
            } elseif ($previousDate === date('Y-m-d', strtotime('+1 day', strtotime($currentDate)))) {
                $consecutiveDays++;
            } else {
                break; // 如果不连续，停止计数
            }
            $previousDate = $currentDate;
        }

        return returnJson(200, '获取成功', ['list' => $data, 'consecutiveDays' => $consecutiveDays]);
    }

    public function uploadAvatar(): Json
    {
        $file = Request::file('file');
        $validate = Validate::rule(["image" => "image|fileExt:jpg,png|fileSize:20480"]);
        $result = $validate->check(["image" => $file]);

        if (!$result) {
            return returnJson(400, '上传失败');
        } else {
            $info = Filesystem::getDisk('public');
            if ($info) {
                $filePath = '/uploads/avatar/' . $info->getFilename();
                $admin = new Admin();
                $result = $admin->where('id', getUserIdByToken())->update(['avatar' => $filePath]);
                if ($result) {
                    return returnJson(200, '上传成功', ['avatar' => $filePath]);
                } else {
                    return returnJson(500, '更新失败');
                }
            }
        }
        return returnJson(500, '上传失败');
    }


    public function clockin(): Json
    {
        $userId = getUserIdByToken();
        $today = date('Y-m-d');

        // 查询当天是否有签到记录
        $clocking = new Clockin();
        $record = $clocking->where('user_id', $userId)
            ->where('user_type', '0')
            ->whereTime('create_time', '>=', $today)
            ->find();

        if ($record) {
            return returnJson(400, '今天已经签到过了');
        } else {
            // 创建新的签到记录
            $newRecord = [
                'user_id' => $userId,
                'ip' => request()->ip(),
                'reward_type' => '0',
                'value' => '1',
                'user_type' => '0'
            ];
            $clocking->save($newRecord);
            return returnJson(200, '签到成功');
        }
    }

    public function raffle(): Json
    {
        $notice = '谢谢回顾';
        $prizeList = [
            1 => 1, //一等奖中奖概率10%
            2 => 50,//二等奖中奖概率50%
            3 => 20,//三等奖中奖概率20%
            4 => 20//四等奖中奖概率20%
        ];

        $prizeName = [
            1 => '一等奖',
            2 => '二等奖',
            3 => '三等奖',
            4 => '四等奖',
        ];
        //奖项的设置和概率可以手动设置化;
        $total = array_sum($prizeList);

        foreach ($prizeList as $key => $value) {
            $randNumber = mt_rand(1, $total);
            if ($randNumber <= $value) {
                $notice = $prizeName[$key];
                break;
            } else {
                $total -= $value;
            }
        }
        return returnJson(200, '中奖通知', ['prize' => $notice]);
    }

    public function refreshToken(): Json
    {
        $input = input();
        $token = signToken(getUserIdByToken($input['refreshToken']));
        return returnJson(200, '刷新成功', ['accessToken' => $token]);
    }

    public function logout(): Json
    {
        return returnJson(200, '退出成功');
    }

    /**
     * 获取面板数据
     * @return Json
     */
    public function dashboard(): Json
    {
        $user = new User();
        $data = $user->where('admin_id', getUserIdByToken())->count();
        $project = new Project();
        $data2 = $project->where('admin_id', getUserIdByToken())->count();
        $card = new Card();
        $data3 = $card->where('admin_id', getUserIdByToken())->count();
        $order = new Order();
        $data4 = $order->where('admin_id', getUserIdByToken())->count();


        // 获取 card 总数
        $totalCards = $data3;
        //获取用户总数
        $totalUsers = $data;

        // 获取 start_time 不为空的 card 数量
        $nonEmptyStartTimeCards = $card->whereNotNull('start_time')->count();
        //获取vip_time大于当前时间的数量
        $vipTimeCards = $user->where('vip_time', '>', time())->count();

        // 计算百分比并保留一位小数
        $cardPercentage = $totalCards > 0 ? round(($nonEmptyStartTimeCards / $totalCards) * 100, 1) : 0;
        $vipTimePercentage = $totalUsers > 0 ? round(($vipTimeCards / $totalUsers) * 100, 1) : 0;

        //统计七天内的变化数据
        // 获取当前日期和一周前的日期
        $today = date('Y-m-d');
        $oneWeekAgo = date('Y-m-d', strtotime('-6 days'));

        // 初始化日期数组
        $dates = [];
        for ($i = 0; $i < 7; $i++) {
            $dates[] = date('Y-m-d', strtotime("-{$i} days"));
        }

        // 初始化数据数组
        $requireData = array_fill(0, 7, 0);

        // 查询一周以来的每一天的新增用户总数
        $userQuery = User::where('admin_id', getUserIdByToken())
            ->where('create_time', '>=', $oneWeekAgo . ' 00:00:00')
            ->where('create_time', '<=', $today . ' 23:59:59')
            ->field('DATE(create_time) as date, COUNT(*) as count')
            ->group('DATE(create_time)')
            ->order('date')
            ->select();

        // 查询一周以来的每一天的新增卡密总数
        $cardQuery = Card::where('admin_id', getUserIdByToken())
            ->where('create_time', '>=', $oneWeekAgo . ' 00:00:00')
            ->where('create_time', '<=', $today . ' 23:59:59')
            ->field('DATE(create_time) as date, COUNT(*) as count')
            ->group('DATE(create_time)')
            ->order('date')
            ->select();

        // 获取查询结果
        $userResults = $userQuery->toArray();
        $cardResults = $cardQuery->toArray();

        // 初始化数据数组
        $requireData = array_fill(0, 7, 0);
        $questionData = array_fill(0, 7, 0);

        // 填充用户数据
        foreach ($userResults as $result) {
            $index = array_search($result['date'], $dates);
            if ($index !== false) {
                $requireData[$index] = $result['count'];
            }
        }

        // 填充卡密数据
        foreach ($cardResults as $result) {
            $index = array_search($result['date'], $dates);
            if ($index !== false) {
                $questionData[$index] = $result['count'];
            }
        }

        // 返回数据
        $res = [
            'chartData' => [
                [
                    'icon' => 'GroupLine',
                    'bgColor' => '#effaff',
                    'color' => '#41b6ff',
                    'duration' => 2200,
                    'name' => '用户总数',
                    'value' => $data,
                    'percent' => '+88%',
                    'data' => [2101, 5288, 4239, 4962, 6752, 5208, 7450]
                ],
                [
                    'icon' => 'Question',
                    'bgColor' => '#fff5f4',
                    'color' => '#e85f33',
                    'duration' => 1600,
                    'name' => '订单总数',
                    'value' => $data4,
                    'percent' => '+70%',
                    'data' => [2216, 1148, 1255, 788, 4821, 1973, 4379]
                ],
                [
                    'icon' => 'CheckLine',
                    'bgColor' => '#eff8f4',
                    'color' => '#26ce83',
                    'duration' => 1500,
                    'name' => '卡密总数',
                    'value' => $data3,
                    'percent' => '+99%',
                    'data' => [861, 1002, 3195, 1715, 3666, 2415, 3645]
                ],
                [
                    'icon' => 'Smile',
                    'bgColor' => '#f6f4fe',
                    'color' => '#7846e5',
                    'duration' => 100,
                    'name' => '成交金额',
                    'value' => $data2,
                    'percent' => '+100%',
                    'data' => [100]
                ]
            ],
            'progressData' => [
                [
                    'week' => '卡密占比',
                    'color' => '#41b6ff',
                    'duration' => 100,
                    'percentage' => $cardPercentage
                ], [
                    'week' => '会员用户',
                    'color' => '#93564D',
                    'duration' => 100,
                    'percentage' => $vipTimePercentage
                ], [
                    'week' => '卡密占比',
                    'color' => '#41b6ff',
                    'duration' => 100,
                    'percentage' => $vipTimePercentage
                ], [
                    'week' => '卡密占比',
                    'color' => '#41b6ff',
                    'duration' => 100,
                    'percentage' => $vipTimePercentage
                ]
            ],
            'barChartData' => [
                [
                    'requireData' => $requireData,
                    'questionData' => $questionData
                ],
                [
                    'requireData' => $requireData,
                    'questionData' => $questionData
                ]
            ]
        ];
        return returnJson(200, '获取成功', $res);
    }

    /**
     * 获取大屏数据
     * @return Json
     */
    public function bigData(): Json
    {
        $data = [
            ["from" => "上海", "to" => "北京", "value" => 100],
            ["from" => "广州", "to" => "北京", "value" => 70],
            ["from" => "哈尔滨", "to" => "北京", "value" => 30],
            ["from" => "青岛", "to" => "北京", "value" => 50],
            ["from" => "南昌", "to" => "北京", "value" => 20],
            ["from" => "银川", "to" => "北京", "value" => 10],
            ["from" => "拉萨", "to" => "北京", "value" => 80],
            ["from" => "西安", "to" => "北京", "value" => 55],
            ["from" => "乌鲁木齐", "to" => "北京", "value" => 90],
            ["from" => "南宁", "to" => "哈尔滨", "value" => 10],
            ["from" => "东莞", "to" => "哈尔滨", "value" => 100],
        ];
        return returnJson(200, '获取成功', $data);
    }

    /**
     * 获取商城配置
     * @return Json
     * @throws DataNotFoundException
     * @throws DbException
     * @throws ModelNotFoundException
     */
    public function getShopConfig(): Json
    {
        $config = new ShopConfig();
        $data = $config->where('admin_id', getUserIdByToken())->find();
        if ($data) {
            return returnJson(200, '获取成功', $data->toArray());
        } else {
            return returnJson(400, '您还未开通商城');
        }
    }

    public function saveShopConfig(): Json
    {
        $input = input();
        $config = new ShopConfig();
        $admin = $config->where('admin_id', getUserIdByToken())->find();
        if ($admin) {
            $data = $config->save($input);
            if ($data) {
                return returnJson(400, '保存失败');
            }
            return returnJson(200, '保存成功');
        } else {
            return returnJson(400, '未开通商铺');
        }
    }

    public function getUserList(): Json
    {
        $user = new User();
        $data = $user->where('admin_id', getUserIdByToken())->select();
        $res = [
            'list' => $data,
            'total' => $user->where('admin_id', getUserIdByToken())->count(),
            "pageSize" => 10,
            "currentPage" => 1
        ];
        return returnJson(200, '获取成功', $res);
    }

    public function getUserInfo(): Json
    {
        $input = input();
        $user = new User();
        $data = $user->where('admin_id', getUserIdByToken())->where('id', $input['id'])->find();
        if (!$data) {
            return returnJson(400, '用户不存在');
        }
        return returnJson(200, '获取成功', [$data]);
    }

    public function searchUser(): Json
    {
        $input = input();
        $user = new User();
        $data = $user->where('admin_id', getUserIdByToken())->where('username', 'like', '%' . $input['keyword'] . '%')->select();
        if (!$data) {
            return returnJson(400, '用户不存在');
        } else {
            return returnJson(200, '获取成功', [$data]);
        }
    }

    public function saveUser(): Json
    {
        $input = input();
        $user = new User();
        if (isset($input['id'])) {
            $data = $user->where('admin_id', getUserIdByToken())->where('id', $input['id'])->find();
            if (!$data) {
                return returnJson(400, '用户不存在');
            }
            $data->save($input);
            return returnJson(200, '修改成功');
        } else {
            $data = $user->where('admin_id', getUserIdByToken())->where('username', $input['username'])->find();
        }
        if ($data) {
            return returnJson(400, '用户已存在');
        }
        $user->save($input);
        return returnJson(200, '添加成功');
    }

    public function deleteUser(): Json
    {
        $input = input();
        $user = new User();
        $data = $user->where('admin_id', getUserIdByToken())->where('id', $input['id'])->find();
        if (!$data) {
            return returnJson(400, '用户不存在');
        }
        $data->delete();
        return returnJson(200, '删除成功');
    }

    public function getProjectList(): Json
    {
        $project = new Project();
        $data = $project->where('admin_id', getUserIdByToken())->select();
        $res = [
            'list' => $data,
            'total' => $data->where('admin_id', getUserIdByToken())->count(),
            "pageSize" => 10,
            "currentPage" => 1
        ];
        return returnJson(200, '获取成功', $res);
    }

    public function getProjectInfo(): Json
    {
        $input = input();
        $project = new Project();
        $data = $project->where('admin_id', getUserIdByToken())->where('id', $input['id'])->find();
        if (!$data) {
            return returnJson(400, '项目不存在');
        }
        return returnJson(200, '获取成功', [$data]);
    }

    public function searchProject(): Json
    {
        $input = input();
        $project = new Project();
        $data = $project->where('admin_id', getUserIdByToken())->where('name', 'like', '%' . $input['keyword'] . '%')->select();
        if (!$data) {
            return returnJson(400, '项目不存在');
        } else {
            return returnJson(200, '获取成功', [$data]);
        }
    }

    public function saveProject(): Json
    {
        $input = input();
        $project = new Project();
        if (isset($input['id'])) {
            $data = $project->where('admin_id', getUserIdByToken())->where('id', $input['id'])->find();
            if (!$data) {
                return returnJson(400, '项目不存在');
            }
            $data->save($input);
            return returnJson(200, '修改成功');
        } else {
            $data = $project->where('admin_id', getUserIdByToken())->where('name', $input['name'])->find();
            if ($data) {
                return returnJson(400, '项目已存在');
            }
            $idata = [
                'admin_id' => getUserIdByToken(),
                'name' => $input['name'],
                'status' => '0',
                'login_type' => $input['login_type'],
                'card_num' => $input['card_num'] ?? 0,
                'secure_type' => $input['secure_type'] ?? "0",
                'secure_key' => $input['secure_key'] ?? "123456",
            ];
            $project->save($idata);
        }
        return returnJson(200, '添加成功');
    }

    public function deleteProject(): Json
    {
        $input = input();
        $project = new Project();
        $data = $project->where('admin_id', getUserIdByToken())->where('id', $input['id'])->find();
        if (!$data) {
            return returnJson(400, '项目不存在');
        }
        $data->delete();
        return returnJson(200, '删除成功');
    }

    public function getAgentList(): Json
    {
        $agent = new AgentProject();

        $input = input();
        // 构建查询条件
        $query = $agent->where('admin_id', getUserIdByToken())->with(['agent', 'card'])->order('id', 'desc');

        // 根据传入的 card 参数进行模糊匹配
        if (!empty($input['agent_id'])) {
            $query->where('agent_id', 'like', '%' . $input['agent_id'] . '%');
        }

        // 根据传入的 status 参数进行精确匹配
        if (isset($input['status']) && $input['status'] !== '') {
            $query->where('status', $input['status']);
        }

        // 获取分页参数
        $page = isset($input['page']) ? intval($input['page']) : 1;
        $pageSize = isset($input['pageSize']) ? intval($input['pageSize']) : 10;

        // 执行查询并分页
        $data = $query->paginate([
            'list_rows' => $pageSize,
            'page' => $page,
        ]);

        // 构建响应数据
        $res = [
            'list' => $data->items(),
            'total' => $data->total(),
            'pageSize' => $pageSize,
            'currentPage' => $page,
        ];

        return returnJson(200, '获取成功', $res);
    }

    public function getAgentInfo(): Json
    {
        $input = input();
        $agent = new AgentProject();
        $data = $agent->where('admin_id', getUserIdByToken())->where('id', $input['id'])->find();
        if (!$data) {
            return returnJson(400, '代理不存在');
        }
        return returnJson(200, '获取成功', [$data]);
    }

    public function searchAgent(): Json
    {
        $input = input();
        $agent = new AgentProject();
        $data = $agent->where('admin_id', getUserIdByToken())->where('id', 'like', '%' . $input['keyword'] . '%')->select();
        if (!$data) {
            return returnJson(400, '代理不存在');
        } else {
            return returnJson(200, '获取成功', [$data]);
        }
    }

    public function saveAgent(): Json
    {
        $input = input();
        $agent = new AgentProject();
        if (isset($input['id'])) {
            $data = $agent->where('admin_id', getUserIdByToken())->where('id', $input['id'])->find();
            if (!$data) {
                return returnJson(400, '代理不存在');
            }
            $data->save($input);
            return returnJson(200, '修改成功');
        } else {
            $check = new Agent();
            $checkData = $check->where('token', $input['token'])->find();
            if (!$checkData) {
                return returnJson(400, 'token不存在');
            }
            $data = $agent->where('admin_id', getUserIdByToken())->where('agent_id', $checkData['id'])->find();
            if ($data) {
                return returnJson(400, '代理已存在');
            } else {
//                $agent->save($input);
                return returnJson(200, '添加成功');
            }
        }
    }

    public function deleteAgent(): Json
    {
        $input = input();
        $agent = new AgentProject();
        $data = $agent->where('admin_id', getUserIdByToken())->where('id', $input['id'])->find();
        if (!$data) {
            return returnJson(400, '代理不存在');
        }
        $data->delete();
        return returnJson(200, '删除成功');
    }

    /**
     * @throws DbException
     */
    public function getCardList(): Json
    {
        $card = new Card();
        $input = input();
        // 构建查询条件
        $query = $card->with('projectName')->where('admin_id', getUserIdByToken())->order('id', 'desc');

        // 根据传入的 card 参数进行模糊匹配
        if (!empty($input['card'])) {
            $query->where('card', 'like', '%' . $input['card'] . '%');
        }
        // 根据传入的 project_id 参数进行精确匹配
        if (!empty($input['project_id'])) {
            $query->where('project_id', $input['project_id']);
        }

        // 根据传入的 status 参数进行精确匹配
        if (isset($input['status']) && $input['status'] !== '') {
            $query->where('status', $input['status']);
        }

        // 获取分页参数
        $page = isset($input['page']) ? intval($input['page']) : 1;
        $pageSize = isset($input['limit']) ? intval($input['limit']) : 10;

        // 执行查询并分页
        $data = $query->paginate([
            'list_rows' => $pageSize,
            'page' => $page,
        ]);

        // 处理查询结果，追加 project_name 字段
        $list = array_map(function ($item) {
            if ($item->projectName) {
                $item->project_name = $item->projectName->name;
            } else {
                $item->project_name = null;
            }
            return $item;
        }, $data->items());

        $res = [
            'list' => $list,
            'total' => $data->total(),
            'pageSize' => $pageSize,
            'currentPage' => $page,
        ];

        return returnJson(200, '获取成功', $res);
    }

    public function getCardInfo(): Json
    {
        $input = input();
        $card = new Card();
        $logs = new Logs();
        $data = $card->where('admin_id', getUserIdByToken())->where('id', $input['id'])->find();
        if (!$data) {
            return returnJson(400, '卡密不存在');
        }
        $log = $logs->where('type', 'card')->where('account', $data['card'])->where('admin_id', getUserIdByToken())->order('id', 'desc')->select();
        $res = [
            'info' => $data,
            'list' => $log
        ];
        return returnJson(200, '获取成功', $res);
    }

    public function searchCard(): Json
    {
        $input = input();
        $card = new Card();
        $data = $card->where('admin_id', getUserIdByToken())->where('card', 'like', '%' . $input['keyword'] . '%')->select();
        if (!$data) {
            return returnJson(400, '卡密不存在');
        } else {
            return returnJson(200, '获取成功', [$data]);
        }
    }

    public function saveCard(): Json
    {
        $input = input();
        $card = new Card();
        if (isset($input['id'])) {
            $data = $card->where('admin_id', getUserIdByToken())->where('id', $input['id'])->find();
            if (!$data) {
                return returnJson(400, '卡密不存在');
            }
            $data->save($input);
            return returnJson(200, '修改成功', $data->toArray());
        } else {
            return returnJson(200, '添加成功');
        }
    }

    public function createCard(): Json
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
        if (empty($input['project_id'])) {
            return returnJson(400, '项目不能为空');
        }
        if (empty($input['value'])) {
            return returnJson(400, '面值不能为空');
        }
        if (empty($input['type'])) {
            return returnJson(400, '类型不能为空');
        }
        $project = new Project();
        $project_data = $project->where('admin_id', getUserIdByToken())->where('id', $input['project_id'])->find();
        if (empty($project_data)) {
            return returnJson(400, '项目不存在');
        }

        //额度计算
        $admin = new \app\admin\model\Admin();
        $admin_data = $admin->where('id', getUserIdByToken())->find();
        $balance = $admin_data['card'] - $input['number'];
        if ($balance < 0) {
            return returnJson(400, '余额不足');
        }
        switch ($input['type']) {
            case 1:
                $type = 1;
                break;
            case 2:
                break;
            default:
                return returnJson(400, '类型错误');
        }


        if ($input['feature'] == 1) {
            // 大小写混合
            $options = [
                'uppercase' => true,
                'lowercase' => true
            ];
        } else {
            $options = [
                'uppercase' => true,
                'lowercase' => false
            ];
        }
        if ($input['length'] == 8) {
            $length = 8;
        } else if ($input['length'] == 16) {
            $length = 16;
        } else {
            $length = 32;
        }
        $out = [];
        for ($i = 0; $i < $input['number']; $i++) {
            $cards = generateRandomString($length, $options);
            $data = [
                'card' => $cards,
                'value' => $input['value'],
                'type' => $type,
                'project_id' => $input['project_id'],
                'admin_id' => getUserIdByToken(),
                'unlock' => $input['type'] == 1 ?? $input['unlock'] ?? 0,
                'status' => 1,
            ];
            array_push($out, $cards . '</br>');
            $card = new Card();
            $card->save($data);
            if (empty($card)) {
                return returnJson(400, '添加失败');
            }
        }
        $admin->where('id', getUserIdByToken())->update(['card' => $balance]);
        return returnJson(200, '添加成功', $out);
    }

    public function deleteCard(): Json
    {
//        $input = input();
//        $card = new \app\admin\model\Card();
//        $data = $card->where('admin_id',getUserIdByToken())->where('id',$input['id'])->find();
//        if (!$data){
//            return returnJson(400, '卡密不存在');
//        }
//        $data->delete();
//        return returnJson(200, '删除成功');
        $input = input();
        $ids = $input['id']; // 假设前端传入的 id 是一个数组

        if (!is_array($ids)) {
            return returnJson(400, '参数格式错误，id 应该是一个数组');
        }

        $card = new Card();
        $userId = getUserIdByToken();

        // 检查所有 ID 是否存在
//        $existingIds = $card->where('admin_id', $userId)->whereIn('id', $ids)->column('id');
//
//        if (count($existingIds) !== count($ids)) {
//            $missingIds = array_diff($ids, $existingIds);
//            return returnJson(400, "以下卡密 ID 不存在: " . implode(', ', $missingIds));
//        }

        foreach ($ids as $id) {
            $data = $card->where('admin_id', $userId)->where('id', $id)->find();
            if (!$data) {
                return returnJson(400, "卡密 ID {$id} 不存在");
            }
            $data->delete();
        }

        return returnJson(200, '删除成功');
    }

    public function getAction()
    {
        $action = new Action();
        $data = $action->select();
        $res = [
            'list' => $data,
            'total' => $data->count(),
            "pageSize" => 10,
            "currentPage" => 1
        ];
        return returnJson(200, '获取成功', $res);
    }

    public function getApiList(): Json
    {
        $input = input();
        $api = new Apis();
        $query = $api->where('admin_id', getUserIdByToken())->with(['actionLabel', 'projectName'])->order('id', 'desc');

        // 根据传入的 name 参数进行模糊匹配
        if (!empty($input['name'])) {
            $query->where('code', $input['name']);
        }

        // 根据传入的 project_id 参数进行精确匹配
        if (!empty($input['project_id'])) {
            $query->where('project_id', $input['project_id']);
        }

        // 根据传入的 status 参数进行精确匹配
        if (isset($input['status']) && $input['status'] !== '') {
            $query->where('status', $input['status']);
        }

        // 获取分页参数
        $page = isset($input['currentPage']) ? intval($input['currentPage']) : 1;
        $pageSize = isset($input['pageSize']) ? intval($input['pageSize']) : 10;

        // 执行查询并分页
        $data = $query->paginate([
            'list_rows' => $pageSize,
            'page' => $page,
        ]);


        // 获取配置数组
        $config = config('web.uapi');
        $list = array_map(function ($item) use ($config) {
            $item->api = [];
            $uapi = $item->uapi ?? []; // 使用临时变量
            foreach ($config as $value) {
                $uapi[] = [
                    'url' => $value['url'] . $item['code'],
                    'label' => $value['label']
                ];
            }
            // 添加 Action 模型中的 label 字段
            if ($item->actionLabel) {
                $item->action_label = $item->actionLabel->label;
            } else {
                $item->action_label = null;
            }
            // 添加 Project 模型中的 name 字段
            if ($item->projectName) {
                $item->project_name = $item->projectName->name;
            } else {
                $item->project_name = null;
            }
            $item->uapi = $uapi; // 将修改后的数组赋值回去
            return $item;
        }, $data->items());
        $res = [
            'list' => $list,
            'total' => $data->total(),
            'pageSize' => $pageSize,
            'currentPage' => $page,
        ];

        return returnJson(200, '获取成功', $res);
    }
//    public function getApiList(): Json
//    {
//        $input = input();
//        $api = new Apis();
//        $data = $api->where('admin_id', getUserIdByToken())->with(['actionLabel', 'projectName'])->order('id', 'desc')->select();
//        // 获取配置数组
//        $config = config('web.uapi');
//        foreach ($data as $item) {
//            $item->api = [];
//            $uapi = $item->uapi ?? []; // 使用临时变量
//            foreach ($config as $value) {
//                $uapi[] = [
//                    'url' => $value['url'] . $item['code'],
//                    'label' => $value['label']
//                ];
//            }
//            // 添加 Action 模型中的 label 字段
//            if ($item->actionLabel) {
//                $item->action_label = $item->actionLabel->label;
//            } else {
//                $item->action_label = null;
//            }
//            // 添加 Project 模型中的 name 字段
//            if ($item->projectName) {
//                $item->project_name = $item->projectName->name;
//            } else {
//                $item->project_name = null;
//            }
//            $item->uapi = $uapi; // 将修改后的数组赋值回去
//        }
//        $res = [
//            'list' => $data,
//            'total' => $data->count(),
//            "pageSize" => 10,
//            "currentPage" => 1
//        ];
//
//        return returnJson(200, '获取成功', $res);
//    }

    public function createApi(): Json
    {
        $input = input();
        $api = new Apis();
        if (empty($input['project_id'])) {
            return returnJson(400, '项目不能为空');
        }
        if (empty($input['action'])) {
            return returnJson(400, '接口不能为空');
        }
        $check = $api->where('admin_id', getUserIdByToken())->where('project_id', $input['project_id'])->where('path', $input['action'])->find();
        if ($check) {
            return returnJson(400, '接口已存在');
        }
        //防止前端数据劫持，判断传入的action进行转换
        $act = new Action();
        $actData = $act->where('action', $input['action'])->find();
        if (empty($actData)) {
            return returnJson(400, '接口不存在');
        }
        $data = $api->create([
            'admin_id' => getUserIdByToken(),
            'project_id' => $input['project_id'],
            'path' => $actData['action'],
            'code' => generateRandomString(5),
            'status' => '1',
            'visit' => '0'
        ]);
        if (!$data) {
            return returnJson(400, '添加失败');
        }
        return returnJson(200, '添加成功');
    }

    public function saveApi(): Json
    {
        $input = input();
        $api = new Apis();
        if (isset($input['id'])) {
            $data = $api->where('admin_id', getUserIdByToken())->find($input['id']);
            if (!$data) {
                return returnJson(400, '数据不存在');
            }
            $data->save($input);
            return returnJson(200, '保存成功');
        } else {
            return returnJson(400, '参数错误');
        }
    }

    public function getLoginLog(): Json
    {
        $log = new Logs();
        $data = $log->where('admin_id', getUserIdByToken())->order('id desc')->select();
        $res = [
            'list' => $data,
            'total' => $data->where('admin_id', getUserIdByToken())->count(),
            "pageSize" => 10,
            "currentPage" => 1
        ];
        return returnJson(200, '获取成功', $res);
    }

    /**
     * @throws DataNotFoundException
     * @throws ModelNotFoundException
     * @throws DbException
     */
    public function getShopGoods(): Json
    {
        $input = input();
        $goods = new ShopGoods();
        if (isset($input['id'])) {
            $data = $goods->where('admin_id', getUserIdByToken())->find($input['id']);
            return returnJson(200, '获取成功', $data);
        }
        $data = $goods->where('admin_id', getUserIdByToken())->order('id desc')->select();
        $res = [
            'list' => $data,
            'total' => $data->where('admin_id', getUserIdByToken())->count(),
            "pageSize" => 10,
            "currentPage" => 1
        ];
        return returnJson(200, '获取成功', $res);
    }

    public function getNotice(): Json
    {
        $input = input();
        $notice = new Notice();
        // 获取参数
        $limit = isset($input['limit']) ? (int)$input['limit'] : 10;
        $page = isset($input['page']) ? (int)$input['page'] : 1;
        $title = $input['title'] ?? null;

        // 构建查询条件
        $query = $notice->where('admin_id', getUserIdByToken());

        if ($title) {
            $query->where('title', 'like', '%' . $title . '%');
        }

        // 获取分页数据
        $data = $query->order('id desc')->paginate($limit, false, ['page' => $page]);

        $res = [
            'list' => $data->items(),
            'total' => $data->total(),
            'pageSize' => $limit,
            'currentPage' => $page
        ];

        return returnJson(200, '获取成功', $res);
    }

    public function saveNotice(): Json
    {
        $input = input();
        $notice = new Notice();
        if (isset($input['id'])) {
            $data = $notice->where('admin_id', getUserIdByToken())->find($input['id']);
            if (!$data) {
                return returnJson(400, '数据不存在');
            }
            $data->save($input);
            return returnJson(200, '保存成功');
        } else {
            //id不存在则为新增数据
            $notice->create([
                'admin_id' => getUserIdByToken(),
                'title' => $input['titles'],
                'content' => $input['content'],
                'status' => $input['status'],
                'ip' => request()->ip(),
                'project_id' => $input['project_id'] ?? 0,
            ]);
            return returnJson(200, '添加成功');
        }
    }

    public function getFeedback(): Json
    {
        $input = input();
        $feedback = new Feedback();
        if (isset($input['id'])) {
            $data = $feedback->where('admin_id', getUserIdByToken())->find($input['id']);
            return returnJson(200, '获取成功', $data);
        } else {
            $data = $feedback->where('admin_id', getUserIdByToken())->order('id desc')->select();
            $res = [
                'list' => $data,
                'total' => $data->where('admin_id', getUserIdByToken())->count(),
                "pageSize" => 10,
                "currentPage" => 1
            ];
            return returnJson(200, '获取成功', $res);
        }
    }

    public function saveFeedback(): Json
    {
        $input = input();
        $feedback = new Feedback();
        if (isset($input['id'])) {
            $data = $feedback->where('admin_id', getUserIdByToken())->find($input['id']);
            if (!$data) {
                return returnJson(400, '数据不存在');
            }
            $data->save($input);
            return returnJson(200, '保存成功');
        }
        return returnJson(400, '参数错误');
    }

    public function delFeedback(): Json
    {
        $input = input();
        $feedback = new Feedback();
        if (isset($input['id'])) {
            $data = $feedback->where('admin_id', getUserIdByToken())->find($input['id']);
            if (!$data) {
                return returnJson(400, '数据不存在');
            }
            $data->delete();
            return returnJson(200, '删除成功');
        } else {
            return returnJson(400, '参数错误');
        }
    }

    public function uploadInject(): Json
    {
        // 获取上传的文件
        $file = request()->file('file');

        if (!$file) {
            return returnJson(400, '未上传文件');
        }

        // 获取 project 参数
        $project = input('project_id');

        if (empty($project)) {
            return returnJson(400, 'project 参数缺失');
        }

        // 验证文件是否合法
        $validate = [
            'file' => 'fileSize:2048000|fileExt:jpg,png,gif', // 2MB, 允许的文件类型
        ];

        try {
            // 验证文件
            validate($validate)->check(['file' => $file]);
// 使用 Filesystem::putFile 上传文件到指定目录
            $rename = Filesystem::disk('public')->putFile('uploads/inject', $file);
            $filePath = '/uploads/inject/' . $rename;
            return returnJson(200, '上传成功', (array)$filePath);
            // 获取磁盘实例
//            $disk = Filesystem::disk('public');
//
//            // 移动文件到指定目录
//            $info = $file->move($disk->getAdapter()->getPathPrefix() . 'uploads/inject');
//
//            if ($info) {
//                // 获取文件路径
//                $filePath = '/uploads/inject/' . $info->getFilename();
//
//                // 处理 project 参数（例如，保存到数据库）
//                $adminId = getUserIdByToken();
//                $data = [
//                    'admin_id' => $adminId,
//                    'project' => $project,
//                    'file_path' => $filePath,
//                    'create_time' => date('Y-m-d H:i:s')
//                ];
//
//                // 假设有一个 Inject 模型来处理 project 和 file_path 的存储
////                $inject = new \app\admin\model\Inject();
////                $result = $inject->save($data);
////
////                if ($result) {
////                    return returnJson(200, '上传成功', ['file_path' => $filePath, 'project' => $project]);
////                } else {
////                    return returnJson(500, '保存到数据库失败');
////                }
//            } else {
//                // 上传失败
//                return returnJson(500, '上传失败：' . $file->getError());
//            }
        } catch (ValidateException $e) {
            return returnJson(400, '文件验证失败：' . $e->getMessage());
        } catch (Exception $e) {
            return returnJson(400, '上传失败：' . $e->getMessage());
        }
    }

    public function getRank(): Json
    {
        $input = input();
        $rank = new Rank();
        if ($input['deptId'] ?? '' !== null) {
            $data = $rank->where('admin_id', getUserIdByToken())->order('id desc')->where('project_id', $input['deptId'])->select();
            $res = [
                'list' => $data,
                'total' => $data->where('admin_id', getUserIdByToken())->count(),
                "pageSize" => 10,
            ];//分页
            return returnJson(200, '获取成功', $res);
        } else {
            $data = $rank->where('admin_id', getUserIdByToken())->order('id desc')->select();
            $res = [
                'list' => $data,
                'total' => $data->where('admin_id', getUserIdByToken())->count(),
                "pageSize" => 10,
            ];//分页
            return returnJson(200, '获取成功', $res);
        }
    }

    /**
     * 获取商品列表，支持模糊搜索。
     *
     */
    public function getGoodsList(): Json
    {
        $input = input();
        $query = Goods::where('admin_id', getUserIdByToken());
        // 根据传入的 name 参数进行模糊匹配
        if (!empty($input['name'])) {
            $query->where('title', 'like', '%' . $input['name'] . '%');
        }

        // 根据传入的 project_id 参数进行精确匹配
        if (!empty($input['project_id'])) {
            $query->where('project_id', $input['project_id']);
        }

        // 根据传入的 status 参数进行精确匹配
        if (isset($input['status']) && $input['status'] !== '') {
            $query->where('status', $input['status']);
        }

        // 获取分页参数
        $page = isset($input['currentPage']) ? intval($input['currentPage']) : 1;
        $pageSize = isset($input['pageSize']) ? intval($input['pageSize']) : 10;

        // 执行查询并分页
        $data = $query->paginate([
            'list_rows' => $pageSize,
            'page' => $page,
        ]);


        // 构建响应数据
        $res = [
            'list' => $data->items(),
            'total' => $data->total(),
            'pageSize' => $pageSize,
            'currentPage' => $page,
        ];
        return returnJson(200, '获取成功', $res);
    }

    public function saveGoods(): Json
    {
        $input = input();
        $agent = new Goods();
        if (isset($input['id'])) {
            $data = $agent->where('admin_id', getUserIdByToken())->where('id', $input['id'])->find();
            if (!$data) {
                return returnJson(400, '数据不存在');
            }
            $data->save($input);
            return returnJson(200, '修改成功');
        } else {
            $checkData = $agent->where('admin_id', getUserIdByToken())->where('title', $input['title'])->find();
            if ($checkData) {
                return returnJson(400, '商品已存在');
            }
            $res = [
                'title' => $input['title'],
                'price' => $input['price'],
                'describe' => $input['describe'],
                'project_id' => $input['project_id'],
                'admin_id' => getUserIdByToken(),
                'status' => $input['status']??1,
                'type' => $input['type']??1,//1为VIP，2为自定义事件
                'pay_type' => $input['pay_type']??1,//1为积分支付，2为三方接口
            ];
            $agent->save($res);
            return returnJson(200, '添加成功');
        }
    }
}