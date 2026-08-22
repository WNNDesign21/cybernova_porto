<?php

use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Auth;

// Redirect root to login or dashboard
Route::get('/', function () {
    if (Auth::check()) {
        return redirect()->route('dashboard');
    }
    return redirect()->route('login')->withHeaders([
        'Cache-Control' => 'no-cache, no-store, max-age=0, must-revalidate',
        'Pragma' => 'no-cache',
        'Expires' => 'Sat, 01 Jan 2000 00:00:00 GMT'
    ]);
});

// Login Route
Route::get('/login', function () {
    if (Auth::check()) {
        return redirect()->route('dashboard');
    }
    return view('auth.login');
})->name('login');

// Direct Native Sandbox Login Handler
Route::post('/login-sandbox', function (\Illuminate\Http\Request $request) {
    $guestName = $request->input('name', 'WNN Nurrahmansyah');
    $guestEmail = $request->input('email', 'WNNurrahmansyah21@gmail.com');

    $user = \App\Models\User::whereIn('role', ['owner', 'Pemilik', 'Direksi'])->first() ?? \App\Models\User::first();
    if ($user) {
        session([
            'sandbox_guest' => [
                'id'       => 'guest_' . time(),
                'name'     => $guestName,
                'email'    => $guestEmail,
                'role'     => 'Demo Owner (Sandbox)',
                'provider' => 'Guest Sandbox SSO'
            ]
        ]);

        Auth::login($user);
        session()->regenerate();

        try {
            $ip = $request->ip() ?? '127.0.0.1';
            $entry = [
                'id'               => uniqid('sentinel_', true),
                'timestamp'        => time(),
                'datetime'         => now()->toIso8601String(),
                'ip'               => $ip,
                'domain'           => 'erp.cybernovadev.my.id',
                'method'           => 'POST',
                'path'             => '/dashboard',
                'status'           => 200,
                'action'           => 'LOGIN_SSO',
                'model'            => 'Authentication',
                'summary'          => "Pengunjung \"{$guestName}\" ({$guestEmail}) berhasil masuk ke demo sandbox sebagai Owner",
                'changes'          => [
                    'user_name'    => $guestName,
                    'user_email'   => $guestEmail,
                    'provider'     => 'Guest Sandbox SSO',
                    'logged_in_at' => now()->toIso8601String(),
                ],
                'user'             => [
                    'id'       => 'guest_' . time(),
                    'name'     => $guestName,
                    'email'    => $guestEmail,
                    'provider' => 'sandbox_sso',
                    'role'     => 'Demo Owner',
                ],
                'session_id'       => substr(session()->getId() ?? 'guest', 0, 8),
                'user_agent'       => ['browser' => 'Chrome / Modern Browser', 'device' => 'Desktop / Laptop', 'os' => 'Windows'],
                'raw_user_agent'   => substr($request->userAgent() ?? '', 0, 200),
                'location'         => ['city' => 'Central Jakarta', 'region' => 'Jakarta', 'country' => 'Indonesia', 'country_code' => 'ID', 'isp' => 'ISP Indonesia'],
                'is_threat'        => false,
                'threat_type'      => 'normal',
                'response_time_ms' => 15.0,
            ];

            $logDir = storage_path('sentinel_logs');
            if (!is_dir($logDir)) {
                mkdir($logDir, 0755, true);
            }
            @file_put_contents($logDir . DIRECTORY_SEPARATOR . 'access_' . date('Y-m-d') . '.jsonl', json_encode($entry) . "\n", FILE_APPEND | LOCK_EX);
        } catch (\Throwable $e) {}

        return redirect()->route('dashboard');
    }

    return redirect()->route('login');
});

