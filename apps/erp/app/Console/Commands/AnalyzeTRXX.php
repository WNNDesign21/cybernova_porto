<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Maatwebsite\Excel\Facades\Excel;
use Maatwebsite\Excel\Concerns\ToArray;

class AnalyzeTRXX extends Command
{
    protected $signature = 'app:analyze-trxx';
    protected $description = 'Analyze TRXX Excel file data and patterns';

    public function handle()
    {
        $filePath = base_path('Kelengkapan Data/TRXX 11 JUNI.xlsx');
        if (!file_exists($filePath)) {
            $this->error('File not found');
            return;
        }

        $data = Excel::toArray(new class implements ToArray {
            public function array(array $array) { return $array; }
        }, $filePath);

        $rows = $data[0] ?? [];
        $header = array_shift($rows);

        $totalRows = count($rows);
        $withMs = 0;
        $withoutMs = 0;
        $withoutMsHasPrice = 0;
        
        $nonMsSample = [];

        foreach ($rows as $row) {
            $pesanInbox = $row[6] ?? '';
            $keterangan = $row[7] ?? '';
            $price = (float)($row[5] ?? 0);

            // Regex search for msXXX
            $found = false;
            if (preg_match('/ms\d+/i', $pesanInbox, $m)) {
                $found = true;
            } elseif (preg_match('/ms\d+/i', $keterangan, $m)) {
                $found = true;
            }

            if ($found) {
                $withMs++;
            } else {
                $withoutMs++;
                if ($price > 0) {
                    $withoutMsHasPrice++;
                    if (count($nonMsSample) < 10) {
                        $nonMsSample[] = [
                            'produk' => $row[1] ?? '',
                            'tujuan' => $row[2] ?? '',
                            'reseller' => $row[4] ?? '',
                            'price' => $price,
                            'inbox' => $pesanInbox,
                            'ket' => $keterangan
                        ];
                    }
                }
            }
        }

        $this->info("Total rows (excl. header): " . $totalRows);
        $this->info("Rows with MS employee ID: " . $withMs);
        $this->info("Rows without MS employee ID: " . $withoutMs);
        $this->info("Rows without MS employee ID but has Hrg. Jual > 0: " . $withoutMsHasPrice);
        
        $this->info("\nSamples of rows without MS but has price:");
        foreach ($nonMsSample as $s) {
            $this->info(json_encode($s));
        }
    }
}
