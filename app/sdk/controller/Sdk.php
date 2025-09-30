<?php

namespace app\sdk\controller;

use think\Controller;

class Sdk extends Controller
{
    private $projectId;
    private $secretKey;
    private $apiHost;

    public function __construct($projectId, $secretKey, $apiHost = '')
    {
        $this->projectId = $projectId;
        $this->secretKey = $secretKey;
        $this->apiHost = $apiHost ?: 'http://localhost:8000/sdk/api/';
    }

    /**
     * 卡密登录
     * @param string $card 卡密
     * @param string $mac 设备MAC地址
     * @return array
     */
    public function cardLogin($card, $mac)
    {
        $path = "cardLogin";
        $params = [
            "card" => $card,
            "mac" => $mac,
            "project_id" => $this->projectId
        ];
        
        $params['sign'] = $this->generateSign($params);
        return $this->sendRequest($path, $params);
    }

    /**
     * 卡密登出
     * @param string $card 卡密
     * @param string $mac 设备MAC地址
     * @return array
     */
    public function cardLogout($card, $mac)
    {
        $path = "cardLogout";
        $params = [
            "card" => $card,
            "mac" => $mac,
            "project_id" => $this->projectId
        ];
        
        $params['sign'] = $this->generateSign($params);
        return $this->sendRequest($path, $params);
    }

    /**
     * 卡密心跳检测
     * @param string $card 卡密
     * @param string $mac 设备MAC地址
     * @return array
     */
    public function cardHeartbeat($card, $mac)
    {
        $path = "cardHeartbeat";
        $params = [
            "card" => $card,
            "mac" => $mac,
            "project_id" => $this->projectId
        ];
        
        $params['sign'] = $this->generateSign($params);
        return $this->sendRequest($path, $params);
    }

    /**
     * 用户登录
     * @param string $username 用户名
     * @param string $password 密码
     * @param string $mac 设备MAC地址
     * @return array
     */
    public function userLogin($username, $password, $mac)
    {
        $path = "userLogin";
        $params = [
            "username" => $username,
            "password" => $password,
            "mac" => $mac,
            "project_id" => $this->projectId
        ];
        
        $params['sign'] = $this->generateSign($params);
        return $this->sendRequest($path, $params);
    }

    /**
     * 用户注册
     * @param string $username 用户名
     * @param string $password 密码
     * @param array $extraData 额外数据（昵称、性别、手机号等）
     * @return array
     */
    public function userRegister($username, $password, $extraData = [])
    {
        $path = "userRegister";
        $params = [
            "username" => $username,
            "password" => $password,
            "project_id" => $this->projectId
        ];
        
        // 合并额外数据
        $params = array_merge($params, $extraData);
        $params['sign'] = $this->generateSign($params);
        return $this->sendRequest($path, $params);
    }

    /**
     * 用户登出
     * @param string $username 用户名
     * @param string $mac 设备MAC地址
     * @return array
     */
    public function userLogout($username, $mac)
    {
        $path = "userLogout";
        $params = [
            "username" => $username,
            "mac" => $mac,
            "project_id" => $this->projectId
        ];
        
        $params['sign'] = $this->generateSign($params);
        return $this->sendRequest($path, $params);
    }

    /**
     * 用户心跳检测
     * @param string $username 用户名
     * @param string $mac 设备MAC地址
     * @return array
     */
    public function userHeartbeat($username, $mac)
    {
        $path = "userHeartbeat";
        $params = [
            "username" => $username,
            "mac" => $mac,
            "project_id" => $this->projectId
        ];
        
        $params['sign'] = $this->generateSign($params);
        return $this->sendRequest($path, $params);
    }

    /**
     * 获取用户信息
     * @param string $username 用户名
     * @param string $token 用户token
     * @return array
     */
    public function getUserInfo($username, $token)
    {
        $path = "userInfo";
        $params = [
            "username" => $username,
            "token" => $token,
            "project_id" => $this->projectId
        ];
        
        $params['sign'] = $this->generateSign($params);
        return $this->sendRequest($path, $params);
    }

    /**
     * 用户签到
     * @param string $username 用户名
     * @param string $token 用户token
     * @return array
     */
    public function userClockin($username, $token)
    {
        $path = "userClockin";
        $params = [
            "username" => $username,
            "token" => $token,
            "project_id" => $this->projectId
        ];
        
        $params['sign'] = $this->generateSign($params);
        return $this->sendRequest($path, $params);
    }

