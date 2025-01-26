<?php
declare (strict_types = 1);

namespace app\api\validate;

use think\Validate;

class Param extends Validate
{
    /**
     * 定义验证规则
     * 格式：'字段名' =>  ['规则1','规则2'...]
     *
     * @var array
     */
    protected $rule = [
        'id' => 'require|number',
        'name' => 'require|max:255',
        'value' => 'require|max:255',
        'type' => 'require|number',
        'sort' => 'require|number',
        'status' => 'require|number',
        'version' => 'require|number',
        'user_id' => 'require|number',
        'username'=> 'require|max:255|min:5',
        'password'=> 'require|max:255|min:6',
        'email' => 'require|email',
        'mobile' => 'require|mobile',
        'code' => 'require|number',
        'token' => 'require|token',
        'page' => 'number',
        'limit' => 'number',
        'keyword' => 'max:255',
        'title' => 'require|max:255',
        'content' => 'require',
        'mac' => 'require|max:255',
        'ip' => 'require|ip',
        'mac_tag' => 'require|max:255',
    ];

    /**
     * 定义错误信息
     * 格式：'字段名.规则名' =>  '错误信息'
     *
     * @var array
     */
    protected $message = [];

    /**
     * @var array[]
     */
    protected $scene = [
        'userLogin' => ['username', 'password', 'mac'],
        'userRegister' => ['username', 'password', 'mac'],
        'cardLogin' => ['card', 'mac'],
        'cardUnbind' => ['card', 'mac'],
    ];
}
