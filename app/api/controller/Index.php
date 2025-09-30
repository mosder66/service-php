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

class Index
{
    //一个通用获取

    /**
     * 接口入口, 根据code判断接口
     * @param string $code
     * @return Json|array|string
     * @throws DataNotFoundException
     * @throws DbException
     * @throws ModelNotFoundException
     */
    public function index($code): Json|array|string
    {
        $input = input();
        if (!isset($code)) {
            return returnJson(400, '参数错误', []);
        }
        $api = new Apis();
        $apiData = $api->where('code', $code)->find();
        if (empty($apiData)) {
            return returnJson(400, '接口不存在', []);
        }
        //状态判断
        if ($apiData['status'] == 'n') return out($apiData->toArray(), 400, '接口已禁用', []);
        //判断接口的有效期，0时表示不限制
        if ($apiData['time'] != 0) {
            if ($apiData['time'] - time() < 0) {
                return returnJson(400, '接口已过期', []);
            }
        }
        //更新请求次数visit
        $api->where('id', $apiData['id'])->save(['visit' => $apiData['visit'] + 1]);
        //参数处理-》查询项目，然后获取加密类型进行对参数处理
        $project = new Project();
        $projectData = $project->where('id', $apiData['project_id'])->find();
        if (!$projectData) {
            return returnJson(400, '项目不存在', []);
        }

        //参数处理-》对参数进行解密
        if ($projectData['secure_type'] == '2') {
            if (!isset($input['data'])) out($projectData->toArray(), 400, 'data参数为空', []);
            $inp = inp($input['data'], $projectData);
        } elseif ($projectData['secure_type'] == '1') {
            if (!isset($input['data'])) out($projectData->toArray(), 400, 'data参数为空', []);
//            $inp = inp($input['data'], $projectData);
            $inp = compatible($input['data'], $projectData->toArray());
        } else {
            $inp = $input;
        }

        //数据有效性判断
        if ($projectData['data_valid'] != 0) {
            if (!isset($inp['time'])) out($projectData->toArray(), 400, 'time参数为空', []);
            $time = (int)$inp['time'] + (int)$projectData['data_valid'];
            if ($time - time() < 0) {
                return out($projectData->toArray(), 400, '数据有效性已过期', []);
            }
        }

//        //签名验证
//        if ($projectData['sign'] == 'y') {
//            $sign = $inp['sign'] ?? '';
//            if (empty($sign)) {
//                return out($projectData->toArray(), 400, '签名为空', []);
//            }
//            $signData = Arr_sign($inp, $projectData['key']);
//            if ($signData != $sign) {
//                return out($projectData->toArray(), 400, '签名错误', []);
//            }
//        }

        /**
         * 签名校验，此处分为两种签名校验，一种是参数拼接，二种是采用随机字符串校验
         * 1.参数拼接：参数拼接后进行md5加密，然后与sign进行对比，如果一致则通过，否则不通过
         * 2.随机字符串校验：随机字符串与sign进行对比，如果一致则通过，否则不通过
         */
        if ($projectData['sign'] == 'y') {
            $sign = $inp['sign'] ?? '';
            //判断签名类型
            if ($projectData['sign_type'] == '1') {
                //参数拼接校验
                $signData = Arr_sign($inp, $projectData['key']);
                if ($signData != $sign) {
                    return out($projectData->toArray(), 400, '签名错误', []);
                }
            }else{
                $check = $inp['check']??'';
                if (empty($sign) || empty($check)) {
                    return out($projectData->toArray(), 400, '签名为空或校验码为空', []);
                }
                //开始计算值
            }

        }

        //接口处理
        return match ($apiData['path']) {
            //测试接口
            'test' => $this->test($inp, $projectData),
            //公告
            'notice' => $this->getNotice($inp, $projectData),
            //卡密登录
            'cardLogin' => $this->cardLogin($inp, $projectData),
            //卡密登出
            'cardLogout' => $this->cardLogout($inp, $projectData),
            //卡密心跳
            'cardHeartbeat' => $this->cardHeartbeat($inp, $projectData),
            //用户登录
            'userLogin' => $this->userLogin($inp, $projectData),
            //用户注册
            'userRegister' => $this->userRegister($inp, $projectData),
            //用户登出
            'userLogout' => $this->userLogout($inp, $projectData),
            //用户心跳
            'user_heartbeat' => $this->userHeartbeat($inp, $projectData),
            //用户信息
            'userInfo' => $this->userInfo($inp, $projectData),
            //用户修改密码
            'user_pass' => $this->userPass($inp, $projectData),
            //用户签到
            'user_clockin' => $this->userClockin($inp, $projectData),
            //用户QQ登录
            'user_qq_login' => $this->userQQLogin($inp, $projectData),
            //用户QQ绑定
            'user_qq_bind' => $this->userQQBind($inp, $projectData),
            //用户手机号码登录
            'user_phone_login' => $this->userPhoneLogin($inp, $projectData),
            //用户手机号码绑定
            'user_phone_bind' => $this->userPhoneBind($inp, $projectData),
            //用户手机号码解绑
            'user_phone_unbind' => $this->userPhoneUnbind($inp, $projectData),
            //用户名设置
            'user_name' => $this->userSetName($inp, $projectData),
            //用户邮箱登录
            'user_email_login' => $this->userEmailLogin($inp, $projectData),
            //用户邮箱绑定
            'user_email_bind' => $this->userEmailBind($inp, $projectData),
            //用户邮箱解绑
            'user_email_unbind' => $this->userEmailUnbind($inp, $projectData),
            //获取验证码
            'getCode' => $this->getCode($inp, $projectData),
            //卡密充值
            'userRecharge' => $this->userRecharge($inp, $projectData),
            //卡密充值
            'userPic' => $this->userPic($inp, $projectData),
            // 兼容处理
            'compatible' => match (input('api')) {
                'kmlogon', 'cardLogin' => $this->cardLogin($inp, $projectData),
                'notice' => $this->getNotice($inp, $projectData),
                'kmunmachine' => $this->cardLogout($inp, $projectData),
                //卡密登录
                // 其他兼容处理可以继续添加
                default => out($projectData->toArray(), 400, '未找到兼容的 API', input()),
            },
            default => out($projectData->toArray(), 400, '后台配置有误', []),
        };
    }

