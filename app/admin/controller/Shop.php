<?php

namespace app\admin\controller;

use app\admin\model\Order;
use app\admin\model\ShopConfig;
use app\admin\model\ShopGoods;
use Countable;
use think\db\exception\DataNotFoundException;
use think\db\exception\DbException;
use think\db\exception\ModelNotFoundException;
use think\exception\ValidateException;
use think\facade\Filesystem;
use think\facade\View;
use think\response\Json;

class Shop
{
    public function index()
    {
        $input = input();
        //判断是否存在或为true参数的data
        if (isset($input['data'])) {
            $order = new ShopGoods();
            $data = [
                'rows' => $order->where('admin_id', getUserId())->select(),
                'total' => $order->where('admin_id', getUserId())->count()
            ];
            return json($data);
        }
        //没有收到是请求数据得即返回视图
        return View::fetch();
    }

    public function data()
    {
        $shop = new \app\admin\model\Shop();
        $data = [
            'rows' => $shop->select(),
            'total' => $shop->count()
        ];
        return json($data);
    }

    public function shop_config(): string
    {
        $config = new ShopConfig();
        $data = $config->where('admin_id', getUserId())->find();
        if (empty($data)) {
            $domain = request()->domain();
            return View::fetch('activation', ['domain' => $domain]);
        }
        //获取当前访问地址
        $res = [
            'data' => $data,
            'host' => request()->domain() . '/shop/' . $data['web_site_code'],
        ];
        return View::fetch('', ['data' => $res]);
    }

    /**
     * @return Json
     * @throws DataNotFoundException
     * @throws DbException
     * @throws ModelNotFoundException
     */
    public function check(): Json
    {
        $input = input('code', null);
        if (empty($input)) {
            return returnJson(201, '请输入地址');
        }
        $config = new ShopConfig();
        $data = $config->where('web_site_code', $input)->find();
        if (!empty($data)) {
            return returnJson(201, '地址不可用');
        }
        return returnJson(200, '地址可用');
    }

    public function create()
    {
        $input = input();
        $shop = new ShopConfig();
        $user = $shop->where('admin_id', getUserId())->find();
        if (!empty($user)) {
            return returnJson(201, '您已激活');
        }
        $data = [
            'admin_id' => getUserId(),
            'web_site_code' => $input['web_site_code'],
            'web_site_name' => $input['web_site_name'],
            'web_site_logo' => $input['web_site_logo'] ?? '',
            'web_site_keywords' => $input['web_site_keywords'] ?? '',
            'web_site_description' => $input['web_site_description'] ?? '',
        ];
        $admin = new \app\admin\model\Admin();
        $admin = $admin->where('id', getUserId())->find();
        if ($admin->balance - 66 < 0) {
            return returnJson(201, '余额不足66元');
        }
        $shop->save($data);
        $admin->balance = $admin->balance - 66;
        $admin->save();
        return returnJson(200, '激活成功');
    }

    public function logo()
    {
        $shop = new ShopConfig();
        $config = $shop->where('admin_id', getUserId())->find();
        if (empty($config)) {
            return returnJson(201, '请先激活');
        }
        //获取上传的jpg，png图片
        $logo = request()->file('logo');
        if ($logo === null) {
            return returnJson(201, '请上传图片');
        }
        try {
            // 将文件信息转换为数组
            $fileData = [
                'image' => $logo
            ];
            validate(['image' => 'fileSize:102400|fileExt:jpg,png,jpeg'])->check($fileData);
            $path = Filesystem::disk('public')->putFile('uploads/shop/logo', $logo);
            $data = [
                'web_site_logo' => $path
            ];
            $shop->save($data);
            return returnJson(200, '上传成功');
        } catch (ValidateException $e) {
            return returnJson(201, $e->getMessage());
        }
    }

    public function upload()
    {
        //开始获取上传的三张图片并进行安全处理后放到存储目录下的shop
        $files = request()->file('image');
        dump($files);
        // 检查 $files 是否为 null 或单个文件
        if ($files === null) {
            $files = [];
        } elseif (!$files instanceof Countable) {
            $files = [$files];
        }
        if (count($files) > 5) {
            return returnJson(0, '最多上传5张图片');
        }
        // 允许的文件类型
        $allowedTypes = ['jpg', 'jpeg', 'png'];
        $allowedMimeTypes = ['image/jpeg', 'image/png'];
        // 保存文件
        $savedFiles = [];
        try {
            // 验证文件
            validate(['image' => 'fileSize:10240|fileExt:jpg,png,jpeg|image:200,200,jpg,png,jpeg'])
                ->check($files);

            foreach ($files as $file) {
                // 获取文件信息
                $fileName = $file->getOriginalName();
                $fileExtension = $file->getExtension();
                $fileMimeType = $file->getMime();

                // 调试输出文件信息
                echo "File name: " . $fileName . "<br>";
                echo "File extension: " . $fileExtension . "<br>";
                echo "File MIME type: " . $fileMimeType . "<br>";

                // 保存文件
                $path = Filesystem::disk('public')->putFile('uploads/shop', $file);
                if ($path) {
                    $savedFiles[] = $path;
                } else {
                    return json(['code' => 500, 'msg' => '文件保存失败']);
                }
            }
        } catch (ValidateException $e) {
            return json(['code' => 400, 'msg' => $e->getMessage()]);
        }

        // 将保存的文件路径组合成 JSON 格式
        $imgData = json_encode($savedFiles);

        // 保存到 shop 模型的 img 字段
        $shop = new ShopConfig();
        $shop->admin_id = getUserId();
        $shop->img = $imgData;
        $shop->save();
        return returnJson(200, '上传成功');
    }

    public function save()
    {
        $input = input();
        $shop = new ShopConfig();
        $config = $shop->where('admin_id', getUserId())->find();
        if (empty($config)) {
            return returnJson(201, '请先激活');
        }
        $data = [
            'web_site_name' => $input['web_site_title'],
            'web_site_keywords' => $input['web_site_keywords'],
            'web_site_description' => $input['web_site_description'],
        ];
        $save = $shop->where('admin_id', getUserId())->save($data);
        if ($save) {
            return returnJson(200, '保存成功');
        } else {
            return returnJson(400, '保存失败');
        }
    }

    public function order(): Json|string
    {
        $input = input();
        //判断是否存在或为true参数的data
        if (isset($input['data'])) {
            $order = new Order();
            $data = [
                'rows' => $order->where('admin_id', getUserId())->select(),
                'total' => $order->where('admin_id', getUserId())->count()
            ];
            return json($data);
        }
        //没有收到是请求数据得即返回视图
        return View::fetch();
    }
}