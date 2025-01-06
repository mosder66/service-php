<?php
// F:\develop\php\tp\index.php

namespace app\admin\enums;

define('ROOT_PATH', __DIR__);

class ProductEnum
{
    private static array $products = [];

    public static function loadProducts()
    {
        if (empty(self::$products)) {
            $json = app()->getRootPath() . 'products.json';
//            echo "尝试加载的产品配置文件路径: " . $json . PHP_EOL; // 打印文件路径
            if (file_exists($json)) {
                $data = json_decode(file_get_contents($json), true);
                self::$products = $data;
            } else {
                throw new \Exception('产品配置文件不存在');
            }
        }
    }

    public static function getAllProducts(): array
    {
        try {
            self::loadProducts();
        } catch (\Exception $e) {
            return [[$e->getMessage()]];
        }
        return self::$products;
    }

    public static function getProductsByType(string $type): array
    {
        try {
            self::loadProducts();
        } catch (\Exception $e) {
            return [];
        }
        return self::$products[$type] ?? [];
    }

    public static function getProduct(string $type, int $index): ?array
    {
        try {
            self::loadProducts();
        } catch (\Exception $e) {
            return null;
        }
        $products = self::getProductsByType($type);
        return $products[$index] ?? null;
    }

    public static function getProductByPriceAndType(string $type, int $price): ?array
    {
        try {
            self::loadProducts();
        } catch (\Exception $e) {
            return null;
        }
        $products = self::getProductsByType($type);
        foreach ($products as $product) {
            if ($product['price'] == $price) {
                return $product;
            }
        }
        return null;
    }

    // 新增方法
    public static function getMoneyProducts(): array
    {
        return self::getProductsByType('money');
    }

    public static function getCardProducts(): array
    {
        return self::getProductsByType('card');
    }

    public static function getVipProducts(): array
    {
        return self::getProductsByType('vip');
    }
}