    /**
     * 获取公告
     * @param $in
     * @param $config
     * @return Json|array|string
     * @throws DataNotFoundException
     * @throws DbException
     * @throws ModelNotFoundException
     */
    function getNotice($in, $config): Json|array|string
    {
        $id = $in['id'] ?? '';
        $projectId = $in['project_id'] ?? $config['id'];
        $notice = new Notice();
        if ($id) {
            // 根据 id 查询公告
            $noticeData = $notice->where('id', $id)
                ->where(['project_id' => $projectId, 'status' => 'y', 'admin_id' => $config['admin_id']])
                ->find();
            if (!$noticeData) {
                return returnJson(400, '公告不存在');
            }
            return out($config->toArray(), 200, '公告获取成功', $noticeData);
        } else {
            // 根据 project_id 查询公告
            $query = $notice->where(['status' => 'y', 'admin_id' => $config['admin_id']]);

            if ($projectId != 0) {
                $query->where('project_id', $projectId);
            }

            $noticeData = $query->select();
            return out($config->toArray(), 200, '公告获取成功', $noticeData->toArray());
        }
    }

    /**
     * 卡密登录
     * @param $in
     * @param $config
     * @return Json|array|string
     * @throws DataNotFoundException
     * @throws DbException
     * @throws ModelNotFoundException
     */
    function cardLogin($in, $config): Json|array|string
    {
//        return json($in);
        $cards = $in['card'] ?? '';
        $mac = $in['mac'] ?? '';
        if (empty($cards) && empty($mac)) {
            return out($config->toArray(), 400, '参数错误', $in);
        }
        $card = new Card();
        $logs = new Logs();
        $cardData = $card->where(['card' => $cards, 'project_id' => $config['id']])->find();
        if (!$cardData) {
            return out($config->toArray(), 400, '卡号不存在', [], $config->toArray());
        }
        if ($cardData['status'] == 'y') {
            return out($config->toArray(), 400, '卡号已禁用', [], $config->toArray());
        }
        //查询当前卡的登录设备得总数
        $log = $logs->where('account', $cards)->count();
        //查询最新得相同设备
        $currentMac = $logs->where('account', $cards)->where('mac', $mac)->order('id desc')->find();

        if (empty($currentMac)) {
            //不是新设备,判断是否超出登录设备上限
            if ($config['card_num'] != "0" && $log >= $config['card_num']) {
                //已经登录设备已经上限，判断最早一条设备得活跃时间是否超出顶号时间
                $last = $logs->where('account', $cards)->order('id asc')->find();
                $last_time = $last['active'] + $config['replace'];
                if ($config['replace'] != "0" && $last_time > time()) {
                    return out($config->toArray(), 400, '顶号时间未到');
                }
            }
        }
//        if ($cardData['start_time'] != null) {
//            if ($cardData['end_time'] < time()) {
//                return out($config->toArray(), 400, '卡密已过期');
//            }
//            //计算卡密面值时间，单位为天得到时间戳
//            $end_time = $cardData['value'] * 86400;
//            $cardData->end_time = time() + $end_time;
//            $cardData->start_time = time();
//            $cardData->save();
//
//        }
        if (is_null($cardData['start_time'])) {
            // 计算卡密面值时间，单位为天得到时间戳
            $end_time = $cardData['value'] * 86400;
            $cardData->end_time = time() + $end_time;
            $cardData->start_time = time();
            $cardData->save();
        } elseif ($cardData['end_time'] < time()) {
            return out($config->toArray(), 400, '卡密已过期');
        }
        $token = generateRandomString(32);
        //判断是否存在设备，如果不存在开启登录设备记录,如果存在就更新心跳
        if ($currentMac === null) {
            $logs->save([
                'account' => $cardData['card'],
                'mac' => $mac,
                'project_id' => $cardData['project_id'],
                'admin_id' => $cardData['admin_id'],
                'ip' => request()->ip(),
                'status' => 'y',
                'type' => 'card',
                'active' => time(),
                'token' => $token,
            ]);
            $info = [
                'card' => $cardData['card'],
                'end_time' => $cardData['end_time'],
                'mac_token' => $token
            ];
            return out($config->toArray(), 200, '登录成功', $info);
        } else {
            $logs->where('id', $currentMac['id'])->update([
                'active' => time()
            ]);
        }
        $info = [
            'card' => $cardData['card'],
            'end_time' => $cardData['end_time'],
            'mac_token' => $currentMac['token']
        ];
        return out($config->toArray(), 200, '登录成功', $info);
    }

