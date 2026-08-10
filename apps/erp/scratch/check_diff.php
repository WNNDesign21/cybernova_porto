<?php
require __DIR__ . '/../vendor/autoload.php';
$app = require_once __DIR__ . '/../bootstrap/app.php';
$kernel = $app->make(Illuminate\Contracts\Console\Kernel::class);
$kernel->bootstrap();

use App\Models\SalesSummary;
use App\Models\DailySalesItem;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;

$startDate = Carbon::parse('2026-02-01');
$endDate = Carbon::parse('2026-02-28');

$service = new \App\Services\FinancialLedgerService(new \App\Services\FinancialReportService());
$resNew = $service->getLedgerData('monthly', 2026, $startDate, $endDate, 2, 2026, null, null, null, '', 'all', 1, 5000);

function getLedgerDataOld($startDate, $endDate) {
    $ledgerEntries = [];
    $qRawSales = SalesSummary::whereBetween('date', [$startDate->toDateString(), $endDate->toDateString()])
        ->with(['outlet', 'employee']);
    $rawSales = $qRawSales->get();

    $rawBreakdowns = DailySalesItem::join('daily_sales_reports', 'daily_sales_items.daily_sales_report_id', '=', 'daily_sales_reports.id')
        ->whereBetween('daily_sales_reports.date', [$startDate->toDateString(), $endDate->toDateString()])
        ->select(
            'daily_sales_reports.date',
            'daily_sales_items.sales_code',
            DB::raw("SUM(CASE WHEN daily_sales_items.type = 'IPOS_FINANCE' THEN daily_sales_items.laba ELSE 0.0 END) as ipos_laba"),
            DB::raw("SUM(CASE WHEN daily_sales_items.type = 'TRXX' THEN daily_sales_items.laba ELSE 0.0 END) as otomax_laba"),
            DB::raw("SUM(CASE WHEN daily_sales_items.type = 'TARIK_TUNAI' THEN daily_sales_items.laba ELSE 0.0 END) as tarik_tunai_laba")
        )
        ->groupBy('daily_sales_reports.date', 'daily_sales_items.sales_code')
        ->get();

    $registeredCodes = \App\Models\Employee::whereNotNull('employee_code')
        ->pluck('employee_code')
        ->map(fn ($c) => strtolower(trim($c)))
        ->flip()
        ->toArray();

    $breakdowns = [];
    foreach ($rawBreakdowns as $item) {
        $dateStr  = $item->date instanceof Carbon ? $item->date->toDateString() : Carbon::parse($item->date)->toDateString();
        $origCode = strtolower(trim($item->sales_code));
        $empCode  = isset($registeredCodes[$origCode]) ? $origCode : 'ms000';
        $key      = $dateStr . '_' . $empCode;

        if (!isset($breakdowns[$key])) {
            $breakdowns[$key] = ['ipos_laba' => 0.0, 'otomax_laba' => 0.0, 'tarik_tunai_laba' => 0.0];
        }
        $breakdowns[$key]['ipos_laba']       += (float) $item->ipos_laba;
        $breakdowns[$key]['otomax_laba']      += (float) $item->otomax_laba;
        $breakdowns[$key]['tarik_tunai_laba'] += (float) $item->tarik_tunai_laba;
    }

    foreach ($rawSales as $sale) {
        $empCode  = strtolower(trim($sale->employee->employee_code ?? ''));
        $key      = $sale->date->toDateString() . '_' . $empCode;
        $bd       = $breakdowns[$key] ?? null;

        $iposVal       = $bd ? (float) $bd['ipos_laba']        : 0.0;
        $otomaxVal     = $bd ? (float) $bd['otomax_laba']      : 0.0;
        $tarikTunaiVal = $bd ? (float) $bd['tarik_tunai_laba'] : 0.0;
        $lainVal       = ($iposVal == 0 && $otomaxVal == 0 && $tarikTunaiVal == 0) ? (float) $sale->total_laba : 0.0;

        $ledgerEntries[] = [
            'date'               => $sale->date->toDateString(),
            'type'               => 'inflow',
            'category'           => 'Penerimaan Penjualan',
            'reference'          => 'SALES-' . $sale->outlet->code,
            'description'        => 'Omzet Harian Outlet ' . $sale->outlet->name,
            'amount'             => $iposVal + $otomaxVal + $tarikTunaiVal + $lainVal,
            'ipos_amount'        => $iposVal,
            'otomax_amount'      => $otomaxVal,
            'tarik_tunai_amount' => $tarikTunaiVal,
            'lain_amount'        => $lainVal,
            'brand_and_category' => 'OMSET',
            'allocation'         => $sale->outlet->name,
        ];
    }
    return $ledgerEntries;
}

$resOld = getLedgerDataOld($startDate, $endDate);

$oldMapped = [];
foreach ($resOld as $o) {
    // Tambahkan info amounts agar key-nya unik
    $key = $o['date'] . '_' . $o['reference'] . '_' . number_format($o['amount'], 2);
    $oldMapped[$key] = $o;
}

$newMapped = [];
foreach ($resNew['entries'] as $n) {
    if ($n['type'] !== 'inflow') continue;
    $key = $n['date'] . '_' . $n['reference'] . '_' . number_format($n['amount'], 2);
    $newMapped[$key] = $n;
}

echo "Old Mapped Inflow Count (Unique): " . count($oldMapped) . "\n";
echo "New Mapped Inflow Count (Unique): " . count($newMapped) . "\n\n";

ksort($oldMapped);
ksort($newMapped);

$mismatches = 0;
foreach ($oldMapped as $key => $oldVal) {
    if (!isset($newMapped[$key])) {
        echo "Missing Key in New: {$key}\n";
        $mismatches++;
        if ($mismatches > 5) break;
        continue;
    }
    $newVal = $newMapped[$key];
    $diffs = [];
    foreach ($oldVal as $k => $v) {
        if (is_numeric($v)) {
            if (abs((float)$newVal[$k] - (float)$v) > 0.001) {
                $diffs[] = "$k: (Old) $v != (New) {$newVal[$k]}";
            }
        } else {
            if ($newVal[$k] !== $v) {
                $diffs[] = "$k: (Old) $v != (New) {$newVal[$k]}";
            }
        }
    }
    if (!empty($diffs)) {
        echo "Mismatch on Key {$key}:\n  " . implode("\n  ", $diffs) . "\n";
        $mismatches++;
        if ($mismatches > 5) break;
    }
}

if ($mismatches === 0 && count($oldMapped) === count($newMapped)) {
    echo "STATUS VALIDASI: 100% SUKSES! Seluruh data ledger terkomparasi dengan sempurna dan identik.\n";
} else {
    echo "STATUS VALIDASI: GAGAL! Ditemukan perbedaan.\n";
}
