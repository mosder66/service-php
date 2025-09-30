<?php
// 这是系统自动生成的公共文件
use app\api\ResponseCode;

/**
 * @param int $code
 * @param string $msg
 * @param array $data
 * @param array $config
 * @return array|string
 */
function out(array $config = [], int $code = 200, string $msg = null, array $data = [], array $inp = []): array|string
{
    $time = time();
    global $checkValue;
    $inp = inp(input('data'), $config);
    //判断是否为兼容模式，兼容模式分类返回
    if ($config['compatible'] == 1) {
        if ($code == 200) {
            // 兼容模式下，code 为 200 时，msg 设置为 json_encode($data)
//            $msg = json_encode($data);
            $msg = $data;
        } else {
            // 兼容模式下，code 不为 200 时，如果 msg 为空，则从 ResponseCode 类中获取相应的 msg
            if (empty($msg)) {
                $msg = ResponseCode::getMessage($code);
            }
        }

        // 修改部分
        if (is_array($inp) && array_key_exists('value', $inp)) {
            $value = $inp['value'];
        } else {
            $value = '';
        }
        $dataString = json_encode($data);
        $res = [
            'code' => $code,
            'msg' => $msg,
            'data' => $data,
            'time' => $time,
            'sign' => md5($dataString . $config['key']),
            'debug' => $config['debug'] == 1 ? input()['data'] : '',
            'check' => md5($time . $config['key'] . $value)
        ];
        $res = compatibleParam($res);
    }elseif ($config['secure_type'] == 2)
    {
        $dataString = json_encode($data);
        $res = [
            'code' => $code,
            'msg' => $msg,
            'data' => $data,
            'time' => time(),
            'sign' => md5($dataString . $config['key']),
            'debug' => $config['debug'] == 1 ? input()['data'] : '',
        ];
    }else{
        $dataString = json_encode($data);
        $res = [
            'code' => $code,
            'msg' => $msg,
            'data' => $data,
            'time' => time(),
            'sign' => md5($dataString . $config['key']),
            'debug' => $config['debug'] == 1 ? input()['data'] : '',
        ];
    }
    switch ($config['secure_type']) {
        case '0':
            $result = json_encode($res);
            break;
        case '1':
            $encryption = mi_rc4(json_encode($res), $config['secure_key']);
            $result = $encryption;
            break;
        case '2':
            $encryption = encryptAES($res, $config['secure_key'], $config['key']);
            $result = $encryption;
            break;
        default:
            return $res;
    }
    return $result;
}

//function jjyOut($config = [], int $code = 200, string $msg = null, $data): array|string
//{
//    // 如果 msg 为空，则从 ResponseCode 类中获取相应的 msg
//    if (empty($msg)) {
//        $msg = ResponseCode::getMessage($code);
//    }
//    $res = [
//        'code' => $code,
//        'msg' => $msg,
//        'data' => $data,
//        'time' => time(),
//    ];
//    switch ($config['secure_type']) {
//        case '0':
//            $result = json_encode($res);
//            break;
//        case '1':
//            $encryption = mi_rc4(json_encode($res), $config['secure_key']);
//            $result = $encryption;
//            break;
//        case '2':
//            $encryption = encryptAES($res, $config['secure_key'], $config['key']);
//            $result = $encryption;
//            break;
//        default:
//            return $res;
//    }
//    return $result;
//}

/**
 * 兼容参数转换器
 *
 * @param array $data 输入数据
 * @return array 转换后的参数数组
 */
function compatibleParam(array $data): array
{
    // 定义键值转换映射数组
    $paramMapping = [
        'card' => 'kami',
        'end_time' => 'vip'
        // 其他需要转换的键值对可以继续添加
    ];
    // 检查 msg 字段是否存在并且是一个有效的数组
    if (isset($data['msg']) && is_array($data['msg'])) {
        // 遍历 msg 数组
        foreach ($data['msg'] as $key => $value) {
            // 检查 key 是否在映射数组中
            if (array_key_exists($key, $paramMapping)) {
                // 进行键值转换
                $data['msg'][$paramMapping[$key]] = $value;
                // 删除旧的键
                unset($data['msg'][$key]);
            }
        }
    }

    // 检查 msg 字段是否存在并且是一个有效的 JSON 字符串
//    if (isset($data['msg'])) {
//        $msgArray = json_decode($data['msg'], true);
//
//        // 检查解析是否成功
//        if (json_last_error() === JSON_ERROR_NONE && is_array($msgArray)) {
//            // 遍历 msg 数组
//            foreach ($msgArray as $key => $value) {
//                // 检查 key 是否在映射数组中
//                if (array_key_exists($key, $paramMapping)) {
//                    // 进行键值转换
//                    $msgArray[$paramMapping[$key]] = $value;
//                    // 删除旧的键
//                    unset($msgArray[$key]);
//                }
//            }
//
//            // 重新编码 msg 字段
//            $data['msg'] = json_encode($msgArray);
//        }
//    }

    return $data;
}

/**
 * 兼容参数转换
 *
 * @param string|array $data 加密后的数据
 * @param array $config 配置数组
 * @return array 转换后的参数数组
 */
