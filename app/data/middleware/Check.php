<?php
declare (strict_types=1);

namespace app\data\middleware;

use Closure;
use think\Request;
use think\Response;
use think\response\Json;

class Check
{
    /**
     * 处理请求
     *
     * @param Request $request
     * @param Closure $next
     * @return Response|Json
     */
    public function handle($request, Closure $next)
    {
        //获取请求头的jwt进行解析
        $token = $request->header('Authorization');
        if (empty($token)) {
            return json(['code' => 401, 'msg' => 'token不能为空']);
        } else {
            $token = str_replace('Bearer ', '', $token);
            $res = checkToken($token);
            if ($res['status'] == 200) {
                return $next($request);
            } else {
                return json($res);
            }
        }
    }
}