    /**
     * 卡密退出
     * @param $in
     * @param $config
     * @return array|string
     * @throws DataNotFoundException
     * @throws DbException
     * @throws ModelNotFoundException
     */
    private function cardLogout($in, $config): array|string
    {
        $card = new Card();
        $logs = new Logs();
        $cardData = $card->where(['card' => $in['card'], 'project_id' => $config['id']])->find();
        if (!$cardData) {
            return out($config->toArray(), 400, '卡号不存在');
        }
        if ($cardData['status'] == 'n') {
            return out($config->toArray(), 400, '卡号已禁用');
        }
        $logs->where(['account' => $cardData['card'], 'mac' => $in['mac']])->update([
            'status' => 'n',
            'active' => time()
        ]);
        return out($config->toArray(), 200, '退出成功');
    }

    /**
     * 卡密心跳
     * @param $in
     * @param $config
     * @return array|string|Json
     * @throws DataNotFoundException
     * @throws DbException
     * @throws ModelNotFoundException
     */
    function cardHeartbeat($in, $config): Json|array|string
    {
        $card = new Card();
        $logs = new Logs();
        $cardData = $card->where(['card' => $in['card'], 'project_id' => $config['id']])->find();
        if (!$cardData) {
            return out($config->toArray(), 400, '卡号不存在');
        }
        if ($cardData['status'] == 'y') {
            return out($config->toArray(), 400, '卡号已禁用');
        }
        if ($cardData['start_time'] == null) {
            return out($config->toArray(), 400, '卡密未激活');
        }
        if ($cardData['end_time'] < time()) {
            return out($config->toArray(), 400, '卡密已过期');
        }
        if ($cardData['status'] == 'n') {
            return out($config->toArray(), 400, '卡号已禁用');
        }
        $logs->where(['account' => $cardData['card'], 'mac' => $in['mac']])->update([
            'active' => time()
        ]);
        return out($config->toArray(), 200, '心跳成功');
    }

