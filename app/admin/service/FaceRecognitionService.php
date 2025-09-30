<?php
declare (strict_types = 1);

namespace app\admin\service;

class FaceRecognitionService extends \think\Service
{
    /**
     * 注册服务
     *
     * @return mixed
     */
    public function register()
    {
    	//
    }

    /**
     * 执行服务
     *
     * @return mixed
     */
    public function boot()
    {
        //
    }

    /**
     * 计算两个人脸特征向量之间的欧氏距离
     * @param array $descriptor1 第一个人脸特征向量
     * @param array $descriptor2 第二个人脸特征向量
     * @return float 两个特征向量之间的距离
     */
    public static function calculateDistance($descriptor1, $descriptor2)
    {
        // 确保输入是数组格式
        if (is_string($descriptor1)) {
            $descriptor1 = json_decode($descriptor1, true);
        }
        
        if (is_string($descriptor2)) {
            $descriptor2 = json_decode($descriptor2, true);
        }

        if (!$descriptor1 || !$descriptor2 || !is_array($descriptor1) || !is_array($descriptor2) || count($descriptor1) !== count($descriptor2)) {
            throw new \Exception('Invalid face descriptors');
        }

        $sum = 0;
        for ($i = 0; $i < count($descriptor1); $i++) {
            $diff = $descriptor1[$i] - $descriptor2[$i];
            $sum += $diff * $diff;
        }
        return sqrt($sum);
    }

    /**
     * 验证人脸特征是否匹配
     * @param array $queryDescriptor 查询的人脸特征
     * @param array $storedDescriptor 存储的人脸特征
     * @param float $threshold 阈值，默认为0.6
     * @return bool 是否匹配
     */
    public static function verifyFace($queryDescriptor, $storedDescriptor, $threshold = 0.6)
    {
        try {
            $distance = self::calculateDistance($queryDescriptor, $storedDescriptor);
            return $distance < $threshold;
        } catch (\Exception $error) {
            \think\facade\Log::error('人脸特征验证失败: ' . $error->getMessage());
            return false;
        }
    }

    /**
     * 在用户列表中查找匹配的人脸
     * @param array $faces 人脸数据列表
     * @param array $queryDescriptor 查询的人脸特征
     * @return array|null 匹配的人脸数据或null
     */
    public static function findMatchingUser($faces, $queryDescriptor)
    {
        foreach ($faces as $face) {
            if (!empty($face['data'])) {
                try {
                    // 解码数据库中存储的JSON字符串
                    $faceData = is_string($face['data']) ? json_decode($face['data'], true) : $face['data'];
                    if ($faceData && is_array($faceData) && self::verifyFace($queryDescriptor, $faceData)) {
                        return $face;
                    }
                } catch (\Exception $error) {
                    \think\facade\Log::error('人脸数据解析失败: ' . $error->getMessage());
                }
            }
        }
        return null;
    }
}