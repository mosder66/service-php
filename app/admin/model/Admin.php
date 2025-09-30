<?php
declare (strict_types=1);

namespace app\admin\model;

use think\Model;

/**
 * @mixin \think\Model
 */
class Admin extends Model
{
    //

    // 更新人脸特征数据
    public function updateFaceData($faceData)
    {
        if (!is_array($faceData) || count($faceData) != 128) {
            throw new \Exception('人脸特征数据格式不正确');
        }

        // 验证每个特征值是否为数字
        foreach ($faceData as $value) {
            if (!is_numeric($value)) {
                throw new \Exception('人脸特征数据包含非数字值');
            }
        }

        $this->data = $faceData;
        return $this->save();
    }
    
    /**
     * 关联Face模型
     */
    public function faces()
    {
        return $this->hasMany('app\admin\model\Face', 'admin_id', 'id');
    }
}