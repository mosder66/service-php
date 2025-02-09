<?php
// 应用公共文件


use Firebase\JWT\BeforeValidException;
use Firebase\JWT\ExpiredException;
use Firebase\JWT\JWT;
use Firebase\JWT\Key;
use Firebase\JWT\SignatureInvalidException;
use PHPMailer\PHPMailer\PHPMailer;
use think\facade\Cache;
use think\facade\Session;
use think\Response;
use think\response\Json;

/**
 * 返回json数据|统一返回类
 * @param int $code
 * @param string $msg
 * @param array $data
 * @return Json
 */
function returnJson(int $code = 200, string $msg = '操作成功', array $data = []): Json
{
    if ($code != 200) {
        if (empty($msg)) {
            $msg = '操作失败';
        }
    }
    $data = [
        'code' => $code,
        'msg' => $msg,
        'data' => $data,
        'time' => time()
    ];
    return json($data);
}

/**
 * 获取浏览器类型
 *
 * @return string
 */
function getBrowser(): string
{
    $userAgent = request()->header('User-Agent');
    if (strpos($userAgent, 'Opera') || strpos($userAgent, 'OPR/')) {
        return 'Opera';
    } elseif (strpos($userAgent, 'Edge')) {
        return 'Edge';
    } elseif (strpos($userAgent, 'Chrome')) {
        return 'Chrome';
    } elseif (strpos($userAgent, 'Safari')) {
        return 'Safari';
    } elseif (strpos($userAgent, 'Firefox')) {
        return 'Firefox';
    } elseif (strpos($userAgent, 'MSIE') || strpos($userAgent, 'Trident/7')) {
        return 'Internet Explorer';
    }
    return 'Unknown Browser';
}

/**
 * 获取操作系统类型
 *
 * @return string
 */
function getOS(): string
{
    $userAgent = request()->header('User-Agent');
    if (strpos($userAgent, 'Windows NT 10.0')) {
        return 'Windows 10';
    } elseif (strpos($userAgent, 'Windows NT 6.3')) {
        return 'Windows 8.1';
    } elseif (strpos($userAgent, 'Windows NT 6.2')) {
        return 'Windows 8';
    } elseif (strpos($userAgent, 'Windows NT 6.1')) {
        return 'Windows 7';
    } elseif (strpos($userAgent, 'Windows NT 6.0')) {
        return 'Windows Vista';
    } elseif (strpos($userAgent, 'Windows NT 5.2')) {
        return 'Windows Server 2003/XP x64';
    } elseif (strpos($userAgent, 'Windows NT 5.1')) {
        return 'Windows XP';
    } elseif (strpos($userAgent, 'Macintosh')) {
        return 'Mac OS X';
    } elseif (strpos($userAgent, 'Linux')) {
        return 'Linux';
    } elseif (strpos($userAgent, 'iPhone')) {
        return 'iPhone';
    } elseif (strpos($userAgent, 'iPad')) {
        return 'iPad';
    } elseif (strpos($userAgent, 'Android')) {
        return 'Android';
    }
    return 'Unknown OS';
}

/**
 * 生成验签
 * @param $data
 * @return string|array
 */
function signToken($data): string|array
{
    $key = config('web.jwtSecretKey');         //自定义的一个随机字串用户于加密中常用的 盐  salt
    $token = array(
        "iss" => $key,        //签发者 可以为空
        "aud" => '',          //面象的用户，可以为空
        "iat" => time(),      //签发时间
        "nbf" => time(),      //在什么时候jwt开始生效
        "exp" => time() + 604800,  //token 过期时间
        "data" => $data
    );
    //生成了 token
    return JWT::encode($token, $key, "HS256");
}

/**
 * 验证token
 * @param $token
 * @return array|int[]
 */
function checkToken($token): array
{
    $key = config('web.jwtSecretKey');     //自定义的一个随机字串用户于加密中常用的 盐  salt
    $res['status'] = false;
    try {
        JWT::$leeway = 60;//当前时间减去60，把时间留点余地
        $decoded = JWT::decode($token, new Key($key, 'HS256')); //HS256方式，这里要和签发的时候对应
        $arr = (array)$decoded;
        $res['status'] = 200;
        $res['data'] = (array)$arr['data'];
        return $res;

    } catch (SignatureInvalidException $e) { //签名不正确
        $res['info'] = "签名不正确";
        return $res;
    } catch (BeforeValidException $e) { // 签名在某个时间点之后才能用
        $res['info'] = "token失效";
        return $res;
    } catch (ExpiredException $e) { // token过期
        $res['info'] = "token过期";
        return $res;
    } catch (Exception $e) { //其他错误
        $res['info'] = "未知错误:" . $e->getMessage();
        return $res;
    }
}

