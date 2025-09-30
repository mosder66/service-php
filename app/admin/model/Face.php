<?php
declare (strict_types = 1);

namespace app\admin\model;

use think\Model;

/**
 * @mixin \think\Model
 */
class Face extends Model
{
    // 设置字段信息
    protected $schema = [
        'id'          => 'int',
        'admin_id'    => 'int',
        'data'        => 'string',
    ];
    
    /**
     * 关联Admin模型
     */
    public function admin()
    {
        return $this->belongsTo('app\admin\model\Admin', 'admin_id', 'id');
    }
}