    /**
     * 用户登录
     * @param $in
     * @param $config
     * @return array|string|Json
     * @throws DataNotFoundException
     * @throws DbException
     * @throws ModelNotFoundException
     */
    function userLogin($in, $config): Json|array|string
    {
        try {
            validate(Param::class)->scene('userLogin')->check([
                'username' => $in['username'] ?? null,
                'password' => $in['password'] ?? null,
                'mac' => $in['mac'] ?? null
            ]);
        } catch (ValidateException $e) {
            return out($config->toArray(), 400, $e->getMessage());
        }
        if (empty($in['username']) || empty($in['password']) || empty($in['mac'])) return out($config->toArray(), -200);
        $user = new User();
        $logs = new Logs();
        $userData = $user->where(['username' => $in['username'], 'project_id' => $config['id'], 'admin_id' => $config['admin_id']])->find();
        if (!$userData) {
            return out($config->toArray(), 400, '用户名不存在');
        }
        if ($userData['status'] == 'n') {
            return out($config->toArray(), 400, '用户已禁用');
        }
        if ($userData['password'] != $in['password']) {
            return out($config->toArray(), 400, '密码错误');
        }
        //判断是否是vip
        if ($userData['vip_time'] !== null) {
            //判断是否过期
            if ($userData['vip_time'] < time()) {
                //判断过期后是否可登录
                if ($config['user_status'] == '0') {
                    return out($config->toArray(), 400, '用户已过期');
                }
            }
        }

        //查询登录设备总数
        $log = $logs->where('account', $userData['username'])->count();
        //查询最新得相同设备
        $currentMac = $logs->where('account', $userData['username'])->where('mac', $in['mac'])->order('id desc')->find();

        // 检查是否为首次登录（没有任何登录记录）
        $hasLoginRecords = $logs->where('account', $userData['username'])->count() > 0;

        // 如果是首次登录且用户表中没有token，则生成并保存token
        if (!$hasLoginRecords && (empty($userData['token']) || $userData['token'] === '')) {
            $userToken = generateRandomString(32);
            $userData->save(['token' => $userToken]);
            // 重新获取用户数据以确保token已更新
            $userData = $user->where(['username' => $in['username'], 'project_id' => $config['id'], 'admin_id' => $config['admin_id']])->find();
        } else if (empty($userData['token']) || $userData['token'] === '') {
            // 如果用户数据中没有token（异常情况），也生成一个
            $userToken = generateRandomString(32);
            $userData->save(['token' => $userToken]);
            $userData = $user->where(['username' => $in['username'], 'project_id' => $config['id'], 'admin_id' => $config['admin_id']])->find();
        }

        if (empty($currentMac)) {
            //不是新设备,判断是否超出登录设备上限
            if ($config['user_num'] != "0" && $log >= $config['user_num']) {
                //已经登录设备已经上限，判断最早一条设备得活跃时间是否超出顶号时间
                $last = $logs->where('account', $userData['username'])->order('id asc')->find();
                $last_time = $last['active'] + $config['replace'];
                if ($config['replace'] != "0" && $last_time > time()) {
                    return out($config->toArray(), 400, '顶号时间未到');
                }
            }
        }
        $token = generateRandomString(16);
        //判断是否存在设备，如果不存在开启登录设备记录,如果存在就更新心跳
        if ($currentMac === null) {
            $logs->save([
                'account' => $userData['username'],
                'mac' => $in['mac'],
                'project_id' => $userData['project_id'],
                'admin_id' => $userData['admin_id'],
                'ip' => request()->ip(),
                'status' => 'y',
                'type' => 'user',
                'active' => time(),
                'token' => $token
            ]);
            $info = [
                'username' => $userData['username'],
                'vip_time' => $userData['vip_time'],
                'nickname' => $userData['nickname'],
                'token' => $userData['token'], // 使用用户表中的token
                'mac_token' => $token
            ];
        } else {
            $logs->where('id', $currentMac['id'])->update(['active' => time()]);
            $info = [
                'username' => $userData['username'],
                'vip_time' => $userData['vip_time'],
                'nickname' => $userData['nickname'],
                'token' => $userData['token'], // 使用用户表中的token
                'mac_token' => $currentMac['token']
            ];
        }
        return out($config->toArray(), 200, '登录成功', $info);
    }