function getUserInfo(): array
{
    $token = request()->header('Authorization');
    if (empty($token)) {
        return ['error' => 'Token not provided'];
    } else {
        $token = str_replace('Bearer ', '', $token);
        $res = checkToken($token);
        if ($res['status'] == 200) {
            return $res;
        } else {
            return ['error' => 'error'];
        }
    }
}

/**
 * 解析JWT
 * @param $jwt
 * @return array
 */
function parseJwt($jwt): array
{
    // 获取请求中的JWT
    if (empty($jwt)) {
        return ['error' => 'Token not provided', 'status' => 401];
    }

    // 移除 "Bearer " 前缀
//    $jwt = str_replace('Bearer ', '', $jwt);
    // JWT密钥
    $key = config('web.jwtSecretKey');

    try {
        // 解析JWT
        $decoded = JWT::decode($jwt, new Key($key, 'HS256'));

        // 将解码后的JWT转换为数组
        $decodedArray = (array)$decoded;

        // 确保所有嵌套的对象也被转换为数组
        $decodedArray = json_decode(json_encode($decodedArray), true);
        // 调试信息
//        error_log(print_r($decodedArray, true));

        return ['decoded_token' => $decodedArray, 'code' => 200];
    } catch (Exception $e) {
        return ['error' => $e->getMessage(), 'status' => 401];
    }
}

function parseJwts($jwt): array
{
    if (empty($jwt)) {
        return ['error' => 'Token not provided', 'status' => 401];
    }

    $key = config('web.jwtSecretKey');

    try {
        $decoded = JWT::decode($jwt, new Key($key, 'HS256'));

        // 将解码后的JWT转换为数组
        $decodedArray = (array)$decoded;

        return ['decoded_token' => $decodedArray];
    } catch (Exception $e) {
        return ['error' => $e->getMessage(), 'status' => 401];
    }
}

function getUserIdByToken()
{
    return getUserInfo()['data']['id'] ?? returnJson(401, 'Token not provided');
}

/**
 * 获取用户ID
 * @return int|Json
 */
function getUserId(): int|Json
{
    $response = Session::get('user');
    $res = $response ?? [];
    if (isset($res['error'])) {
        return returnJson(401, $res['error']);
    }
    $decodedToken = $res['token'];
    return $decodedToken['id'] ?? 0;
}

/**
 * 获取管理员ID
 * @param string $jwt JWT令牌
 * @return int|Json
 */
function getAdminId(): int|Json
{
    // 解析JWT
    $response = parseJwt(Session::get('token'));
    $res = json_decode($response, true);
    return $res['data']['id'];

    // 检查解析结果是否有错误
    if (isset($response['error'])) {
        return returnJson(401, $response['error']);
    }

    // 确保 decoded_token 是数组
    $decodedToken = (array)$response['decoded_token'];

    // 获取管理员ID
    $adminId = json_decode($decodedToken['data']['id'], true);

    return $adminId;
}

/**
 * 生成随机字符串
 * @param int $length
 * @param array $options
 * @return string
 */
function generateRandomString(int $length = 10, array $options = ['uppercase' => true, 'lowercase' => false]): string
{
    $upperChars = 'ABCDEFGHIJKLMNOPQRSTUVWXYZ1234567890';
    $lowerChars = 'abcdefghijklmnopqrstuvwxyz1234567890';
    $chars = '';

    if ($options['uppercase']) {
        $chars .= $upperChars;
    }

    if ($options['lowercase']) {
        $chars .= $lowerChars;
    }

    if (empty($chars)) {
        throw new InvalidArgumentException('At least one of uppercase or lowercase must be true');
    }

    $result = '';
    for ($i = 0; $i < $length; $i++) {
        $randomIndex = mt_rand(0, strlen($chars) - 1);
        $result .= $chars[$randomIndex];
    }

    return $result;
}


/**
 * 使用 cURL 发送 HTTP 请求
 *
 * @param string $url 请求的 URL
 * @param string $method 请求方法（GET, POST, PUT, DELETE 等）
 * @param array $params 请求参数
 * @param array $headers 可选的请求头部
 * @param string|null $dataBody 请求体数据，对于POST和PUT请求
 * @return array 包含响应数据和状态码的数组
 * @throws Exception
 */
