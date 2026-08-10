<?php
require __DIR__ . '/../vendor/autoload.php';
$app = require_once __DIR__ . '/../bootstrap/app.php';
$kernel = $app->make(Illuminate\Contracts\Console\Kernel::class);
$kernel->bootstrap();

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Cache;

echo "=== DEBUG MISMATCH 2026-02-01 ===\n\n";

// 1. Cari reports pada tanggal 2026-02-01
$reports = DB::table('daily_sales_reports')->whereDate('date', '2026-02-01')->get();
echo "Reports pada 2026-02-01:\n";
foreach ($reports as $r) {
    echo "  ID: {$r->id} | Date: {$r->date} | Filename: {$r->filename}\n";
}

$reportIds = $reports->pluck('id')->toArray();

// 2. Query breakdown versi lama (dengan Join) untuk tanggal 2026-02-01
echo "\nBreakdown LAMA (dengan Join):\n";
$oldItems = DB::table('daily_sales_items')
    ->join('daily_sales_reports', 'daily_sales_items.daily_sales_report_id', '=', 'daily_sales_reports.id')
    ->whereIn('daily_sales_items.daily_sales_report_id', $reportIds)
    ->select(
        'daily_sales_reports.date',
        'daily_sales_items.sales_code',
        DB::raw("SUM(CASE WHEN daily_sales_items.type = 'IPOS_FINANCE' THEN daily_sales_items.laba ELSE 0.0 END) as ipos_laba"),
        DB::raw("SUM(CASE WHEN daily_sales_items.type = 'TRXX' THEN daily_sales_items.laba ELSE 0.0 END) as otomax_laba"),
        DB::raw("SUM(CASE WHEN daily_sales_items.type = 'TARIK_TUNAI' THEN daily_sales_items.laba ELSE 0.0 END) as tarik_tunai_laba")
    )
    ->groupBy('daily_sales_reports.date', 'daily_sales_items.sales_code')
    ->get();

foreach ($oldItems as $item) {
    echo "  Sales Code: {$item->sales_code} | IPOS: {$item->ipos_laba} | Otomax: {$item->otomax_laba} | TT: {$item->tarik_tunai_laba}\n";
}

// 3. Query breakdown versi baru (tanpa Join) untuk tanggal 2026-02-01
echo "\nBreakdown BARU (tanpa Join):\n";
$newItems = DB::table('daily_sales_items')
    ->whereIn('daily_sales_report_id', $reportIds)
    ->select(
        'daily_sales_report_id',
        'sales_code',
        DB::raw("SUM(CASE WHEN type = 'IPOS_FINANCE' THEN laba ELSE 0.0 END) as ipos_laba"),
        DB::raw("SUM(CASE WHEN type = 'TRXX' THEN laba ELSE 0.0 END) as otomax_laba"),
        DB::raw("SUM(CASE WHEN type = 'TARIK_TUNAI' THEN laba ELSE 0.0 END) as tarik_tunai_laba")
    )
    ->groupBy('daily_sales_report_id', 'sales_code')
    ->get();

foreach ($newItems as $item) {
    echo "  Report ID: {$item->daily_sales_report_id} | Sales Code: {$item->sales_code} | IPOS: {$item->ipos_laba} | Otomax: {$item->otomax_laba} | TT: {$item->tarik_tunai_laba}\n";
}

// 4. Periksa isi Cache untuk report IDs tersebut
echo "\nIsi Cache:\n";
foreach ($reportIds as $id) {
    $cached = Cache::get("ledger_breakdown_rep_{$id}");
    echo "  Report ID {$id} Cache: " . ($cached !== null ? "ADA (Count: " . count($cached) . ")" : "KOSONG") . "\n";
    if ($cached) {
        foreach ($cached as $c) {
            // Jika didefinisikan lewat model, isinya object/array
            $code = is_array($c) ? $c['sales_code'] : $c->sales_code;
            $ipos = is_array($c) ? $c['ipos_laba'] : $c->ipos_laba;
            $tt = is_array($c) ? $c['tarik_tunai_laba'] : $c->tarik_tunai_laba;
            echo "    - Code: {$code} | IPOS: {$ipos} | TT: {$tt}\n";
        }
    }
}
