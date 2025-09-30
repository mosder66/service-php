<?php
declare (strict_types=1);

namespace app\admin\model;

use think\facade\Log;
use think\Model;
use think\model\concern\SoftDelete;

/**
 * @mixin \think\Model
 */
class Card extends Model
{
    use SoftDelete;

    protected $deleteTime = 'delete_time';

    public function projectName()
    {
        return $this->belongsTo('Project', 'project_id', 'id');
    }

//    public function getStatusAttr($value)
//    {
//        $status = ['0' => '禁用', '1' => '启用'];
//        return $status[$value];
//    }

//    public function getTypeAttr($value)
//    {
//        $type = ['2' => '次数卡', '1' => '时长卡', '3' => 'VIP'];
//        return $type[$value];
//    }

//    public function getMakeAttr($value)
//    {
//        $make = [0 => '否', 1 => '是'];
//        return $make[$value];
//    }
}