function sendHttpRequestWithCurl(string $url, string $method = 'GET', array $params = [], array $headers = [], string $dataBody = null): array
{
// 使用示例
//$response = sendHttpRequestWithCurl('GET', 'https://api.example.com/data', ['key1' => 'value1'], ['Authorization' => 'Bearer token']);
//print_r($response);
    $curl = curl_init();
    // 初始化请求头部
    $headerArray = [];
    foreach ($headers as $header => $value) {
        $headerArray[] = "$header: $value";
    }

    // 根据请求方法设置不同的选项
    switch ($method) {
        case 'GET':
            $url .= (strpos($url, '?') === false ? '?' : '&') . http_build_query($params);
            break;
        case 'POST':
            curl_setopt($curl, option: CURLOPT_POST, value: true);
            curl_setopt($curl, CURLOPT_POSTFIELDS, $dataBody ?: http_build_query($params));
            break;
        case 'PUT':
        case 'DELETE':
        case 'PATCH':
            curl_setopt($curl, CURLOPT_CUSTOMREQUEST, $method);
            if ($dataBody) {
                curl_setopt($curl, CURLOPT_POSTFIELDS, $dataBody);
            } elseif (!empty($params)) {
                curl_setopt($curl, CURLOPT_POSTFIELDS, http_build_query($params));
            }
            break;
        default:
            throw new Exception("Unsupported request method: {$method}");
    }

    // 设置 cURL 选项
    curl_setopt($curl, CURLOPT_URL, $url);
    curl_setopt($curl, CURLOPT_HTTPHEADER, $headerArray);
    curl_setopt($curl, CURLOPT_RETURNTRANSFER, true);

    // 设置代理
    curl_setopt($curl, CURLOPT_PROXY, 'http://127.0.0.1:7890');
    // 执行 cURL 请求
    $response = curl_exec($curl);
    $statusCode = curl_getinfo($curl, CURLINFO_HTTP_CODE);
    // 关闭 cURL 资源
    curl_close($curl);

    // 返回响应数据和状态码
    return [
        'status' => $statusCode,
        'data' => $response ? json_decode($response, true) : null // 假设响应是 JSON 格式
    ];
}

function getCity()
{
//    $ip = request()->ip();
    $ip = '247.47.74.84';
    $api = 'http://ip-api.com/json/' . $ip . '?lang=zh-CN';
    $request = sendHttpRequestWithCurl($api, 'GET');


    // 检查 $request['data'] 是否为字符串
    if (is_string($request['data'])) {
        $data = json_decode($request['data'], true);
        if (json_last_error() === JSON_ERROR_NONE) {
            $city = $data['city'] ?? '未知';
            $regionName = $data['regionName'] ?? '未知';

            // 如果 regionName 和 city 一致，则直接显示 city
            return $regionName === $city ? $city : $regionName . ' ' . $city;
        } else {
            return '未知'; // 或者记录日志并返回其他适当的值
        }
    } elseif (is_array($request['data'])) {
        // 如果 data 已经是数组，则直接使用
        $city = $request['data']['city'] ?? '未知';
        $regionName = $request['data']['regionName'] ?? '未知';

        // 如果 regionName 和 city 一致，则直接显示 city
        return $regionName === $city ? $city : $regionName . '-' . $city;
    } else {
        return '未知'; // 或者记录日志并返回其他适当的值
    }
}

function sendMail(string $title, string $body, string $email): bool
{
    $api = 'https://mail.0el.cc/send.php?to=' . $email . '&title=' . urlencode($title) . '&body=' . urlencode(
            $body
        );
    echo $api;
    $request = sendHttpRequestWithCurl($api, 'GET');
    dd($request);
    if ($request['status'] == 200) {
        return true;
    } else {
        return false;
    }
}

function sendBark(string $title, string $body, string $deviceKey)
{

    $curl = curl_init();
    curl_setopt_array($curl, [
        CURLOPT_URL => 'http://118.193.38.119:8080/push',
        CURLOPT_CUSTOMREQUEST => 'POST',
        CURLOPT_POSTFIELDS => '{
  "body": "' . $body . '",
  "device_key": "' . $deviceKey . '",
  "title": "' . $title . '"
}',
        CURLOPT_HTTPHEADER => [
            'Content-Type: application/json; charset=utf-8',
        ],
        CURLOPT_RETURNTRANSFER => false, // 设置为 false 不返回结果
    ]);
    curl_exec($curl);
    curl_close($curl);
    ob_end_clean(); // 清空并结束输出缓冲
}

/**
 * 生成签名支付参数或数据
 * @param array $datas
 * @param $hashkey
 * @return string
 */
function get_sign(array $datas, $hashkey): string
{
    ksort($datas);
    reset($datas);

    $pre = array();
    foreach ($datas as $key => $data) {
        if (is_null($data) || $data === '') {
            continue;
        }
        if ($key == 'sign' || $key == 'sign_type') {
            continue;
        }
        $pre[$key] = stripslashes($data);
    }

    $arg = '';
    $qty = count($pre);
    $index = 0;

    foreach ($pre as $key => $val) {
        $arg .= "$key=$val";
        if ($index++ < ($qty - 1)) {
            $arg .= "&";
        }
    }

    return strtolower(md5($arg . $hashkey));
}

