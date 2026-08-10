<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Maatwebsite\Excel\Facades\Excel;
use Maatwebsite\Excel\Concerns\ToArray;

class DumpTRXX extends Command
{
    protected $signature = 'app:dump-trxx';
    protected $description = 'Dump TRXX Excel file content';

    public function handle()
    {
        $filePath = base_path('Kelengkapan Data/TRXX 11 JUNI.xlsx');
        if (!file_exists($filePath)) {
            $this->error('File not found: ' . $filePath);
            return;
        }

        $data = Excel::toArray(new class implements ToArray {
            public function array(array $array) { return $array; }
        }, $filePath);

        $rows = $data[0] ?? [];
        $this->info("Total rows: " . count($rows));
        
        // Let's print headers and first 15 rows
        $header = $rows[0] ?? [];
        $this->info("Header: " . json_encode($header));

        for ($i = 1; $i <= min(15, count($rows) - 1); $i++) {
            $this->info("Row $i: " . json_encode($rows[$i]));
        }
    }
}
