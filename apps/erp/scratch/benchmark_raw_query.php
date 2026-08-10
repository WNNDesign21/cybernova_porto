<?php
require __DIR__ . '/../vendor/autoload.php';
$app = require_once __DIR__ . '/../bootstrap/app.php';
$kernel = $app->make(Illuminate\Contracts\Console\Kernel::class);
$kernel->bootstrap();

use App\Models\SalesSummary;
use Illuminate\Support\Facades\DB;
use Carbon\Carbon;

$startDate = Carbon::parse('2026-02-01');
$endDate = Carbon::parse('2026-07-31');

echo "=== BENCHMARK ELOQUENT VS RAW QUERY BUILDER (6 BULAN DATA SALES) ===\n\n";

// 1. ELOQUENT MODEL LOAD
gc_collect_cycles();
$m0 = memory_get_usage();
$t0 = microtime(true);

$eloquentSales = SalesSummary::whereBetween('date', [$startDate->toDateString(), $endDate->toDateString()])
    ->with(['outlet', 'employee.user'])
    ->get();

$t1 = microtime(true);
$m1 = memory_get_usage();
$durationEloq = $t1 - $t0;
$memEloq = ($m1 - $m0) / 1024 / 1024;
echo "1. Eloquent Model Load:\n";
echo "   - Waktu  : " . number_format($durationEloq, 4) . " detik\n";
echo "   - Memori : " . number_format($memEloq, 2) . " MB\n";
echo "   - Jumlah : " . $eloquentSales->count() . " records\n\n";

// 2. RAW QUERY BUILDER LOAD
gc_collect_cycles();
$m2 = memory_get_usage();
$t2 = microtime(true);

$rawSales = DB::table('sales_summaries')
    ->join('outlets', 'sales_summaries.outlet_id', '=', 'outlets.id')
    ->leftJoin('employees', 'sales_summaries.employee_id', '=', 'employees.id')
    ->leftJoin('users', 'employees.user_id', '=', 'users.id')
    ->whereBetween('sales_summaries.date', [$startDate->toDateString(), $endDate->toDateString()])
    ->select([
        'sales_summaries.id',
        'sales_summaries.date',
        'sales_summaries.total_laba',
        'outlets.code as outlet_code',
        'outlets.name as outlet_name',
        'employees.employee_code',
        'users.name as user_name'
    ])
    ->get();

$t3 = microtime(true);
$m3 = memory_get_usage();
$durationRaw = $t3 - $t2;
$memRaw = ($m3 - $m2) / 1024 / 1024;
echo "2. Raw Query Builder (stdClass):\n";
echo "   - Waktu  : " . number_format($durationRaw, 4) . " detik\n";
echo "   - Memori : " . number_format($memRaw, 2) . " MB\n";
echo "   - Jumlah : " . $rawSales->count() . " records\n\n";

$timeImprovement = ($durationEloq - $durationRaw) / $durationEloq * 100;
$memSaving = $memEloq - $memRaw;
echo "Peningkatan Kecepatan : " . number_format($timeImprovement, 2) . "%\n";
echo "Penghematan Memori    : " . number_format($memSaving, 2) . " MB\n";