function compatible(string|array $data, array $config): array
{
    // 定义参数名映射
    $paramMapping = [
        'card' => ['kami', 'SingleCode', 'card'],
        'mac' => ['markcode', 'device_id', 'machine_code'],
        'time' => ['t', 'timestamp'],
        'version' => ['ver'],
        'app' => ['app'],
    ];
    // 根据 secure_type 判断是否需要解密
    if ($config['secure_type'] == 1) {
        // 解密数据
        $decryptedData = txt_Arr(mi_rc4($data, $config['secure_key'], 1));
    } else {
        // 直接使用原始数据
        $decryptedData = $data;
    }
    // 将解密后的数据转换为数组
    $params = $decryptedData;

    // 转换参数名
    $convertedParams = [];

    // 遍历映射数组
    foreach ($paramMapping as $targetKey => $sourceKeys) {
        foreach ($sourceKeys as $sourceKey) {
            if (array_key_exists($sourceKey, $params)) {
                $convertedParams[$targetKey] = $params[$sourceKey];
                // 删除已处理的源参数
                unset($params[$sourceKey]);
                break;
            }
        }
    }
    // 将剩余的参数直接添加到结果数组中
    return array_merge($convertedParams, $params);
}

function compatibleApi()
{
    //
}

function inp($data, $config)
{
    switch ($config['secure_type']) {
        case '0':
            $decryption = $data;
            break;
        case '1':
            $decryption = txt_Arr(mi_rc4($data, $config['secure_key'], 1));
            break;
        case '2':
            $decryption = txt_Arr(decryptAES($data, $config['secure_key'], $config['key']));
            break;
        default:
            return $data;
    }
    return $decryption;
}

function encryptAES($data, $key, $iv): string
{
    $cipher = "aes-256-cbc";
    $options = 0;
    return base64_encode(openssl_encrypt(json_encode($data), $cipher, $key, $options, $iv));
}

function decryptAES($encryptedData, $key, $iv): bool|string
{
    $cipher = "aes-256-cbc";
    $options = 0;
    return openssl_decrypt(base64_decode($encryptedData), $cipher, $key, $options, $iv);
}


function mi_rc4($data, $pwd, $t = 0): string
{ //t=0加密，1=解密
    $cipher = '';
    $key[] = "";
    $box[] = "";
    $pwd = mi_rc4_encode($pwd);
    $data = mi_rc4_encode($data);
    $pwd_length = strlen($pwd);
    if ($t == 1) {
        $data = hex2bin($data?:"");
    }
    $data_length = strlen($data);
    for ($i = 0; $i < 256; $i++) {
        $key[$i] = ord($pwd[$i % $pwd_length]);
        $box[$i] = $i;
    }
    for ($j = $i = 0; $i < 256; $i++) {
        $j = ($j + $box[$i] + $key[$i]) % 256;
        $tmp = $box[$i];
        $box[$i] = $box[$j];
        $box[$j] = $tmp;
    }
    for ($a = $j = $i = 0; $i < $data_length; $i++) {
        $a = ($a + 1) % 256;
        $j = ($j + $box[$a]) % 256;
        $tmp = $box[$a];
        $box[$a] = $box[$j];
        $box[$j] = $tmp;
        $k = $box[(($box[$a] + $box[$j]) % 256)];
        $cipher .= chr(ord($data[$i]) ^ $k);
    }
    if ($t == 1) {
        return $cipher;
    } else {
        return bin2hex($cipher);
    }
}

function mi_rc4_encode($str, $turn = 0)
{ //turn=0,utf8转gbk,1=gbk转utf8
    if (is_array($str)) {
        foreach ($str as $k => $v) {
            $str[$k] = array_iconv($v);
        }
        return $str;
    } else {
        if (is_string($str) && $turn == 0) {
            return mb_convert_encoding($str, 'GBK', 'UTF-8');
        } elseif (is_string($str) && $turn == 1) {
            return mb_convert_encoding($str, 'UTF-8', 'GBK');
        } else {
            return $str;
        }
    }
}


function Arr_sign($arr, $key, $md5 = true): string
{//数组签名
    unset($arr['sign']);
    unset($arr['app']);
    unset($arr['projectKey']);
    unset($arr['api']);
    unset($arr['value']);
    unset($arr['PHPSESSID']);
    unset($arr['sec_defend']);
    unset($arr['sidenav-state']);
    $sign = '';
    foreach ($arr as $k => $v) {
        $sign = $sign . $k . '=' . $v . '&';
    }
    $sign = $sign . $key;
//    return $sign.'输入为：'.json_encode($arr,true).'加密字符串为：'.md5($sign);
    if ($md5) {
        return md5($sign);
    } else {
        return $sign;
    }
}

function out_sign($arr, $key, $md5 = true): void
{//数组签名
    unset($arr['sign']);
    unset($arr['app']);
    unset($arr['api']);
    unset($arr['value']);
    unset($arr['PHPSESSID']);
    unset($arr['sec_defend']);
    unset($arr['sidenav-state']);
    $sign = '';
    foreach ($arr as $k => $v) {
        $sign = $sign . $k . '=' . $v . '&';
    }
    $sign = $sign . $key;
    exit($sign);
}

function txt_Arr($txt): array
{//文本转数组
    $arr = explode('&', $txt);
    $array = [];
    foreach ($arr as $value) {
        $tmp_arr = explode('=', $value);
        if (is_array($tmp_arr) && count($tmp_arr) == 2) {
            $array = array_merge($array, [$tmp_arr[0] => $tmp_arr[1]]);
        }
    }
    return $array;
}

/**
 * 把16进制转换成字符串
 * @param  [type] $sa [16进制数据]
 */
function fromHex($sa): string
{
    $buf = "";
    $len = strlen($sa);
    for ($i = 0; $i < $len; $i += 2) {
        $val = chr(hexdec(substr($sa, $i, 2)));
        $buf .= $val;
    }
    return $buf;
}

/**
 * 发送邮件
 * @param array $config
 * @param string $to
 * @param string $subject
 * @param string $body
 * @return bool
 */
function sendToMail(array $config, string $to, string $subject, string $body): bool
{
    $mail = sendEmail($to, $subject, $body, $config['mail_host'], $config['mail_username'], $config['mail_password'], $config['mail_port']);
    if ($mail) {
        return true;
    } else {
        return false;
    }
}