<?php

namespace app\sdk\controller;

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

class Api
{
    /**
     * 测试接口
     * @return Json|array|string
     */
    public function test()
    {
        $input = input();
        $config = $this->getDefaultProjectConfig();
        if ($config instanceof Json) {
            return $config;
        }
        return out($config->toArray(), 200, '测试成功', $input);
    }

    /**
     * 获取公告
     * @return Json|array|string
     * @throws DataNotFoundException
     * @throws DbException
     * @throws ModelNotFoundException
     */
    public function getNotice()
    {
        $input = input();
        $config = $this->getDefaultProjectConfig();
        if ($config instanceof Json) {
            return $config;
        }

        $id = $input['id'] ?? '';
        $projectId = $input['project_id'] ?? $config['id'];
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
     * @return Json|array|string
     * @throws DataNotFoundException
     * @throws DbException
     * @throws ModelNotFoundException
     */
    public function cardLogin()
    {
        $input = input();
        $config = $this->getDefaultProjectConfig();
        if ($config instanceof Json) {
            return $config;
        }
        $cards = $input['card'] ?? '';
        $mac = $input['mac'] ?? '';
        if (empty($cards) && empty($mac)) {
            return out($config->toArray(), 400, '参数错误', $input);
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
     * @return array|string
     * @throws DataNotFoundException
     * @throws DbException
     * @throws ModelNotFoundException
     */
    public function cardLogout()
    {
        $input = input();
        $config = $this->getDefaultProjectConfig();
        if ($config instanceof Json) {
            return $config;
        }

        $card = new Card();
        $logs = new Logs();
        $cardData = $card->where(['card' => $input['card'], 'project_id' => $config['id']])->find();
        if (!$cardData) {
            return out($config->toArray(), 400, '卡号不存在');
        }
        if ($cardData['status'] == 'n') {
            return out($config->toArray(), 400, '卡号已禁用');
        }
        $logs->where(['account' => $cardData['card'], 'mac' => $input['mac']])->update([
            'status' => 'n',
            'active' => time()
        ]);
        return out($config->toArray(), 200, '退出成功');
    }

    /**
     * 卡密心跳
     * @return array|string|Json
     * @throws DataNotFoundException
     * @throws DbException
     * @throws ModelNotFoundException
     */
    public function cardHeartbeat()
    {
        $input = input();
        $config = $this->getDefaultProjectConfig();
        if ($config instanceof Json) {
            return $config;
        }

        $card = new Card();
        $logs = new Logs();
        $cardData = $card->where(['card' => $input['card'], 'project_id' => $config['id']])->find();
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
        $logs->where(['account' => $cardData['card'], 'mac' => $input['mac']])->update([
            'active' => time()
        ]);
        return out($config->toArray(), 200, '心跳成功');
    }

    /**
     * 用户登录
     * @return array|string|Json
     * @throws DataNotFoundException
     * @throws DbException
     * @throws ModelNotFoundException
     */
    public function userLogin()
    {
        $input = input();
        $config = $this->getDefaultProjectConfig();
        if ($config instanceof Json) {
            return $config;
        }

        try {
            validate(Param::class)->scene('userLogin')->check([
                'username' => $input['username'] ?? null,
                'password' => $input['password'] ?? null,
                'mac' => $input['mac'] ?? null
            ]);
        } catch (ValidateException $e) {
            return out($config->toArray(), 400, $e->getMessage());
        }
        if (empty($input['username']) || empty($input['password']) || empty($input['mac'])) return out($config->toArray(), -200);
        $user = new User();
        $logs = new Logs();
        $userData = $user->where(['username' => $input['username'], 'project_id' => $config['id'], 'admin_id' => $config['admin_id']])->find();
        if (!$userData) {
            return out($config->toArray(), 400, '用户名不存在');
        }
        if ($userData['status'] == 'n') {
            return out($config->toArray(), 400, '用户已禁用');
        }
        if ($userData['password'] != $input['password']) {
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
        $currentMac = $logs->where('account', $userData['username'])->where('mac', $input['mac'])->order('id desc')->find();

        // 检查是否为首次登录（没有任何登录记录）
        $hasLoginRecords = $logs->where('account', $userData['username'])->count() > 0;

        // 如果是首次登录且用户表中没有token，则生成并保存token
        if (!$hasLoginRecords && (empty($userData['token']) || $userData['token'] === '')) {
            $userToken = generateRandomString(32);
            $userData->save(['token' => $userToken]);
            // 重新获取用户数据以确保token已更新
            $userData = $user->where(['username' => $input['username'], 'project_id' => $config['id'], 'admin_id' => $config['admin_id']])->find();
        } else if (empty($userData['token']) || $userData['token'] === '') {
            // 如果用户数据中没有token（异常情况），也生成一个
            $userToken = generateRandomString(32);
            $userData->save(['token' => $userToken]);
            $userData = $user->where(['username' => $input['username'], 'project_id' => $config['id'], 'admin_id' => $config['admin_id']])->find();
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
                'mac' => $input['mac'],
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

    /**
     * 用户注册
     * @return array|string
     */
    public function userRegister()
    {
        $input = input();
        $config = $this->getDefaultProjectConfig();
        if ($config instanceof Json) {
            return $config;
        }

        $user = new User();
        $logs = new Logs();
        $userData = $user->where(['username' => $input['username'], 'project_id' => $config['id'], 'admin_id' => $config['admin_id']])->find();
        if ($userData) {
            return out($config->toArray(), 400, '用户名已存在');
        }
        $user->save([
            'username' => $input['username'],
            'password' => $input['password'],
            'project_id' => $config['id'],
            'admin_id' => $config['admin_id'],
            'status' => '1',
            'nickname' => $input['nickname'] ?? $input['username'],
            'reg_ip' => request()->ip(),
            'sex' => $input['sex'] ?? '',
            'phone' => $input['phone'] ?? '',
            'token' => generateRandomString(16),
            'pic' => ''
        ]);
        return out($config->toArray(), 200, '注册成功');
    }

    /**
     * 用户登出
     * @return array|string
     */
    public function userLogout()
    {
        $input = input();
        $config = $this->getDefaultProjectConfig();
        if ($config instanceof Json) {
            return $config;
        }

        $logs = new Logs();
        $user = $logs->where(['account' => $input['username'], 'mac' => $input['mac']])->find();
        if (!$user) {
            return out($config->toArray(), 400, '用户不存在');
        }
        $user->delete();
        return out($config->toArray(), 200, '注销成功');
    }

    /**
     * 用户心跳
     * @return array|string
     */
    public function userHeartbeat()
    {
        $input = input();
        $config = $this->getDefaultProjectConfig();
        if ($config instanceof Json) {
            return $config;
        }

        $logs = new Logs();
        $user = $logs->where(['account' => $input['username'], 'mac' => $input['mac']])->find();
        if (!$user) {
            return out($config->toArray(), 400, '用户不存在');
        }
        // 修复：添加正确的更新条件，通过ID更新记录
        $logs->where('id', $user['id'])->update(['active' => time()]);
        return out($config->toArray(), 200, '心跳成功');
    }

    /**
     * 用户信息
     * @return array|string
     */
    public function userInfo()
    {
        $input = input();
        $config = $this->getDefaultProjectConfig();
        if ($config instanceof Json) {
            return $config;
        }

        $user = new User();
        $userData = $user->where(['username' => $input['username'], 'token' => $input['token'], 'project_id' => $config['id'], 'admin_id' => $config['admin_id']])->find();
        if (!$userData) {
            return out($config->toArray(), 400, '用户不存在');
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

        return out($config->toArray(), 200, '查询成功', $safeUserData);
    }

    /**
     * 用户修改密码
     * @return array|string
     */
    public function userPass()
    {
        $input = input();
        $config = $this->getDefaultProjectConfig();
        if ($config instanceof Json) {
            return $config;
        }

        $user = new User();
        $userData = $user->where(['username' => $input['username'], 'token' => $input['token'], 'project_id' => $config['id'], 'admin_id' => $config['admin_id']])->find();
        if (!$userData) {
            return out($config->toArray(), 400, '用户不存在');
        }

        $token = generateRandomString(32);
        // 修复：将两个数组参数合并为一个数组参数
        $user->where(['id' => $userData['id']])->update([
            'password' => $input['password'],
            'token' => $token
        ]);
        return out($config->toArray(), 200, '修改成功');
    }

    /**
     * 用户签到
     * @return array|string
     */
    public function userClockin()
    {
        $input = input();
        $config = $this->getDefaultProjectConfig();
        if ($config instanceof Json) {
            return $config;
        }

        $user = new User();
        $userData = $user->where(['username' => $input['username'], 'token' => $input['token'], 'project_id' => $config['id'], 'admin_id' => $config['admin_id']])->find();
        if (!$userData) {
            return out($config->toArray(), 400, '用户不存在');
        }
        $today = date('Y-m-d');

        // 查询当天是否有签到记录
        $clocking = new Clockin();
        $record = $clocking->where('user_id', $userData['id'])
            ->where('user_type', '2')// 用户类型为2，即普通用户
            ->whereTime('create_time', '>=', $today)
            ->find();

        if ($record) {
            return out($config->toArray(), 400, '今天已经签到过了');
        } else {
            // 创建新的签到记录
            $newRecord = [
                'user_id' => $userData['id'],
                'ip' => request()->ip(),
                'reward_type' => '2',
                'value' => $config['clockin_value'],
                'user_type' => '2',
            ];
            //更新用户信息 - 修复：添加正确的更新条件
            if ($config['clockin_type'] == '0') {
                $user->where(['id' => $userData['id']])->update(['vip_time' => $userData['vip_time'] + $config['clockin_value'] * 3600]);
            } elseif ($config['clockin_type'] == '1') {
                $user->where(['id' => $userData['id']])->update(['vip_time' => $userData['grow'] + $config['clockin_value']]);
            } else {
                $user->where(['id' => $userData['id']])->update(['vip_time' => $userData['coin'] + $config['clockin_value']]);
            }
            $clocking->save($newRecord);
            return out($config->toArray(), 200, '签到成功');
        }
    }

    /**
     * 用户QQ登录
     * @return array|string
     */
    public function userQQLogin()
    {
        $input = input();
        $config = $this->getDefaultProjectConfig();
        if ($config instanceof Json) {
            return $config;
        }

        $openid = $input['openid'] ?? out($config->toArray(), 400, 'openid不存在');
        $access_token = $input['access_token'] ?? out($config->toArray(), 400, 'access_token不存在');
        $qqAppId = $config['qq_app_id'] ?? out($config->toArray(), 400, 'qq_app_id不存在');
        $mac = $input['mac'] ?? out($config->toArray(), 400, 'mac不存在');
        //获取QQ互联信息
        $get_data = ['access_token' => $access_token, 'openid' => $openid, 'oauth_consumer_key' => $qqAppId, 'format' => 'json'];
        $qq_data = sendHttpRequestWithCurl('https://graph.qq.com/user/get_user_info', 'GET', $get_data);
        if ($qq_data['status'] != 200) {
            return out($config->toArray(), 400, 'QQ登录失败');
        }
        $json_qq = json_decode($qq_data['data'], true);
        $logs = new Logs();
        $user = new User();
        $userData = $user->where(['openid' => $openid, 'project_id' => $config['id'], 'admin_id' => $config['admin_id']])->find();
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
            return out($config->toArray(), 200, 'QQ登录成功', ['token' => $data['token']]);
        }
        //已经存在有绑定的账号，接下来判断登录的设备是否超出限制。
        return out($config->toArray(), 200, 'QQ登录成功', ['token' => $userData['token']]);
    }

    /**
     * 用户QQ绑定
     * @return array|string
     */
    public function userQQBind()
    {
        $input = input();
        $config = $this->getDefaultProjectConfig();
        if ($config instanceof Json) {
            return $config;
        }

        $openid = $input['openid'] ?? out($config->toArray(), 400, 'openid不存在');
        $access_token = $input['access_token'] ?? out($config->toArray(), 400, 'access_token不存在');
        $qqAppId = $config['qq_app_id'] ?? out($config->toArray(), 400, 'qq_app_id不存在');
        //获取QQ互联信息
        $get_data = ['access_token' => $access_token, 'openid' => $openid, 'oauth_consumer_key' => $qqAppId, 'format' => 'json'];
        try {
            $qq_data = sendHttpRequestWithCurl('https://graph.qq.com/user/get_user_info', 'GET', $get_data);
        } catch (Exception $e) {
            return out($config->toArray(), 400, $e->getMessage());
        }
        if ($qq_data['status'] != 200) {
            return out($config->toArray(), 400, 'QQ登录失败');
        }
        $json_qq = json_decode($qq_data['data'], true);
        if (isset($json_qq['errcode'])) return out($config->toArray(), 400, 'QQ登录失败');
        $user = new User();
        $userData = $user->where(['openid' => $openid, 'project_id' => $config['id'], 'admin_id' => $config['admin_id']])->find();
        if (!empty($userData)) {
            return out($config->toArray(), 400, '该QQ已绑定其他账号');
        }
        $userData = $user->where(['username' => $input['username'], 'token' => $input['token'], 'project_id' => $config['id'], 'admin_id' => $config['admin_id']])->find();
        if (empty($userData)) {
            return out($config->toArray(), 400, '用户不存在');
        } else {
            $userData->update(['openid' => $openid]);
            return out($config->toArray(), 200, 'QQ绑定成功');
        }
    }

    /**
     * 用户手机号码登录
     * @return array|string
     */
    public function userPhoneLogin()
    {
        $input = input();
        $config = $this->getDefaultProjectConfig();
        if ($config instanceof Json) {
            return $config;
        }

        $user = new User();
        $userData = $user->where(['phone' => $input['phone'], 'password' => $input['password'], 'project_id' => $config['id'], 'admin_id' => $config['admin_id']])->find();
        if (!$userData) {
            return out($config->toArray(), 400, '用户不存在');
        }
        return out($config->toArray(), 200, '登录成功', ['token' => $userData['token']]);
    }

    /**
     * 用户手机号码绑定
     * @return array|string
     */
    public function userPhoneBind()
    {
        $input = input();
        $config = $this->getDefaultProjectConfig();
        if ($config instanceof Json) {
            return $config;
        }

        $user = new User();
        $userData = $user->where(['phone' => $input['phone'], 'token' => $input['user_token'], 'project_id' => $config['id'], 'admin_id' => $config['admin_id']])->find();
        if (!$userData) {
            return out($config->toArray(), 400, '用户不存在');
        } else {
            $userData->update(['phone' => $input['phone']]);
            return out($config->toArray(), 200, '绑定成功');
        }
    }

    /**
     * 用户手机号码解绑
     * @return array|string
     */
    public function userPhoneUnbind()
    {
        $input = input();
        $config = $this->getDefaultProjectConfig();
        if ($config instanceof Json) {
            return $config;
        }

        $user = new User();
        $userData = $user->where(['phone' => $input['phone'], 'token' => $input['user_token'], 'project_id' => $config['id'], 'admin_id' => $config['admin_id']])->find();
        if (!$userData) {
            return out($config->toArray(), 400, '用户不存在');
        } else {
            $userData->update(['phone' => '']);
            return out($config->toArray(), 200, '解绑成功');
        }
    }

    /**
     * 用户名设置
     * @return array|string
     */
    public function userSetName()
    {
        $input = input();
        $config = $this->getDefaultProjectConfig();
        if ($config instanceof Json) {
            return $config;
        }

        $user = new User();
        $userData = $user->where(['token' => $input['token'], 'project_id' => $config['id'], 'admin_id' => $config['admin_id']])->where('username' == null)->find();
        if (!$userData) {
            return out($config->toArray(), 400, '用户不存在');
        } else {
            $userData->update(['username' => $input['username']]);
            return out($config->toArray(), 200, '设置成功');
        }
    }

    /**
     * 用户邮箱登录
     * @return array|string
     */
    public function userEmailLogin()
    {
        $input = input();
        $config = $this->getDefaultProjectConfig();
        if ($config instanceof Json) {
            return $config;
        }

        $user = new User();
        $userData = $user->where(['email' => $input['email'], 'password' => $input['password'], 'project_id' => $config['id'], 'admin_id' => $config['admin_id']])->find();
        if (!$userData) {
            return out($config->toArray(), 400, '用户不存在');
        }
        return out($config->toArray(), 200, '登录成功', ['token' => $userData['token']]);
    }

    /**
     * 用户邮箱绑定
     * @return array|string
     */
    public function userEmailBind()
    {
        $input = input();
        $config = $this->getDefaultProjectConfig();
        if ($config instanceof Json) {
            return $config;
        }

        $user = new User();
        $userData = $user->where(['email' => $input['email'], 'token' => $input['user_token'], 'project_id' => $config['id'], 'admin_id' => $config['admin_id']])->find();
        if (!$userData) {
            return out($config->toArray(), 400, '用户不存在');
        } else {
            $userData->update(['email' => $input['email']]);
            return out($config->toArray(), 200, '绑定成功');
        }
    }

    /**
     * 用户邮箱解绑
     * @return array|string
     */
    public function userEmailUnbind()
    {
        $input = input();
        $config = $this->getDefaultProjectConfig();
        if ($config instanceof Json) {
            return $config;
        }

        $user = new User();
        $userData = $user->where(['email' => $input['email'], 'token' => $input['user_token'], 'project_id' => $config['id'], 'admin_id' => $config['admin_id']])->find();
        if (!$userData) {
            return out($config->toArray(), 400, '用户不存在');
        } else {
            $userData->update(['email' => '']);
            return out($config->toArray(), 200, '解绑成功');
        }
    }

    /**
     * 获取验证码,类型0为注册，1为登录，2为修改密码，3自定义事件
     * @return array|string
     * @throws DataNotFoundException
     * @throws DbException
     * @throws ModelNotFoundException
     */
    public function getCode()
    {
        $input = input();
        $config = $this->getDefaultProjectConfig();
        if ($config instanceof Json) {
            return $config;
        }

        $type = $input['type'] ?? '';
        $receive = $input['receive'] ?? '';
        if (empty($receive) && empty($type)) {
            return out($config->toArray(), 400, '参数错误', $input);
        }
        $verify = new VerifyCode();
        $verifyData = $verify->where(['receive' => $receive, 'type' => $type, 'project_id' => $config['id'], 'admin_id' => $config['admin_id']])->order('id desc')->find();
        //判断是否存在
        if ($verifyData && $verifyData['status'] == '0') {
            if (time() - $verifyData['create_time'] < 60) {
                return out($config->toArray(), 400, '验证码已发送，请稍后再试');
            }
        }
        $code = generateRandomString(6);
        $send = sendToMail($config->toArray(), $receive, $config['name'] . '-验证码', '您的验证码为：' . $code . '，验证码有效期为三分钟请谨慎使用。');
        if (!$send) {
            return out($config->toArray(), 400, '发送失败');
        }
        $data = [
            'code' => $code,
            'type' => $type,
            'status' => '0',
            'receive' => $receive,
            'project_id' => $config['id'],
            'admin_id' => $config['admin_id']
        ];
        $verify->save($data);
        return out($config->toArray(), 200, '发送成功', ['code' => $code]);
    }

    /**
     * 用户充值
     * @return array|string
     */
    public function userRecharge()
    {
        $input = input();
        $config = $this->getDefaultProjectConfig();
        if ($config instanceof Json) {
            return $config;
        }

        $user = new User();
        $userData = $user->where(['username' => $input['username'], 'token' => $input['token'], 'project_id' => $config['id'], 'admin_id' => $config['admin_id']])->find();
        if (!$userData) {
            return out($config->toArray(), 400, '用户不存在');
        }
        $card = new Card();
        $cardData = $card->where(['card' => $input['card'], 'type' => '3', 'project_id' => $config['id'], 'admin_id' => $config['admin_id']])->find();
        if (!$cardData) {
            return out($config->toArray(), 400, '卡密不存在');
        }
        if ($cardData['start_time'] != null) {
            return out($config->toArray(), 400, '卡密已使用');
        }
        //计算充值VIP时长
        $vip_time = $cardData['value'] * 86400 + $userData['vip_time'];

        $userData->update(['vip_time' => $vip_time]);
        // 更新卡密状态
        $cardData->update(['start_time' => time(), 'end_time' => time() + $vip_time]);
        return out($config->toArray(), 200, '充值成功');
    }

    /**
     * 修改用户头像
     * @return array|string
     */
    public function userPic()
    {
        $input = input();
        $config = $this->getDefaultProjectConfig();
        if ($config instanceof Json) {
            return $config;
        }

        $user = new User();
        $userData = $user->where(['username' => $input['username'], 'token' => $input['token'], 'project_id' => $config['id'], 'admin_id' => $config['admin_id']])->find();
        if (!$userData) {
            return out($config->toArray(), 400, '用户不存在');
        }
        $userData->update(['pic' => $input['pic']]);
        return out($config->toArray(), 200, '修改成功');
    }

    /**
     * 获取默认项目配置
     * @return Project|array|string|Json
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