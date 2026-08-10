<?php
require __DIR__ . '/../vendor/autoload.php';
$app = require_once __DIR__ . '/../bootstrap/app.php';
$kernel = $app->make(Illuminate\Contracts\Console\Kernel::class);
$kernel->bootstrap();

use Maatwebsite\Excel\Facades\Excel;
use App\Models\Employee;

$file21 = __DIR__ . '/../Kelengkapan Data/TRX 21 JUNI 2026.xlsx';
$array = Excel::toArray(new class implements \Maatwebsite\Excel\Concerns\ToArray {
    public function array(array $array) { return $array; }
}, $file21);

$rows = $array[0] ?? [];
$header = $rows[0] ?? [];

$empIdx = -1;
$priceIdx = -1;
$labaIdx = -1;
$inboxIdx = -1;

foreach ($header as $idx => $colName) {
    $colClean = strtolower(trim($colName));
    if ($colClean === 'id karyawan') {
        $empIdx = $idx;
    } elseif ($colClean === 'harga jual') {
        $priceIdx = $idx;
    } elseif ($colClean === 'laba') {
        $labaIdx = $idx;
    } elseif ($colClean === 'pesan inbox') {
        $inboxIdx = $idx;
    }
}

$dataRows = array_slice($rows, 1);
$employees = Employee::pluck('employee_code')->map(fn($c) => strtolower($c))->toArray();

$nullWithVal = 0;
$unknownEmp = [];

echo "Total rows: " . count($dataRows) . "\n";
foreach ($dataRows as $idx => $row) {
    $emp = isset($row[$empIdx]) ? trim($row[$empIdx]) : '';
    $price = isset($row[$priceIdx]) ? (float)$row[$priceIdx] : 0;
    $laba = isset($row[$labaIdx]) ? (float)$row[$labaIdx] : 0;
    $inbox = isset($row[$inboxIdx]) ? trim($row[$inboxIdx]) : '';

    $isEmpNull = empty($emp) || strtolower($emp) === '<null>';

    if ($isEmpNull) {
        if ($price > 0 || $laba > 0) {
            $nullWithVal++;
            if ($nullWithVal <= 10) {
                echo "Row " . ($idx + 2) . ": ID Karyawan is null/empty, HARGA JUAL=" . $price . ", LABA=" . $laba . ", PESAN INBOX=\"" . $inbox . "\"\n";
            }
        }
    } else {
        $cleanEmp = 'MS' . str_pad(preg_replace('/[^0-9]/', '', $emp), 3, '0', STR_PAD_LEFT);
        if (!in_array(strtolower($cleanEmp), $employees)) {
            $unknownEmp[$emp] = ($unknownEmp[$emp] ?? 0) + 1;
        }
    }
}

echo "Total rows with null/empty Employee but Price/Laba > 0: " . $nullWithVal . "\n";
echo "Unknown Employees and their occurrence counts (excluding null):\n";
print_r($unknownEmp);
