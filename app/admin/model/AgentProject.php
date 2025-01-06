<?php
declare (strict_types=1);

namespace app\admin\model;

use think\Model;
use think\model\concern\SoftDelete;

/**
 * @mixin \think\Model
 */
class AgentProject extends Model
{
    use SoftDelete;

    protected $deleteTime = 'delete_time';

    public function project()
    {
        return $this->belongsTo('Project', 'project_id', 'id');
    }

    public function agent()
    {
        return $this->belongsTo('Agent', 'agent_id', 'id');
    }

    public function card()
    {
        return $this->hasMany('Card', 'make', 'id');
    }

    public function getUserName()
    {
        return $this->agent->username;
    }
}
