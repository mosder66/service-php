<?php
declare (strict_types=1);

namespace app\admin\middleware;

use Closure;
use think\facade\Session;
use think\facade\View;
use think\Request;
use think\Response;
use think\response\Json;
use think\response\Redirect;

class CheckLogin
{
    /**
     * 处理请求
     *
     * @param Request $request
     * @param Closure $next
     * @return Response|Json|Redirect
     */
    public function handle(Request $request, Closure $next): Json|Response|Redirect
    {
        // 判断是否已登录
        $action = $request->pathInfo();
        if ($action !== 'login') {
            if (empty(Session::get('token'))) {
                // 判断是否为Ajax
                if (!$request->isAjax()) {
                    redirect('/admin/login')->send();
                    exit;
                }
            }
        }
        return $next($request);
    }
}