    private function userRegister(mixed $inp, mixed $projectData): array|string
    {
        $user = new User();
        $logs = new Logs();
        $userData = $user->where(['username' => $inp['username'], 'project_id' => $projectData['id'], 'admin_id' => $projectData['admin_id']])->find();
        if ($userData) {
            return out($projectData->toArray(), 400, '用户名已存在');
        }
        $user->save([
            'username' => $inp['username'],
            'password' => $inp['password'],
            'project_id' => $projectData['id'],
            'admin_id' => $projectData['admin_id'],
            'status' => '1',
            'nickname' => $inp['nickname'] ?? $inp['username'],
            'reg_ip' => request()->ip(),
            'sex' => $inp['sex'] ?? '',
            'phone' => $inp['phone'] ?? '',
            'token' => generateRandomString(16),
            'pic' => ''
        ]);
        return out($projectData->toArray(), 200, '注册成功');
    }

    private function userLogout(mixed $inp, mixed $projectData): array|string
    {
        $logs = new Logs();
        $user = $logs->where(['account' => $inp['username'], 'mac' => $inp['mac']])->find();
        if (!$user) {
            return out($projectData->toArray(), 400, '用户不存在');
        }
        $user->delete();
        return out($projectData->toArray(), 200, '注销成功');
    }

    private function userHeartbeat(mixed $inp, mixed $projectData): array|string
    {
        $logs = new Logs();
        $user = $logs->where(['account' => $inp['username'], 'mac' => $inp['mac']])->find();
        if (!$user) {
            return out($projectData->toArray(), 400, '用户不存在');
        }
        // 修复：添加正确的更新条件，通过ID更新记录
        $logs->where('id', $user['id'])->update(['active' => time()]);
        return out($projectData->toArray(), 200, '心跳成功');
    }

    private function userInfo(mixed $inp, mixed $projectData): array|string
    {
        $user = new User();
        $userData = $user->where(['username' => $inp['username'], 'token' => $inp['token'], 'project_id' => $projectData['id'], 'admin_id' => $projectData['admin_id']])->find();
        if (!$userData) {
            return out($projectData->toArray(), 400, '用户不存在');
        }
        // 组装安全的用户信息数组，排除敏感字段
        $safeUserData = [
            'id' => $userData['id'],
            'username' => $userData['username'],
            'nickname' => $userData['nickname'],
            'email' => $userData['email'],
            'phone' => $userData['phone'],
            'pic' => $userData['pic'],
            'sex' => $userData['sex'],
            'vip_time' => $userData['vip_time'],
            'grow' => $userData['grow'],
            'coin' => $userData['coin'],
            'token' => $userData['token'],
            'reg_ip' => $userData['reg_ip'],
            'last_login' => $userData['last_login'],
            'status' => $userData['status'],
            'create_time' => $userData['create_time'],
            'update_time' => $userData['update_time'],
            'openid' => $userData['openid'],
            'project_id' => $userData['project_id']
        ];

        return out($projectData->toArray(), 200, '查询成功', $safeUserData);
    }

    private function userPass(mixed $inp, mixed $projectData): array|string
    {
        $user = new User();
        $userData = $user->where(['username' => $inp['username'], 'token' => $inp['token'], 'project_id' => $projectData['id'], 'admin_id' => $projectData['admin_id']])->find();
        if (!$userData) {
            return out($projectData->toArray(), 400, '用户不存在');
        }

        $token = generateRandomString(32);
        // 修复：将两个数组参数合并为一个数组参数
        $user->where(['id' => $userData['id']])->update([
            'password' => $inp['password'],
            'token' => $token
        ]);
        return out($projectData->toArray(), 200, '修改成功');
    }

