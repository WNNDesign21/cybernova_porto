<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('outlets', function (Blueprint $table) {
            $table->decimal('kpi_target_wook', 15, 2)->default(0)->after('target_monthly');
            $table->decimal('kpi_target_anti_gores', 15, 2)->default(0)->after('kpi_target_wook');
        });

        // Seed data from Excel if it exists
        $filePath = base_path('Kelengkapan Data/DASAR TARGET KPI TOKO PER HARI.xlsx');
        if (file_exists($filePath)) {
            try {
                $spreadsheet = \PhpOffice\PhpSpreadsheet\IOFactory::load($filePath);
                $sheet = $spreadsheet->getActiveSheet();
                $rows = $sheet->toArray(null, true, true, true);
                
                $clean = function($val) {
                    $val = str_replace(['Rp', ' ', ',', '.'], '', $val);
                    return (float) $val;
                };

                foreach ($rows as $index => $row) {
                    if ($index < 3) continue;
                    $code = trim($row['B'] ?? '');
                    if (empty($code) || $code === 'TOTAL') continue;

                    $wookTarget = $clean($row['E'] ?? 0);
                    $antiGoresTarget = $clean($row['D'] ?? 0);

                    // Update outlet where code matches
                    $cleanCode = str_replace('TK', '', $code);
                    
                    DB::table('outlets')
                        ->where('code', $code)
                        ->orWhere('code', 'TK' . $cleanCode)
                        ->orWhere('code', $cleanCode)
                        ->update([
                            'kpi_target_wook' => $wookTarget,
                            'kpi_target_anti_gores' => $antiGoresTarget,
                        ]);
                }
            } catch (\Exception $e) {
                // Fail silently
            }
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('outlets', function (Blueprint $table) {
            $table->dropColumn(['kpi_target_wook', 'kpi_target_anti_gores']);
        });
    }
};
