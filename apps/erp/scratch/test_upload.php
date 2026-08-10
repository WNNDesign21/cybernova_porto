<?php
require __DIR__ . '/../vendor/autoload.php';
$app = require_once __DIR__ . '/../bootstrap/app.php';
$kernel = $app->make(Illuminate\Contracts\Console\Kernel::class);
$kernel->bootstrap();

use Livewire\Features\SupportFileUploads\TemporaryUploadedFile;
use Illuminate\Http\UploadedFile;

// Clear past records to test clean
use App\Models\DailySalesReport;
use App\Models\DailySalesItem;
use App\Models\SalesSummary;

echo "=== BOOTSTRAP TEST UPLOAD ===\n";

// Get the component class by reading the blade file
$viewPath = __DIR__ . '/../resources/views/components/owner/daily-report-upload.blade.php';
$content = file_get_contents($viewPath);

$openTag = '<' . '?php';
$closeTag = '?' . '>';

// Find position of open and close tags
$startPos = strpos($content, $openTag);
$endPos = strpos($content, $closeTag, $startPos);

if ($startPos !== false && $endPos !== false) {
    $phpCode = substr($content, $startPos + strlen($openTag), $endPos - $startPos - strlen($openTag));
    // Prepend return to get the instance from include
    $phpCode = str_replace('new class extends Component', 'return new class extends Component', $phpCode);
    // Write it to a temp php file to include it
    $tempFile = __DIR__ . '/temp_component.php';
    file_put_contents($tempFile, "<?php\n" . $phpCode);
    
    // Include and instantiate the anonymous class
    $component = include $tempFile;
    @unlink($tempFile);
} else {
    die("Failed to find PHP block in component view.\n");
}

echo "Component class instantiated successfully: " . get_class($component) . "\n";

// Disable validation inside test if desired, but we can also set the rules or see what validation errors occurred.

// 1. Test with TRX 21 JUNI 2026.xlsx
$file21 = __DIR__ . '/../Kelengkapan Data/TRX 21 JUNI 2026.xlsx';
if (!file_exists($file21)) {
    die("File not found: $file21\n");
}

$uploadedFile = new UploadedFile($file21, 'TRX 21 JUNI 2026.xlsx', 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet', null, true);
$component->reportFile = $uploadedFile;

echo "Parsing TRX 21 JUNI 2026.xlsx...\n";
session()->forget(['error', 'success']);
$component->parsePreview();
if (session()->has('error')) {
    echo "Preview Error: " . session('error') . "\n";
}

echo "Preview results:\n";
echo "Report Date: " . $component->reportDate . "\n";
echo "Total Qty: " . $component->totalQty . "\n";
echo "Total Amount: " . $component->totalAmount . "\n";
echo "Total Laba: " . $component->totalLaba . "\n";
echo "Unregistered Employees: " . count($component->unregisteredEmployees) . "\n";

// Try to save report in a transaction that gets rolled back
DB::beginTransaction();
try {
    echo "Saving TRX 21 JUNI 2026.xlsx...\n";
    session()->forget(['error', 'success']);
    $component->saveReport();
    
    if (session()->has('error')) {
        echo "Save Error: " . session('error') . "\n";
    }
    
    $savedReport = DailySalesReport::where('filename', 'TRX 21 JUNI 2026.xlsx')->first();
    if ($savedReport) {
        echo "SUCCESS: Report saved to database.\n";
        echo "Items count in database: " . DailySalesItem::where('daily_sales_report_id', $savedReport->id)->count() . "\n";
        echo "Sum amount in database: " . DailySalesItem::where('daily_sales_report_id', $savedReport->id)->sum('amount') . "\n";
        echo "Sum laba in database: " . DailySalesItem::where('daily_sales_report_id', $savedReport->id)->sum('laba') . "\n";
        echo "Sales summaries updated: " . SalesSummary::where('date', $savedReport->date)->count() . "\n";
    } else {
        echo "FAILED: Report not found in database.\n";
    }
} catch (\Illuminate\Validation\ValidationException $e) {
    echo "Validation Exception: " . json_encode($e->errors()) . "\n";
} catch (\Exception $e) {
    echo "ERROR during saveReport: " . $e->getMessage() . "\n";
} finally {
    DB::rollBack();
}

// 2. Test with TRXX 11 JUNI.xlsx (Format Lama)
$file11 = __DIR__ . '/../Kelengkapan Data/TRXX 11 JUNI.xlsx';
if (file_exists($file11)) {
    $uploadedFile11 = new UploadedFile($file11, 'TRXX 11 JUNI.xlsx', 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet', null, true);
    $component->reportFile = $uploadedFile11;
    
    echo "\nParsing TRXX 11 JUNI.xlsx (Format Lama)...\n";
    session()->forget(['error', 'success']);
    $component->parsePreview();
    if (session()->has('error')) {
        echo "Preview Error: " . session('error') . "\n";
    }
    
    echo "Preview results:\n";
    echo "Report Date: " . $component->reportDate . "\n";
    echo "Total Qty: " . $component->totalQty . "\n";
    echo "Total Amount: " . $component->totalAmount . "\n";
    echo "Total Laba: " . $component->totalLaba . "\n";
    
    DB::beginTransaction();
    try {
        echo "Saving TRXX 11 JUNI.xlsx...\n";
        session()->forget(['error', 'success']);
        $component->saveReport();
        if (session()->has('error')) {
            echo "Save Error: " . session('error') . "\n";
        }
        
        $savedReport11 = DailySalesReport::where('filename', 'TRXX 11 JUNI.xlsx')->first();
        if ($savedReport11) {
            echo "SUCCESS: Old format report saved.\n";
            echo "Items count in database: " . DailySalesItem::where('daily_sales_report_id', $savedReport11->id)->count() . "\n";
        }
    } catch (\Illuminate\Validation\ValidationException $e) {
        echo "Validation Exception: " . json_encode($e->errors()) . "\n";
    } catch (\Exception $e) {
        echo "ERROR: " . $e->getMessage() . "\n";
    } finally {
        DB::rollBack();
    }
}