    private function userClockin(mixed $inp, mixed $projectData): array|string
    {
        $user = new User();
        $userData = $user->where(['username' => $inp['username'], 'token' => $inp['token'], 'project_id' => $projectData['id'], 'admin_id' => $projectData['admin_id']])->find();
        if (!$userData) {
            return out($projectData->toArray(), 400, '用户不存在');
        }
        $today = date('Y-m-d');

        // 查询当天是否有签到记录
        $clocking = new Clockin();
        $record = $clocking->where('user_id', $userData['id'])
            ->where('user_type', '2')// 用户类型为2，即普通用户
            ->whereTime('create_time', '>=', $today)
            ->find();

        if ($record) {
            return out($projectData->toArray(), 400, '今天已经签到过了');
        } else {
            // 创建新的签到记录
            $newRecord = [
                'user_id' => $userData['id'],
                'ip' => request()->ip(),
                'reward_type' => '2',
                'value' => $projectData['clockin_value'],
                'user_type' => '2',
            ];
            //更新用户信息 - 修复：添加正确的更新条件
            if ($projectData['clockin_type'] == '0') {
                $user->where(['id' => $userData['id']])->update(['vip_time' => $userData['vip_time'] + $projectData['clockin_value'] * 3600]);
            } elseif ($projectData['clockin_type'] == '1') {
                $user->where(['id' => $userData['id']])->update(['vip_time' => $userData['grow'] + $projectData['clockin_value']]);
            } else {
                $user->where(['id' => $userData['id']])->update(['vip_time' => $userData['coin'] + $projectData['clockin_value']]);
            }
            $clocking->save($newRecord);
            return out($projectData->toArray(), 200, '签到成功');
        }
    }

    private function userQQLogin(mixed $inp, mixed $projectData): array|string
    {
        $openid = $inp['openid'] ?? out($projectData->toArray(), 400, 'openid不存在');
        $access_token = $inp['access_token'] ?? out($projectData->toArray(), 400, 'access_token不存在');
        $qqAppId = $projectData['qq_app_id'] ?? out($projectData->toArray(), 400, 'qq_app_id不存在');
        $mac = $inp['mac'] ?? out($projectData->toArray(), 400, 'mac不存在');
        //获取QQ互联信息
        $get_data = ['access_token' => $access_token, 'openid' => $openid, 'oauth_consumer_key' => $qqAppId, 'format' => 'json'];
        $qq_data = sendHttpRequestWithCurl('https://graph.qq.com/user/get_user_info', 'GET', $get_data);
        if ($qq_data['status'] != 200) {
            return out($projectData->toArray(), 400, 'QQ登录失败');
        }
        $json_qq = json_decode($qq_data['data'], true);
        $logs = new Logs();
        $user = new User();
        $userData = $user->where(['openid' => $openid, 'project_id' => $projectData['id'], 'admin_id' => $projectData['admin_id']])->find();
        $userInfo = $userData;
        if (empty($userData)) {
            //没有找到绑定的直接视为注册
            $data = [
                'token' => generateRandomString(32),
                'reg_ip' => request()->ip(),
                'nickname' => $json_qq['nickname']
            ];
            $userData = $user->save($data);
            $logs->save(['user_id' => $userInfo['id'], 'type' => '1', 'value' => 'QQ登录[注册]']);
            return out($projectData->toArray(), 200, 'QQ登录成功', ['token' => $data['token']]);
        }
        //已经存在有绑定的账号，接下来判断登录的设备是否超出限制。
        return out($projectData->toArray(), 200, 'QQ登录成功', ['token' => $userData['token']]);
    }

    private function userQQBind(mixed $inp, mixed $projectData): array|string
    {

        $openid = $inp['openid'] ?? out($projectData->toArray(), 400, 'openid不存在');
        $access_token = $inp['access_token'] ?? out($projectData->toArray(), 400, 'access_token不存在');
        $qqAppId = $projectData['qq_app_id'] ?? out($projectData->toArray(), 400, 'qq_app_id不存在');
        //获取QQ互联信息
        $get_data = ['access_token' => $access_token, 'openid' => $openid, 'oauth_consumer_key' => $qqAppId, 'format' => 'json'];
        try {
            $qq_data = sendHttpRequestWithCurl('https://graph.qq.com/user/get_user_info', 'GET', $get_data);
        } catch (Exception $e) {
            return out($projectData->toArray(), 400, $e->getMessage());
        }
        if ($qq_data['status'] != 200) {
            return out($projectData->toArray(), 400, 'QQ登录失败');
        }
        $json_qq = json_decode($qq_data['data'], true);
        if (isset($json_qq['errcode'])) return out($projectData->toArray(), 400, 'QQ登录失败');
        $user = new User();
        $userData = $user->where(['openid' => $openid, 'project_id' => $projectData['id'], 'admin_id' => $projectData['admin_id']])->find();
        if (!empty($userData)) {
            return out($projectData->toArray(), 400, '该QQ已绑定其他账号');
        }
        $userData = $user->where(['username' => $inp['username'], 'token' => $inp['token'], 'project_id' => $projectData['id'], 'admin_id' => $projectData['admin_id']])->find();
        if (empty($userData)) {
            return out($projectData->toArray(), 400, '用户不存在');
        } else {
            $userData->update(['openid' => $openid]);
            return out($projectData->toArray(), 200, 'QQ绑定成功');
        }
    }