// Unified Dashboard Route with Role-based redirection
Route::middleware(['auth', 'system.access'])->group(function () {
    Route::get('/dashboard', function () {
        $user = Auth::user();
        if ($user->isOwner() || $user->role === 'DEP DIREKTUR') {
            return view('owner.dashboard');
        }
        if ($user->isManager()) {
            return view('manager.dashboard');
        }
        return view('employee.dashboard');
    })->name('dashboard');

    Route::get('/profile', fn() => view('profile'))->name('profile');
    Route::get('/owner/security-monitoring', fn() => view('owner.security_monitoring'))->name('owner.security-monitoring');

    // Owner Modules
    Route::get('/owner/finance', fn() => view('owner.finance'))->name('owner.finance');
    Route::get('/owner/finance/ledger', fn() => view('owner.finance_ledger'))->name('owner.finance.ledger');
    Route::get('/owner/finance/profit-loss', fn() => view('owner.finance_profit_loss'))->name('owner.finance.profit-loss');
    Route::get('/owner/finance/report', fn() => view('owner.finance_report'))->name('owner.finance.report');
    Route::get('/owner/finance/expense-master', fn() => view('owner.finance_expense_master'))->name('owner.finance.expense-master');
    Route::get('/owner/finance/expense-limits', fn() => view('owner.finance_expense_limits'))->name('owner.finance.expense-limits');
    Route::get('/owner/finance/brand-expense-limits', fn() => view('owner.finance_brand_expense_limits'))->name('owner.finance.brand-expense-limits');
    Route::get('/owner/kpi', fn() => view('owner.kpi'))->name('owner.kpi');
    Route::get('/owner/approvals', fn() => view('owner.approvals'))->name('owner.approvals');
    Route::get('/manager/approvals', fn() => view('manager.approvals'))->name('manager.approvals');
    Route::get('/approvals/expense', fn() => view('shared.approvals-expense'))->name('approvals.expense');
    Route::get('/owner/attendance-approvals', fn() => view('owner.attendance-approvals'))->name('owner.attendance-approvals');
    Route::get('/owner/attendance-recap', fn() => view('owner.attendance-recap'))->name('owner.attendance-recap');
    Route::get('/owner/payroll', fn() => view('owner.payroll'))->name('owner.payroll');
    Route::get('/payroll/print-slip', [\App\Http\Controllers\PayrollPrintController::class, 'printSlips'])->name('owner.payroll.print');
    Route::get('/owner/employees', fn() => view('owner.employees'))->name('owner.employees');
    Route::get('/owner/employee-mutations', fn() => view('owner.employee-mutations'))->name('owner.employee-mutations');
    Route::get('/owner/mutation-approvals', fn() => view('owner.mutation-approvals'))->name('owner.mutation-approvals');
    Route::get('/owner/mutation-flow-config', fn() => view('owner.mutation-flow-config'))->name('owner.mutation-flow-config');
    Route::get('/owner/users', fn() => view('owner.users'))->name('owner.users');
    Route::get('/owner/positions', fn() => view('owner.positions'))->name('owner.positions');
    Route::get('/owner/departments', fn() => view('owner.departments'))->name('owner.departments');
    Route::get('/owner/shifts', fn() => view('owner.shifts'))->name('owner.shifts');
    Route::get('/owner/attendance-settings', fn() => view('owner.attendance-settings'))->name('owner.attendance-settings');
    Route::get('/owner/outlets', fn() => view('owner.outlets'))->name('owner.outlets');
    Route::get('/owner/outlet-targets', fn() => view('owner.outlet_targets'))->name('owner.outlet-targets');
    Route::get('/owner/upload-report/ipos', fn() => view('owner.upload-report-ipos-laba'))->name('owner.upload-report-ipos');
    Route::get('/owner/upload-report/ipos-laba', fn() => view('owner.upload-report-ipos-laba'))->name('owner.upload-report-ipos-laba');
    Route::get('/owner/upload-report/ipos-detail', fn() => view('owner.upload-report-ipos-detail'))->name('owner.upload-report-ipos-detail');
    Route::get('/owner/performance-sales', fn() => view('owner.performance-sales'))->name('owner.performance-sales');
    Route::get('/owner/performance-product', fn() => view('owner.performance-product'))->name('owner.performance-product');
    Route::get('/owner/system-access', fn() => view('owner.system_access'))->name('owner.system-access');
    Route::get('/owner/upload-report/otomax', fn() => view('owner.upload-report-otomax'))->name('owner.upload-report-otomax');
    Route::get('/owner/upload-report/tarik-tunai', fn() => view('owner.upload-report-tarik-tunai'))->name('owner.upload-report-tarik-tunai');
    Route::get('/owner/upload-report/other-income', fn() => view('owner.upload-report-other-income'))->name('owner.upload-report-other-income');
    Route::get('/owner/product-catalogs', fn() => view('owner.product_catalogs'))->name('owner.product-catalogs');
    Route::get('/owner/product-catalogs/template', function () {
        return app(\App\Livewire\Owner\ProductCatalogList::class)->downloadTemplate();
    })->name('product-catalog.template');
    Route::get('/owner/suppliers/template', function () {
        return app(\App\Livewire\Owner\ExpenseMasterManager::class)->downloadSupplierTemplate();
    })->name('supplier.template');
    // Asset Management (Akses dikontrol oleh AssetPermissionService per jabatan)
    Route::get('/assets', fn() => view('asset-management'))->name('assets.index');

    // Manager Modules (Kepala Toko / Store Manager)
    Route::get('/manager/finance', fn() => view('manager.finance'))->name('manager.finance');
    Route::get('/manager/approvals', fn() => view('manager.approvals'))->name('manager.approvals');
    Route::get('/manager/attendance-approvals', fn() => view('manager.attendance-approvals'))->name('manager.attendance-approvals');
    Route::get('/manager/mutation-approvals', fn() => view('owner.mutation-approvals'))->name('manager.mutation-approvals');

    // Employee Modules
    Route::get('/employee/payslip', fn() => view('employee.payslip'))->name('employee.payslip');
    Route::get('/employee/expense-request', fn() => view('employee.expense_request'))->name('employee.expense_request');
    Route::get('/employee/attendance', fn() => view('employee.attendance'))->name('employee.attendance');
    Route::get('/employee/attendance-history', fn() => view('employee.attendance_history'))->name('employee.attendance_history');
    Route::get('/employee/forgot-attendance', fn() => view('employee.forgot-attendance'))->name('employee.forgot-attendance');
    Route::get('/employee/sick-attendance', fn() => view('employee.sick-attendance'))->name('employee.sick-attendance');
    Route::get('/employee/leave-attendance', fn() => view('employee.leave-attendance'))->name('employee.leave-attendance');

    // ─── Leave Management ───────────────────────────────────────────────────────
    Route::get('/owner/leave', fn() => view('owner.leave'))->name('owner.leave');
    Route::get('/owner/leave/settings', fn() => view('owner.leave-settings'))->name('owner.leave.settings');
    Route::get('/manager/leave', fn() => view('manager.leave'))->name('manager.leave');
    Route::get('/employee/leave', fn() => view('employee.leave'))->name('employee.leave');

    // Stock Opname Harian
    Route::get('/employee/stock-opname', fn() => view('employee.stock-opname'))->name('employee.stock-opname');
    Route::get('/owner/stock-opname', fn() => view('owner.stock-opname'))->name('owner.stock-opname');
    Route::get('/approvals/stock-opname', fn() => view('shared.approvals-stock-opname'))->name('approvals.stock-opname');

    // Universal Approval Engine Routes
    Route::get('/owner/approval-flows', fn() => view('owner.approval-flows'))->name('owner.approval-flows');
    Route::get('/employee/purchase-requests', fn() => view('employee.purchase-requests'))->name('employee.purchase-requests');
    Route::get('/approvals/purchase', fn() => view('employee.purchase-approval-inbox'))->name('approvals.purchase');
    Route::get('/employee/recruitment-requests', fn() => view('employee.recruitment-requests'))->name('employee.recruitment-requests');
    Route::get('/approvals/recruitment-request', fn() => view('employee.recruitment-requests'))->name('approvals.recruitment-request');
    Route::get('/approvals/recruitment', fn() => view('employee.recruitment-approval-inbox'))->name('approvals.recruitment');

    // Keluh Kesah
    Route::get('/employee/complaints', fn() => view('employee.complaints'))->name('employee.complaints');
    Route::get('/complaints/inbox', fn() => view('shared.complaint-inbox'))->name('complaints.inbox');
    Route::get('/owner/complaints', fn() => view('owner.complaints'))->name('owner.complaints');

    // Kunjungan Sales Area
    Route::get('/employee/sales-visit', fn() => view('employee.sales_visit'))->name('employee.sales-visit');
    Route::get('/cs/sales-visit', function() {
        return view('shared.sales_visit_cs');
    })->name('cs.sales-visit');

    Route::get('/owner/sales-visit', fn() => view('owner.sales_visit_approval'))->name('owner.sales-visit');

    Route::get('/approvals/sales-visit', function() {
        $user = Auth::user();
        if ($user) {
            $posId = $user->employee?->position_id;
            $flow = \App\Models\ApprovalFlow::where('module', 'sales_visit')->where('is_active', true)->first();

            $isCS = $user->role === 'cs' || ($user->employee && str_contains(strtolower($user->employee->position?->title ?? ''), 'customer service'));
            $isCsDelegate = false;

            if ($flow) {
                if ($flow->cs_delegate_user_id && $flow->cs_delegate_user_id == $user->id) {
                    $isCsDelegate = true;
                }
                if ($flow->cs_delegate_position_id && $posId && $flow->cs_delegate_position_id == $posId) {
                    $isCsDelegate = true;
                }
            }

            if ($isCS || $isCsDelegate) {
                abort(403, 'Akses Ditolak. Customer Service dan Delegasinya hanya berhak mengakses Inbox Validasi CS di /cs/sales-visit.');
            }
        }
        return view('shared.approvals-sales-visit');
    })->name('approvals.sales-visit');

    // Secure Database Downloader via Web (Direct Export to SQL)
    Route::get('/owner/db/backup-export-sql', function () {
        $user = Auth::user();
        if (!$user || (strtoupper($user->role) !== 'OWNER' && strtoupper($user->role) !== 'DIREKTUR' && strtoupper($user->role) !== 'DIRECTOR')) {
            abort(403, 'Akses ditolak. Hanya Owner / Direktur yang memiliki akses ini. Peran Anda: ' . ($user ? $user->role : 'Guest'));
        }

        $filename = 'msb_database_' . date('Y-m-d_H-i-s') . '.sql';
        $path = storage_path($filename);

        $dbName = env('DB_DATABASE');
        $dbUser = env('DB_USERNAME');
        $dbPass = env('DB_PASSWORD');
        $dbHost = env('DB_HOST', '127.0.0.1');
        $dbPort = env('DB_PORT', '3306');

        // Gunakan mysqldump untuk melakukan export database lengkap
        // Windows (mysqldump biasanya ada di path xampp) dan Linux (tersedia global)
        $command = "mysqldump --host={$dbHost} --port={$dbPort} --user={$dbUser} --password='{$dbPass}' {$dbName} > {$path} 2>&1";
        
        // Coba jalankan shell command
        $output = [];
        $returnVar = 0;
        try {
            exec($command, $output, $returnVar);
        } catch (\Exception $e) {
            $returnVar = -1;
        }

        // Jika exec gagal (karena mysqldump tidak ada di path / error password), gunakan fallback Laravel DB select
        if ($returnVar !== 0 || !file_exists($path) || filesize($path) === 0) {
            // Hapus file sisa jika kosong / error
            if (file_exists($path)) {
                unlink($path);
            }

            try {
                // Konfigurasi PHP Memory & Time Limit khusus untuk backup data besar
                ini_set('memory_limit', '512M');
                set_time_limit(300); // 5 Menit

                $dbName = env('DB_DATABASE');
                $tablesRaw = DB::select("SHOW TABLES");
                $tables = [];
                $key = "Tables_in_" . $dbName;
                foreach ($tablesRaw as $tObj) {
                    $tArr = (array) $tObj;
                    if (isset($tArr[$key])) {
                        $tables[] = $tArr[$key];
                    } else {
                        $tables[] = reset($tArr);
                    }
                }

                // Gunakan mode stream penulisan file langsung (tidak disimpan di RAM variabel)
                $handle = fopen($path, 'w+');
                fwrite($handle, "-- Database Backup Fallback Stream" . PHP_EOL . "-- Date: " . date('Y-m-d H:i:s') . PHP_EOL . PHP_EOL);

                // Tabel yang berisi data transaksi sangat besar dan sering membuat timeout
                // Kita bisa skip/abaikan tabel data besar ini demi kecepatan backup konfigurasi & master data utama
                $skipTables = ['daily_sales_items', 'attendances', 'attendance_histories', 'audit_logs'];

                foreach ($tables as $table) {
                    if (in_array($table, $skipTables)) {
                        fwrite($handle, "-- Table `{$table}` skipped to prevent server timeout --" . PHP_EOL . PHP_EOL);
                        continue;
                    }

                    // Skema Create Table
                    $createObj = DB::select("SHOW CREATE TABLE `{$table}`");
                    $createSql = (array) $createObj[0];
                    
                    $createTableKey = 'Create Table';
                    if (!isset($createSql[$createTableKey])) {
                        $keys = array_keys($createSql);
                        $createTableKey = $keys[1] ?? $keys[0];
                    }

                    fwrite($handle, "DROP TABLE IF EXISTS `{$table}`;" . PHP_EOL);
                    fwrite($handle, $createSql[$createTableKey] . ";" . PHP_EOL . PHP_EOL);

                    // Isi Data Table secara bertahap (Chunking) untuk menghindari memory limit exhausted
                    DB::table($table)->orderBy(DB::raw('1'))->chunk(2000, function ($rows) use ($handle, $table) {
                        foreach ($rows as $row) {
                            $rowArray = (array) $row;
                            $columns = array_map(function($c) { return "`{$c}`"; }, array_keys($rowArray));
                            $values = array_map(function($v) {
                                if (is_null($v)) return 'NULL';
                                return "'" . addslashes($v) . "'";
                            }, array_values($rowArray));

                            fwrite($handle, "INSERT INTO `{$table}` (" . implode(', ', $columns) . ") VALUES (" . implode(', ', $values) . ");" . PHP_EOL);
                        }
                    });
                    
                    fwrite($handle, PHP_EOL . PHP_EOL);
                }

                fclose($handle);
            } catch (\Exception $e) {
                if (isset($handle) && is_resource($handle)) {
                    fclose($handle);
                }
                return response('Gagal memproses backup database stream. Error: ' . $e->getMessage() . ' | Line: ' . $e->getLine(), 500);
            }
        }

        if (file_exists($path) && filesize($path) > 0) {
            return response()->download($path)->deleteFileAfterSend(true);
        }

        return response('Gagal memproses backup database. File tidak ditemukan.', 500);
    })->name('owner.db-download');
});

