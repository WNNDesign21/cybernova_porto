<?php

use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    return response()->json([
        'system' => 'Enterprise Multi-Outlet POS & Financial Engine',
        'status' => 'ONLINE',
        'engine' => 'Laravel 11 + MySQL 8.0+',
        'database' => 'pos_enterprise'
    ]);
});
