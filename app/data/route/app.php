<?php

// 注册路由到News控制器的read操作
use think\facade\Route;

Route::any('shop/deliver/:id', 'Shop/deliver');
Route::any('shop/findOrder/:id', 'Shop/findOrder');
Route::any('shop/getGoods/:id', 'Shop/getGoods');