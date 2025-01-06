<?php
// 这是系统自动生成的公共文件
/**
 * @param int $code
 * @param string $msg
 * @param array $data
 * @param array $config
 * @return array|string
 */
function out(array $config = [], int $code = 200, string $msg = '操作成功', array $data = [], array $inp = []): array|string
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
        $data = hex2bin($data);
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
function sendToMail(array $config,string $to,string $subject,string $body): bool
{
    $mail = sendEmail($to, $subject, $body, $config['mail_host'], $config['mail_username'], $config['mail_password'], $config['mail_port']);
    if ($mail) {
        return true;
    } else {
        return false;
    }
}