    private function userPhoneLogin(mixed $inp, mixed $projectData): array|string
    {
        $user = new User();
        $userData = $user->where(['phone' => $inp['phone'], 'password' => $inp['password'], 'project_id' => $projectData['id'], 'admin_id' => $projectData['admin_id']])->find();
        if (!$userData) {
            return out($projectData->toArray(), 400, '用户不存在');
        }
        return out($projectData->toArray(), 200, '登录成功', ['token' => $userData['token']]);
    }

    private function userPhoneBind(mixed $inp, mixed $projectData): array|string
    {
        $user = new User();
        $userData = $user->where(['phone' => $inp['phone'], 'token' => $inp['user_token'], 'project_id' => $projectData['id'], 'admin_id' => $projectData['admin_id']])->find();
        if (!$userData) {
            return out($projectData->toArray(), 400, '用户不存在');
        } else {
            $userData->update(['phone' => $inp['phone']]);
            return out($projectData->toArray(), 200, '绑定成功');
        }
    }

    private function userPhoneUnbind(mixed $inp, mixed $projectData): array|string
    {
        $user = new User();
        $userData = $user->where(['phone' => $inp['phone'], 'token' => $inp['user_token'], 'project_id' => $projectData['id'], 'admin_id' => $projectData['admin_id']])->find();
        if (!$userData) {
            return out($projectData->toArray(), 400, '用户不存在');
        } else {
            $userData->update(['phone' => '']);
            return out($projectData->toArray(), 200, '解绑成功');
        }
    }

    private function userSetName(mixed $inp, mixed $projectData): array|string
    {
        $user = new User();
        $userData = $user->where(['token' => $inp['token'], 'project_id' => $projectData['id'], 'admin_id' => $projectData['admin_id']])->where('username' == null)->find();
        if (!$userData) {
            return out($projectData->toArray(), 400, '用户不存在');
        } else {
            $userData->update(['username' => $inp['username']]);
            return out($projectData->toArray(), 200, '设置成功');
        }
    }

    private function userEmailLogin(mixed $inp, mixed $projectData): array|string
    {
        $user = new User();
        $userData = $user->where(['email' => $inp['email'], 'password' => $inp['password'], 'project_id' => $projectData['id'], 'admin_id' => $projectData['admin_id']])->find();
        if (!$userData) {
            return out($projectData->toArray(), 400, '用户不存在');
        }
        return out($projectData->toArray(), 200, '登录成功', ['token' => $userData['token']]);
    }

    private function userEmailBind(mixed $inp, mixed $projectData): array|string
    {
        $user = new User();
        $userData = $user->where(['email' => $inp['email'], 'token' => $inp['user_token'], 'project_id' => $projectData['id'], 'admin_id' => $projectData['admin_id']])->find();
        if (!$userData) {
            return out($projectData->toArray(), 400, '用户不存在');
        } else {
            $userData->update(['email' => $inp['email']]);
            return out($projectData->toArray(), 200, '绑定成功');
        }
    }

    private function userEmailUnbind(mixed $inp, mixed $projectData): array|string
    {
        $user = new User();
        $userData = $user->where(['email' => $inp['email'], 'token' => $inp['user_token'], 'project_id' => $projectData['id'], 'admin_id' => $projectData['admin_id']])->find();
        if (!$userData) {
            return out($projectData->toArray(), 400, '用户不存在');
        } else {
            $userData->update(['email' => '']);
            return out($projectData->toArray(), 200, '解绑成功');
        }
    }

