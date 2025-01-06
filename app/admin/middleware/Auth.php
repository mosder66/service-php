<?php
declare (strict_types=1);

namespace app\admin\middleware;

use think\facade\Session;
use think\facade\View;
use think\Request;
use think\Response;
use think\response\Json;
use think\response\Redirect;

class Auth
{
    /**
     * 处理请求
     *
     * @param Request $request
     * @param \Closure $next
     * @return Response|Json|Redirect
     */
    public function handle(Request $request, \Closure $next): Json|Response|Redirect
    {
        //获取请求路径
        $path = $request->pathinfo();

        // 检查是否是 login 控制器的方法
        if (str_starts_with($path, 'login')) {
            // 是 login 控制器的方法，直接放行
            return $next($request);
        }

        // token 验证
        $token = Session::get('token');
        if (!isset($token['token'])) {
            // 检查是否是AJAX请求
            if (!$request->isAjax()) {
                return \redirect('/admin/login?msg=未登录');
            } else {
                return $next($request);
            }
        }
        $token = $token['token'];
        try {
            $token = checkToken($token);
        } catch (\Exception $e) {
            return returnJson(401, $e->getMessage());
        }
        View::assign([
            'info' => getUserId($token)
        ]);
        return $next($request);
    }
}
