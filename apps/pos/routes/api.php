<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\DynamicUiController;
use App\Http\Controllers\PosTransactionController;
use App\Http\Controllers\UsersController;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\PosDataController;
use App\Http\Controllers\MasterControlController;
use App\Http\Controllers\InventoryController;
use App\Http\Controllers\CategoryController;

Route::post('/auth/login', [AuthController::class, 'login']);
Route::get('/ui/schema', [DynamicUiController::class, 'getSchema']);
Route::get('/users', [UsersController::class, 'index']);
Route::post('/users', [UsersController::class, 'store']);

// Master Categories (Kategori Produk Dinamis)
Route::get('/categories', [CategoryController::class, 'index']);
Route::post('/categories', [CategoryController::class, 'store']);
Route::delete('/categories/{id}', [CategoryController::class, 'destroy']);

// Master Outlets (Kelola Cabang)
use App\Http\Controllers\OutletController;
Route::get('/outlets', [OutletController::class, 'index']);
Route::post('/outlets', [OutletController::class, 'store']);

// Real-Time Inventory Master
Route::get('/inventory/products', [InventoryController::class, 'index']);
Route::post('/inventory/products', [InventoryController::class, 'store']);
Route::post('/inventory/upload-image', [InventoryController::class, 'uploadImage']);

// Real-Time POS, Stock, Orders, & VOID
Route::get('/pos/products', [PosDataController::class, 'getProducts']);
Route::post('/pos/checkout', [PosDataController::class, 'executeCheckout']);
Route::get('/pos/orders', [PosDataController::class, 'getOrders']);
Route::post('/pos/void', [PosDataController::class, 'voidOrder']);
Route::get('/pos/stock', [PosDataController::class, 'getStock']);
Route::post('/pos/stock/mutate', [PosDataController::class, 'mutateStock']);

// Master Control Settings
Route::get('/master-control/settings', [MasterControlController::class, 'getSettings']);
Route::post('/master-control/settings', [MasterControlController::class, 'saveSettings']);

// Real-Time Finance, Journals & Balance Sheet
use App\Http\Controllers\FinanceController;
Route::get('/finance/journals', [FinanceController::class, 'getJournals']);
Route::get('/finance/reports', [FinanceController::class, 'getReports']);

// Real-Time Analytics & Audit Logs
use App\Http\Controllers\AnalyticsController;
Route::get('/analytics/outlets', [AnalyticsController::class, 'getOutletAnalytics']);
Route::get('/analytics/products', [AnalyticsController::class, 'getProductAnalytics']);
Route::get('/audit-logs', [AnalyticsController::class, 'getAuditLogs']);

// Dynamic Future-Proof RBAC Matrix Engine
use App\Http\Controllers\RbacController;
Route::get('/rbac/matrix', [RbacController::class, 'getMatrix']);
Route::get('/rbac/my-permissions', [RbacController::class, 'getUserPermissions']);
Route::post('/rbac/roles', [RbacController::class, 'saveRole']);
Route::delete('/rbac/roles/{id}', [RbacController::class, 'deleteRole']);
Route::post('/rbac/matrix', [RbacController::class, 'saveMatrix']);

