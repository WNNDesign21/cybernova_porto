<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Maatwebsite\Excel\Facades\Excel;
use Maatwebsite\Excel\Concerns\ToArray;

class AnalyzeEmployees extends Command
{
    protected $signature = 'app:analyze-employees';
    protected $description = 'Analyze DATA KARYAWAN AKTIF Excel file';

    public function handle()
    {
        $filePath = base_path('Kelengkapan Data/DATA KARYAWAN AKTIF.xlsx');
        if (!file_exists($filePath)) {
            $this->error('File not found');
            return;
        }

        $data = Excel::toArray(new class implements ToArray {
            public function array(array $array) { return $array; }
        }, $filePath);

        $rows = $data[0] ?? [];
        $header = array_shift($rows);

        $codes = [];
        foreach ($rows as $row) {
            $code = trim($row[0] ?? '');
            if ($code !== '') {
                $codes[] = $code;
            }
        }

        $this->info("Total employee codes in file: " . count($codes));
        
        $prefixes = [];
        foreach ($codes as $code) {
            if (preg_match('/^([a-zA-Z]+)/', $code, $m)) {
                $pref = strtolower($m[1]);
                $prefixes[$pref] = ($prefixes[$pref] ?? 0) + 1;
            } else {
                $prefixes['no_prefix'] = ($prefixes['no_prefix'] ?? 0) + 1;
            }
        }

        $this->info("Prefix distributions: " . json_encode($prefixes));
        $this->info("Sample codes: " . json_encode(array_slice($codes, 0, 30)));
    }
}
