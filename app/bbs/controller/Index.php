<?php
declare (strict_types=1);

namespace app\bbs\controller;

use app\ceo\model\Posts;

class Index
{
    public function index()
    {
        $posts = new Posts();
        $postsList = $posts->order('id', 'desc')->paginate(10)->toArray();
        return returnJson(200, '获取成功', $postsList);
    }
}
