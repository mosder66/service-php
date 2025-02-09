<?php
declare (strict_types=1);

namespace app\admin\model;

use think\Model;
use think\model\concern\SoftDelete;

/**
 * @mixin \think\Model
 */
class Logs extends Model
{
    use SoftDelete;

    protected $deleteTime = 'delete_time';

    public function getStatusAttr($value)
    {
        $status = ['y'=>'登录','n'=>'注销',1=>'离线',2=>'待审核'];
        return $status[$value];
    }

    public function getTypeAttr($value)
    {
        $type = ['card'=>'卡密','user'=>'用户'];
        return $type[$value];
    }
}
