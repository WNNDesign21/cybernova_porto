<?php

namespace App\Imports;

use App\Models\Supplier;
use Maatwebsite\Excel\Concerns\ToModel;
use Maatwebsite\Excel\Concerns\WithHeadingRow;
use Maatwebsite\Excel\Concerns\WithUpserts;
use Maatwebsite\Excel\Concerns\SkipsEmptyRows;

class SupplierImport implements ToModel, WithHeadingRow, SkipsEmptyRows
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

    public function model(array $row): ?Supplier
    {
        $this->currentRowIndex++;
        $name = trim($row['name'] ?? $row['nama_supplier'] ?? '');
        $code = strtoupper(trim($row['code'] ?? $row['kode_supplier'] ?? ''));

        if (empty($name)) {
            $this->skipped++;
            $this->skippedDetails[] = [
                'row'    => $this->currentRowIndex,
                'code'   => $code ?: '-',
                'name'   => '(Kosong)',
                'reason' => "Nama supplier tidak boleh kosong.",
            ];
            return null;
        }

        if (empty($code)) {
            if ($this->mode === 'update') {
                $this->skipped++;
                $this->skippedDetails[] = [
                    'row'    => $this->currentRowIndex,
                    'code'   => '(Kosong)',
                    'name'   => $name,
                    'reason' => "Kode supplier wajib diisi untuk mode Update.",
                ];
                return null;
            }
            $code = 'SUP' . strtoupper(substr(preg_replace('/[^A-Za-z0-9]/', '', $name), 0, 4)) . rand(10, 99);
        }

        $exists = Supplier::where('code', $code)->exists();

        if ($this->mode === 'create') {
            // Mode Create: Jika kode/PK sudah ada -> TOLAK / SKIPPED
            if ($exists) {
                $this->skipped++;
                $this->skippedDetails[] = [
                    'row'    => $this->currentRowIndex,
                    'code'   => $code,
                    'name'   => $name,
                    'reason' => "Kode supplier '{$code}' sudah terdaftar di database.",
                ];
                return null;
            }

            $this->imported++;
            return new Supplier([
                'code'            => $code,
                'name'            => $name,
                'phone'           => trim($row['phone'] ?? $row['no_hp'] ?? ''),
                'address'         => trim($row['address'] ?? $row['alamat'] ?? ''),
                'bank_name'       => strtoupper(trim($row['bank_name'] ?? $row['bank'] ?? $row['nama_bank'] ?? '')),
                'bank_account_no' => trim($row['bank_account_no'] ?? $row['no_rekening'] ?? ''),
                'description'     => trim($row['description'] ?? $row['keterangan'] ?? ''),
                'is_active'       => true,
            ]);
        } elseif ($this->mode === 'update') {
            // Mode Update: Jika kode TIDAK ADA -> TOLAK / SKIPPED
            if (!$exists) {
                $this->skipped++;
                $this->skippedDetails[] = [
                    'row'    => $this->currentRowIndex,
                    'code'   => $code,
                    'name'   => $name,
                    'reason' => "Kode supplier '{$code}' tidak ditemukan di database.",
                ];
                return null;
            }

            $sup = Supplier::where('code', $code)->first();
            if ($sup) {
                $sup->update([
                    'name'            => $name,
                    'phone'           => trim($row['phone'] ?? $row['no_hp'] ?? $sup->phone),
                    'address'         => trim($row['address'] ?? $row['alamat'] ?? $sup->address),
                    'bank_name'       => strtoupper(trim($row['bank_name'] ?? $row['bank'] ?? $row['nama_bank'] ?? $sup->bank_name)),
                    'bank_account_no' => trim($row['bank_account_no'] ?? $row['no_rekening'] ?? $sup->bank_account_no),
                    'description'     => trim($row['description'] ?? $row['keterangan'] ?? $sup->description),
                ]);
                $this->imported++;
            }
            return null;
        }

        return null;
    }
}