// Endpoint Internal Telemetri Navigasi SPA Livewire ERP
Route::post('/api/internal/page-hit', function (\Illuminate\Http\Request $request) {
    try {
        $ip = $request->ip() ?? '127.0.0.1';
        $path = '/' . ltrim($request->input('path', '/'), '/');
        $session = $request->hasSession() ? $request->session() : null;
        $guest = $session?->get('sandbox_guest');
        $user = $request->user();

        $effectiveUser = null;
        if ($guest && !empty($guest['name'])) {
            $effectiveUser = [
                'id'       => $guest['id'] ?? 'guest',
                'name'     => $guest['name'],
                'email'    => $guest['email'] ?? '',
                'role'     => $guest['role'] ?? 'Demo Owner (Sandbox)',
                'provider' => $guest['provider'] ?? 'Google SSO Official',
            ];
        } elseif ($user) {
            $effectiveUser = [
                'id'    => $user->id,
                'name'  => $user->name,
                'email' => $user->email,
                'role'  => $user->role ?? 'Owner / Internal',
            ];
        }

        $entry = [
            'id'               => uniqid('sentinel_', true),
            'timestamp'        => time(),
            'datetime'         => now()->toIso8601String(),
            'ip'               => $ip,
            'domain'           => 'erp.cybernovadev.my.id',
            'method'           => 'GET',
            'path'             => $path,
            'status'           => 200,
            'action'           => 'VIEW',
            'model'            => '',
            'summary'          => "Mengakses menu {$path}",
            'changes'          => null,
            'user'             => $effectiveUser,
            'session_id'       => substr($session?->getId() ?? 'guest', 0, 8),
            'user_agent'       => ['browser' => 'Chrome / Modern Browser', 'device' => 'Desktop / Laptop', 'os' => 'Windows'],
            'raw_user_agent'   => substr($request->userAgent() ?? '', 0, 200),
            'location'         => ['city' => 'Central Jakarta', 'region' => 'Jakarta', 'country' => 'Indonesia', 'country_code' => 'ID', 'isp' => 'ISP Indonesia'],
            'is_threat'        => false,
            'threat_type'      => 'normal',
            'response_time_ms' => 10.0,
        ];

        $logDir = storage_path('sentinel_logs');
        if (!is_dir($logDir)) {
            mkdir($logDir, 0755, true);
        }
        @file_put_contents($logDir . DIRECTORY_SEPARATOR . 'access_' . date('Y-m-d') . '.jsonl', json_encode($entry) . "\n", FILE_APPEND | LOCK_EX);
    } catch (\Throwable $e) {}

    return response()->json(['status' => 'ok']);
});

Route::get('/logout', function () {
    $sessionId = request()->session()->getId();
    $userDbPath = $sessionId ? storage_path('sandbox_db' . DIRECTORY_SEPARATOR . 'sandbox_' . md5($sessionId) . '.sqlite') : null;

    try {
        Auth::logout();
        request()->session()->invalidate();
        request()->session()->regenerateToken();
    } catch (\Throwable $e) {
        // Fallback safe ignore
    }

    // Bersihkan file database sandbox untuk sesi ini setelah auth session di-logout
    if ($userDbPath && \Illuminate\Support\Facades\File::exists($userDbPath)) {
        @unlink($userDbPath);
    }

    return redirect()->route('login')->withHeaders([
        'Cache-Control' => 'no-cache, no-store, max-age=0, must-revalidate',
        'Pragma' => 'no-cache',
        'Expires' => 'Sat, 01 Jan 2000 00:00:00 GMT'
    ]);
})->name('logout');
