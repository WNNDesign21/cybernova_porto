<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        // Ambil data unik dari item_name di daily_sales_items bertipe IPOS_DETAIL
        $items = DB::table('daily_sales_items')
            ->where('type', 'IPOS_DETAIL')
            ->select('item_name', 'category')
            ->distinct()
            ->get();

        $catalogs = [];
        $seenCodes = [];

        foreach ($items as $item) {
            $nameClean = trim($item->item_name);
            
            // Format yang tersimpan di DB: "[KODE] NAMA" atau langsung "NAMA"
            // Kita coba parse kode dari format bracket [0095] jika ada
            $itemCode = null;
            $itemName = $nameClean;
            
            if (preg_match('/^\[(.*?)\]\s*(.*)$/', $nameClean, $matches)) {
                $itemCode = trim($matches[1]);
                $itemName = trim($matches[2]);
            } else {
                // Jika tidak ada bracket, kita generate hash pendek unik/kode item dari string untuk sementara atau biarkan
                // Namun di database transaksi daily_sales_items format item_name yang tersimpan saat ini seperti apa?
                // Mari kita cari tahu. Di database lokal kita tadi ada: "V ISAT 5GB/6GB 2DAY" -> tidak ada bracket!
                // Karena file lama di-upload dengan template lama.
                // Jika tidak ada bracket, kita gunakan sebagian teks atau generate kode dummy/crc32.
                // Kita gunakan CRC32 dari nama sebagai item_code agar unik, atau crc32 hex.
                $itemCode = 'ID' . strtoupper(dechex(crc32($nameClean)));
            }

            if (empty($itemCode) || isset($seenCodes[$itemCode])) {
                continue;
            }
            $seenCodes[$itemCode] = true;

            $catalogs[] = [
                'item_code' => $itemCode,
                'item_name' => $itemName,
                'category'  => $item->category ?: 'LAIN-LAIN',
                'brand'     => 'IPOS_DETAIL',
                'created_at' => now(),
                'updated_at' => now(),
            ];
        }

        if (!empty($catalogs)) {
            DB::table('product_catalogs')->insertOrIgnore($catalogs);
        }
    }

    public function down(): void
    {
        DB::table('product_catalogs')->truncate();
    }
};
