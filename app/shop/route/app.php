<?php

use think\facade\Route;

Route::get('/:code', 'index/index');

Route::get('/:code/order', 'index/order');