// 🛡️ Sentinel Telemetry Endpoints
Route::post('/sentinel/audit', function (\Illuminate\Http\Request $request) {
    try {
        $body = $request->all();
        $ip = $request->ip() ?? '127.0.0.1';
        $entry = [
            'id'               => uniqid('sentinel_', true),
            'timestamp'        => time(),
            'datetime'         => now()->toIso8601String(),
            'ip'               => $ip,
            'domain'           => 'pos.cybernovadev.my.id',
            'method'           => $request->method(),
            'path'             => '/api/' . ltrim($request->path(), '/'),
            'status'           => 200,
            'action'           => $body['action'] ?? 'ACTION',
            'model'            => $body['model'] ?? 'POS Engine',
            'summary'          => $body['summary'] ?? 'Aktivitas pada sistem POS',
            'changes'          => $body['changes'] ?? null,
            'user'             => $body['user'] ?? null,
            'session_id'       => substr($request->header('X-Session-ID', 'pos_sess'), 0, 8),
            'user_agent'       => ['browser' => 'Chrome / Modern Browser', 'device' => 'Desktop / Laptop', 'os' => 'Windows'],
            'raw_user_agent'   => substr($request->userAgent() ?? '', 0, 200),
            'location'         => ['city' => 'Jakarta', 'region' => 'Jakarta', 'country' => 'Indonesia', 'country_code' => 'ID', 'isp' => 'ISP Indonesia'],
            'is_threat'        => false,
            'threat_type'      => 'normal',
            'response_time_ms' => 8.5,
        ];

        // Tulis ke kedua direktori log (ERP storage & POS storage)
        $dirs = [
            '/var/www/erp/storage/sentinel_logs',
            '/var/www/pos/storage/sentinel_logs',
            storage_path('sentinel_logs')
        ];
        foreach ($dirs as $dir) {
            if (!is_dir($dir)) {
                @mkdir($dir, 0777, true);
            }
            if (is_dir($dir)) {
                @file_put_contents($dir . DIRECTORY_SEPARATOR . 'access_' . date('Y-m-d') . '.jsonl', json_encode($entry) . "\n", FILE_APPEND | LOCK_EX);
                @chmod($dir . DIRECTORY_SEPARATOR . 'access_' . date('Y-m-d') . '.jsonl', 0666);
            }
        }
    } catch (\Throwable $e) {}

    return response()->json(['status' => 'success']);
});

Route::post('/sentinel/page-hit', function (\Illuminate\Http\Request $request) {
    try {
        $body = $request->all();
        $ip = $request->ip() ?? '127.0.0.1';
        $path = $body['path'] ?? '/pos';
        $user = $body['user'] ?? null;
        $userName = $user['name'] ?? 'Tamu (Guest)';
        $entry = [
            'id'               => uniqid('sentinel_', true),
            'timestamp'        => time(),
            'datetime'         => now()->toIso8601String(),
            'ip'               => $ip,
            'domain'           => 'pos.cybernovadev.my.id',
            'method'           => 'GET',
            'path'             => $path,
            'status'           => 200,
            'action'           => 'VIEW',
            'model'            => 'POS Terminal',
            'summary'          => "Pengguna {$userName} mengakses menu {$path}",
            'changes'          => null,
            'user'             => $user,
            'session_id'       => 'pos_' . substr(md5($ip), 0, 6),
            'user_agent'       => ['browser' => 'Chrome / Modern Browser', 'device' => 'Desktop / Laptop', 'os' => 'Windows'],
            'raw_user_agent'   => substr($request->userAgent() ?? '', 0, 200),
            'location'         => ['city' => 'Jakarta', 'region' => 'Jakarta', 'country' => 'Indonesia', 'country_code' => 'ID', 'isp' => 'ISP Indonesia'],
            'is_threat'        => false,
            'threat_type'      => 'normal',
            'response_time_ms' => 5.2,
        ];

        $dirs = [
            '/var/www/erp/storage/sentinel_logs',
            '/var/www/pos/storage/sentinel_logs',
            storage_path('sentinel_logs')
        ];
        foreach ($dirs as $dir) {
            if (!is_dir($dir)) {
                @mkdir($dir, 0777, true);
            }
            if (is_dir($dir)) {
                @file_put_contents($dir . DIRECTORY_SEPARATOR . 'access_' . date('Y-m-d') . '.jsonl', json_encode($entry) . "\n", FILE_APPEND | LOCK_EX);
                @chmod($dir . DIRECTORY_SEPARATOR . 'access_' . date('Y-m-d') . '.jsonl', 0666);
            }
        }
    } catch (\Throwable $e) {}

    return response()->json(['status' => 'success']);
});