    /**
     * 修改用户密码
     * @param string $username 用户名
     * @param string $token 用户token
     * @param string $newPassword 新密码
     * @return array
     */
    public function changePassword($username, $token, $newPassword)
    {
        $path = "userPass";
        $params = [
            "username" => $username,
            "token" => $token,
            "password" => $newPassword,
            "project_id" => $this->projectId
        ];
        
        $params['sign'] = $this->generateSign($params);
        return $this->sendRequest($path, $params);
    }

    /**
     * 用户QQ登录
     * @param string $openid QQ openid
     * @param string $accessToken QQ access_token
     * @param string $mac 设备MAC地址
     * @return array
     */
    public function userQQLogin($openid, $accessToken, $mac)
    {
        $path = "userQQLogin";
        $params = [
            "openid" => $openid,
            "access_token" => $accessToken,
            "mac" => $mac,
            "project_id" => $this->projectId
        ];
        
        $params['sign'] = $this->generateSign($params);
        return $this->sendRequest($path, $params);
    }

    /**
     * 用户QQ绑定
     * @param string $username 用户名
     * @param string $token 用户token
     * @param string $openid QQ openid
     * @param string $accessToken QQ access_token
     * @return array
     */
    public function userQQBind($username, $token, $openid, $accessToken)
    {
        $path = "userQQBind";
        $params = [
            "username" => $username,
            "token" => $token,
            "openid" => $openid,
            "access_token" => $accessToken,
            "project_id" => $this->projectId
        ];
        
        $params['sign'] = $this->generateSign($params);
        return $this->sendRequest($path, $params);
    }

    /**
     * 用户手机号登录
     * @param string $phone 手机号
     * @param string $password 密码
     * @return array
     */
    public function userPhoneLogin($phone, $password)
    {
        $path = "userPhoneLogin";
        $params = [
            "phone" => $phone,
            "password" => $password,
            "project_id" => $this->projectId
        ];
        
        $params['sign'] = $this->generateSign($params);
        return $this->sendRequest($path, $params);
    }

    /**
     * 用户手机号绑定
     * @param string $phone 手机号
     * @param string $userToken 用户token
     * @return array
     */
    public function userPhoneBind($phone, $userToken)
    {
        $path = "userPhoneBind";
        $params = [
            "phone" => $phone,
            "user_token" => $userToken,
            "project_id" => $this->projectId
        ];
        
        $params['sign'] = $this->generateSign($params);
        return $this->sendRequest($path, $params);
    }

    /**
     * 用户手机号解绑
     * @param string $phone 手机号
     * @param string $userToken 用户token
     * @return array
     */
    public function userPhoneUnbind($phone, $userToken)
    {
        $path = "userPhoneUnbind";
        $params = [
            "phone" => $phone,
            "user_token" => $userToken,
            "project_id" => $this->projectId
        ];
        
        $params['sign'] = $this->generateSign($params);
        return $this->sendRequest($path, $params);
    }

    /**
     * 设置用户名
     * @param string $token 用户token
     * @param string $username 用户名
     * @return array
     */
    public function userSetName($token, $username)
    {
        $path = "userSetName";
        $params = [
            "token" => $token,
            "username" => $username,
            "project_id" => $this->projectId
        ];
        
        $params['sign'] = $this->generateSign($params);
        return $this->sendRequest($path, $params);
    }

    /**
     * 用户邮箱登录
     * @param string $email 邮箱
     * @param string $password 密码
     * @return array
     */
    public function userEmailLogin($email, $password)
    {
        $path = "userEmailLogin";
        $params = [
            "email" => $email,
            "password" => $password,
            "project_id" => $this->projectId
        ];
        
        $params['sign'] = $this->generateSign($params);
        return $this->sendRequest($path, $params);
    }

    /**
     * 用户邮箱绑定
     * @param string $email 邮箱
     * @param string $userToken 用户token
     * @return array
     */
    public function userEmailBind($email, $userToken)
    {
        $path = "userEmailBind";
        $params = [
            "email" => $email,
            "user_token" => $userToken,
            "project_id" => $this->projectId
        ];
        
        $params['sign'] = $this->generateSign($params);
        return $this->sendRequest($path, $params);
    }

