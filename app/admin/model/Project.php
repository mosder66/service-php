<?php
declare (strict_types=1);

namespace app\admin\model;

use think\Model;
use think\model\concern\SoftDelete;

/**
 * @mixin Model
 */
class Project extends Model
{
    use SoftDelete;
    protected $deleteTime = 'delete_time';
}