/**
 * 获取支付链接
 * @param string $type
 * @param string $name
 * @param string $out_trade_no
 * @param string $money
 * @param string $param
 * @return string
 */
function get_pay_url(string $type = "alipay",//支持设置支付宝：alipay 微信支付：wxpay
                     string $name = "测试商品",//商品名称
                     string $out_trade_no = "",
                     string $money = "0.01",//订单金额，最多保留2位小数
                     string $param = "附加信息"): string//附加信息，回调时原样返回): string
{
    if ($out_trade_no == "") {
        $out_trade_no = date("YmdHis");
    }
    $notify_url = config('web.pay_notify');//异步回调地址
    $sign_type = "MD5";
    $arr = array(
        "pid" => config('web.pay_id'),
        "type" => $type,
        "notify_url" => $notify_url,
        "out_trade_no" => $out_trade_no,
        "name" => $name,
        "money" => $money,
        "param" => $param,
        "sign_type" => $sign_type
    );

    $sign = get_sign($arr, config('web.hashkey'));
    return config('web.pay_url') . "mapi.php?" . "pid=" . config('web.pay_id') . "&type=$type&notify_url=$notify_url&out_trade_no=$out_trade_no&name=$name&money=$money&param=$param&sign_type=$sign_type&sign=$sign";
}

/**
 * 支付回调
 * @param $type
 * @param $out_trade_no
 * @param $trade_no
 * @param $name
 * @param $money
 * @param $param
 * @param $trade_status
 * @param $sign_type
 * @param $sign
 * @return bool
 */
function pay_notify(
    $type,
    $out_trade_no,
    $trade_no,
    $name,
    $money,
    $param,
    $trade_status,
    $sign_type,
    $sign): bool

{
    $arr = array(
        "pid" => config('web.pay_id'),
        "type" => $type,
        "out_trade_no" => $out_trade_no,
        "trade_no" => $trade_no,
        "name" => $name,
        "money" => $money,
        "param" => $param,
        "trade_status" => $trade_status,
        "sign_type" => $sign_type
    );

    if ($sign == get_sign($arr, config('web.hashkey'))) {
        return true;
    } else {
        return false;
    }
}

/**
 * 发送 Bark 通知
 *
 * @param string $title 消息标题
 * @param string $message 消息内容
 * @param string $device 设备标识符（可选）
 * @return Response
 */
function sendBarkNotification(string $title, string $message, string $device): Response
{
    // Bark 服务器地址
    $barkUrl = config('web.bark_url');

    // 构建请求 URL
    $url = $barkUrl . $device . '/' . $title . '/' . $message;
    $httpCode = sendHttpRequestWithCurl($url);

    // 处理响应
    if ($httpCode['status'] === 200) {
        return returnJson(200, '通知发送成功');
    } else {
        // 如果响应不是 200，输出详细的错误信息
        return returnJson(500, '通知发送失败: HTTP 状态码 ' . '，响应内容: ', $httpCode);
    }
}

/**
 * 发送邮件
 * @param string $to 收件人邮箱
 * @param string $subject 邮件主题
 * @param string $body 邮件内容
 * @param string $host
 * @param string $username
 * @param string $pass
 * @param int $port
 * @return bool
 */
function sendEmail(
    string $to,
    string $subject,
    string $body,
    string $host,
    string $username,
    string $pass,
    int    $port
): bool
{
    $mail = new PHPMailer(true);

    try {
        //Server settings
        $mail->isSMTP();                                      // Set mailer to use SMTP
        $mail->Host = $host;                     // Specify main and backup SMTP servers
        $mail->SMTPAuth = true;                               // Enable SMTP authentication
        $mail->Username = $username;           // SMTP username
        $mail->Password = $pass;                    // SMTP password
        $mail->SMTPSecure = 'ssl';                            // Enable TLS encryption, `ssl` also accepted
        $mail->Port = $port;                                    // TCP port to connect to

        //Recipients
        $mail->setFrom($username, $subject);
        $mail->addAddress($to);                               // Add a recipient

        // Content
        $mail->isHTML(true);                                  // Set email format to HTML
        $mail->Subject = $subject;
        $mail->Body = $body;
        $mail->CharSet = 'UTF-8';

        $mail->send();
        return true;
    } catch (Exception $e) {
        echo "Message could not be sent. Mailer Error: {$mail->ErrorInfo}";
        return false;
    }
}

function sendMailVerifyCode(string $to, string $code): array
{
    $mail = sendEmail($to, '云端验证码', '您的验证码为：' . $code . '有效期为三分钟请谨慎使用。', 'smtp.qq.com', '952867293@qq.com', 'gdlubloburywbeii', 465);
    if ($mail) {
        return ['status' => true, 'code' => $code];
    } else {
        return ['status' => false];
    }
}