    /**
     * 用户邮箱解绑
     * @param string $email 邮箱
     * @param string $userToken 用户token
     * @return array
     */
    public function userEmailUnbind($email, $userToken)
    {
        $path = "userEmailUnbind";
        $params = [
            "email" => $email,
            "user_token" => $userToken,
            "project_id" => $this->projectId
        ];
        
        $params['sign'] = $this->generateSign($params);
        return $this->sendRequest($path, $params);
    }

    /**
     * 获取公告
     * @param string $id 公告ID（可选）
     * @param string $projectId 项目ID（可选）
     * @return array
     */
    public function getNotice($id = '', $projectId = '')
    {
        $path = "getNotice";
        $params = [
            "project_id" => $projectId ?: $this->projectId
        ];
        
        if ($id) {
            $params['id'] = $id;
        }
        
        $params['sign'] = $this->generateSign($params);
        return $this->sendRequest($path, $params);
    }

    /**
     * 获取验证码
     * @param string $type 验证码类型（0注册，1登录，2修改密码，3自定义）
     * @param string $receive 接收方（手机号或邮箱）
     * @return array
     */
    public function getCode($type, $receive)
    {
        $path = "getCode";
        $params = [
            "type" => $type,
            "receive" => $receive,
            "project_id" => $this->projectId
        ];
        
        $params['sign'] = $this->generateSign($params);
        return $this->sendRequest($path, $params);
    }

    /**
     * 用户充值
     * @param string $username 用户名
     * @param string $token 用户token
     * @param string $card 充值卡密
     * @return array
     */
    public function userRecharge($username, $token, $card)
    {
        $path = "userRecharge";
        $params = [
            "username" => $username,
            "token" => $token,
            "card" => $card,
            "project_id" => $this->projectId
        ];
        
        $params['sign'] = $this->generateSign($params);
        return $this->sendRequest($path, $params);
    }

    /**
     * 修改用户头像
     * @param string $username 用户名
     * @param string $token 用户token
     * @param string $pic 头像链接
     * @return array
     */
    public function userPic($username, $token, $pic)
    {
        $path = "userPic";
        $params = [
            "username" => $username,
            "token" => $token,
            "pic" => $pic,
            "project_id" => $this->projectId
        ];
        
        $params['sign'] = $this->generateSign($params);
        return $this->sendRequest($path, $params);
    }

    /**
     * 测试接口
     * @param array $extraData 额外测试数据
     * @return array
     */
    public function test($extraData = [])
    {
        $path = "test";
        $params = [
            "project_id" => $this->projectId
        ];
        
        // 合并额外数据
        $params = array_merge($params, $extraData);
        $params['sign'] = $this->generateSign($params);
        return $this->sendRequest($path, $params);
    }

    /**
     * 生成签名
     * @param array $params 参数数组
     * @return string
     */
    private function generateSign($params)
    {
        // 移除sign参数（如果存在）
        unset($params['sign']);
        
        // 按键名排序
        ksort($params);
        
        // 拼接参数
        $signStr = '';
        foreach ($params as $key => $value) {
            $signStr .= $key . $value;
        }
        
        // 拼接密钥
        $signStr .= $this->secretKey;
        
        // 返回MD5加密结果
        return md5($signStr);
    }

    /**
     * 发送HTTP请求
     * @param string $path 接口路径
     * @param array $params 请求参数
     * @return array
     */
    private function sendRequest($path, $params)
    {
        $url = $this->apiHost . $path;
        
        $ch = curl_init();
        curl_setopt($ch, CURLOPT_URL, $url);
        curl_setopt($ch, CURLOPT_POST, true);
        curl_setopt($ch, CURLOPT_POSTFIELDS, http_build_query($params));
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
        curl_setopt($ch, CURLOPT_TIMEOUT, 30);
        curl_setopt($ch, CURLOPT_HTTPHEADER, [
            'Content-Type: application/x-www-form-urlencoded',
            'User-Agent: PHP-SDK/1.0'
        ]);
        
        $response = curl_exec($ch);
        $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
        $error = curl_error($ch);
        curl_close($ch);
        
        if ($error) {
            return [
                'success' => false,
                'error' => $error,
                'http_code' => $httpCode
            ];
        }
        
        $result = json_decode($response, true);
        if (json_last_error() !== JSON_ERROR_NONE) {
            return [
                'success' => false,
                'error' => 'JSON解析失败: ' . json_last_error_msg(),
                'raw_response' => $response
            ];
        }
        
        return [
            'success' => true,
            'data' => $result,
            'http_code' => $httpCode
        ];
    }
}