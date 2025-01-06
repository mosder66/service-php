<?php
declare (strict_types=1);

namespace app\admin\model;

use think\Model;
use think\model\concern\SoftDelete;
use think\model\relation\BelongsTo;

/**
 * @mixin Model
 */
class Apis extends Model
{
    use SoftDelete;

    protected $deleteTime = 'delete_time';
    // 是否自动写入时间戳字段
    protected $autoWriteTimestamp = true;

    public function actionName(): BelongsTo
    {
        return $this->belongsTo(Action::class, 'path', 'label');
    }

    public function actionLabel(): BelongsTo
    {
        return $this->belongsTo(Action::class, 'path', 'action');
    }

    public function projectName(): \think\model\relation\BelongsTo
    {
        return $this->belongsTo(Project::class, 'project_id', 'id');
    }
}
