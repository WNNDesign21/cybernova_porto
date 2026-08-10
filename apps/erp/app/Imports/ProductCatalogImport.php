<?php

namespace App\Imports;

use App\Models\ProductCatalog;
use Maatwebsite\Excel\Concerns\ToModel;
use Maatwebsite\Excel\Concerns\WithHeadingRow;
use Maatwebsite\Excel\Concerns\WithUpserts;
use Maatwebsite\Excel\Concerns\SkipsEmptyRows;

class ProductCatalogImport implements ToModel, WithHeadingRow, SkipsEmptyRows
{
    public string $mode = 'create'; // 'create' | 'update'
    public int $imported = 0;
    public int $skipped = 0;
    public array $skippedDetails = [];
    private int $currentRowIndex = 1; // Heading is row 1

    public function __construct(string $mode = 'create')
    {
        $this->mode = $mode;
    }

    public function model(array $row): ?ProductCatalog
    {
        $this->currentRowIndex++;
        $itemCode = strtoupper(trim($row['item_code'] ?? ''));
        $itemName = trim($row['item_name'] ?? '');

        if (empty($itemCode) || empty($itemName)) {
            $this->skipped++;
            $this->skippedDetails[] = [
                'row'    => $this->currentRowIndex,
                'code'   => $itemCode ?: '-',
                'name'   => $itemName ?: '(Kosong)',
                'reason' => "Kode produk (item_code) dan Nama produk (item_name) wajib diisi.",
            ];
            return null;
        }

        $exists = ProductCatalog::where('item_code', $itemCode)->exists();

        if ($this->mode === 'create') {
            // Mode Create: Jika kode sudah ada -> TOLAK / SKIPPED
            if ($exists) {
                $this->skipped++;
                $this->skippedDetails[] = [
                    'row'    => $this->currentRowIndex,
                    'code'   => $itemCode,
                    'name'   => $itemName,
                    'reason' => "Kode item '{$itemCode}' sudah terdaftar di database.",
                ];
                return null;
            }

            $this->imported++;
            return new ProductCatalog([
                'item_code'   => $itemCode,
                'item_name'   => $itemName,
                'category'    => strtoupper(trim($row['category'] ?? '')),
                'brand'       => strtoupper(trim($row['brand'] ?? '')),
                'source_type' => in_array(strtolower(trim($row['source_type'] ?? '')), ['otomax', 'ipos'])
                                 ? strtolower(trim($row['source_type']))
                                 : 'ipos',
            ]);
        } elseif ($this->mode === 'update') {
            // Mode Update: Jika kode TIDAK ADA -> TOLAK / SKIPPED
            if (!$exists) {
                $this->skipped++;
                $this->skippedDetails[] = [
                    'row'    => $this->currentRowIndex,
                    'code'   => $itemCode,
                    'name'   => $itemName,
                    'reason' => "Kode item '{$itemCode}' tidak ditemukan di database.",
                ];
                return null;
            }

            $product = ProductCatalog::where('item_code', $itemCode)->first();
            if ($product) {
                $product->update([
                    'item_name'   => $itemName,
                    'category'    => strtoupper(trim($row['category'] ?? '')),
                    'brand'       => strtoupper(trim($row['brand'] ?? '')),
                    'source_type' => in_array(strtolower(trim($row['source_type'] ?? '')), ['otomax', 'ipos'])
                                     ? strtolower(trim($row['source_type']))
                                     : $product->source_type,
                ]);
                $this->imported++;
            }
            return null;
        }

        return null;
    }
}
