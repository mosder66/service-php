<?php
declare (strict_types=1);

namespace app\admin\model;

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
}
