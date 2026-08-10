<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Maatwebsite\Excel\Facades\Excel;
use Maatwebsite\Excel\Concerns\ToArray;

class FindEmployees extends Command
{
    protected $signature = 'app:find-employees';

    public function handle()
    {
        $filePath = base_path('Kelengkapan Data/DATA KARYAWAN AKTIF.xlsx');
        $data = Excel::toArray(new class implements ToArray {
            public function array(array $array) { return $array; }
        }, $filePath);

        $rows = $data[0] ?? [];
        array_shift($rows);

        foreach ($rows as $row) {
            $code = strtoupper(trim($row[0] ?? ''));
            $name = $row[1] ?? '';
            if (str_contains($code, '255') || str_contains($code, '256') || str_contains($code, '257') || str_contains($code, '218')) {
                $this->info("Found: Code: $code, Name: $name");
            }
        }
    }
}