    /**
     * 获取验证码,类型0为注册，1为登录，2为修改密码，3自定义事件
     * @param mixed $inp
     * @param mixed $projectData
     * @return array|string
     * @throws DataNotFoundException
     * @throws DbException
     * @throws ModelNotFoundException
     */
    private function getCode(mixed $inp, mixed $projectData): array|string
    {
        $type = $inp['type'] ?? '';
        $receive = $inp['receive'] ?? '';
        if (empty($receive) && empty($type)) {
            return out($projectData->toArray(), 400, '参数错误', $inp);
        }
        $verify = new VerifyCode();
        $verifyData = $verify->where(['receive' => $receive, 'type' => $type, 'project_id' => $projectData['id'], 'admin_id' => $projectData['admin_id']])->order('id desc')->find();
        //判断是否存在
        if ($verifyData && $verifyData['status'] == '0') {
            if (time() - $verifyData['create_time'] < 60) {
                return out($projectData->toArray(), 400, '验证码已发送，请稍后再试');
            }
        }
        $code = generateRandomString(6);
        $send = sendToMail($projectData->toArray(), $receive, $projectData['name'] . '-验证码', '您的验证码为：' . $code . '，验证码有效期为三分钟请谨慎使用。');
        if (!$send) {
            return out($projectData->toArray(), 400, '发送失败');
        }
        $data = [
            'code' => $code,
            'type' => $type,
            'status' => '0',
            'receive' => $receive,
            'project_id' => $projectData['id'],
            'admin_id' => $projectData['admin_id']
        ];
        $verify->save($data);
        return out($projectData->toArray(), 200, '发送成功', ['code' => $code]);
    }

    private function userRecharge(mixed $inp, mixed $projectData): array|string
    {
        $user = new User();
        $userData = $user->where(['username' => $inp['username'], 'token' => $inp['token'], 'project_id' => $projectData['id'], 'admin_id' => $projectData['admin_id']])->find();
        if (!$userData) {
            return out($projectData->toArray(), 400, '用户不存在');
        }
        $card = new Card();
        $cardData = $card->where(['card' => $inp['card'], 'type' => '3', 'project_id' => $projectData['id'], 'admin_id' => $projectData['admin_id']])->find();
        if (!$cardData) {
            return out($projectData->toArray(), 400, '卡密不存在');
        }
        if ($cardData['start_time'] != null) {
            return out($projectData->toArray(), 400, '卡密已使用');
        }
        //计算充值VIP时长
        $vip_time = $cardData['value'] * 86400 + $userData['vip_time'];

        $userData->update(['vip_time' => $vip_time]);
        // 更新卡密状态
        $cardData->update(['start_time' => time(), 'end_time' => time() + $vip_time]);
        return out($projectData->toArray(), 200, '充值成功');
    }

    private function userPic(mixed $inp, mixed $projectData): array|string
    {
        $user = new User();
        $userData = $user->where(['username' => $inp['username'], 'token' => $inp['token'], 'project_id' => $projectData['id'], 'admin_id' => $projectData['admin_id']])->find();
        if (!$userData) {
            return out($projectData->toArray(), 400, '用户不存在');
        }
        $userData->update(['pic' => $inp['pic']]);
        return out($projectData->toArray(), 200, '修改成功');
    }

    private function test(mixed $inp, mixed $projectData)
    {
        $res = $inp;
        return out($projectData->toArray(), 200, '测试成功', $res);
    }



    public function executeCloudFunction(): Json
    {
        $input = input();
        $code = $input['code'] ?? '';
        $params = $input['params'] ?? [];

        // 确保代码和参数是有效的
        if (empty($code) || !is_array($params)) {
            return returnJson(400, '无效的输入');
        }

        // 发送POST请求到Node.js服务器
        $url = config('web.node_url').'execute-js';
        $data = [
            'code' => $code,
            'params' => $params
        ];

        $options = [
            'http' => [
                'header'  => "Content-type: application/json\r\n",
                'method'  => 'POST',
                'content' => json_encode($data),
            ],
        ];

        $context  = stream_context_create($options);
        $result = file_get_contents($url, false, $context);

        if ($result === FALSE) {
            return returnJson(500, '执行失败');
        }

        return returnJson(200, '执行成功', json_decode($result, true));
    }
    //兼容接口--------------------------
}
