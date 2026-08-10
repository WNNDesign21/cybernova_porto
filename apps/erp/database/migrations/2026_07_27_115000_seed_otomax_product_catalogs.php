<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        $now = now();
        $brands = [
            ['code' => 'OTX-DANA', 'name' => 'Otomax DANA', 'category' => 'E-MONEY', 'brand' => 'DANA'],
            ['code' => 'OTX-BDANA', 'name' => 'Otomax DANA Transfer', 'category' => 'E-MONEY', 'brand' => 'BDANA'],
            ['code' => 'OTX-PF', 'name' => 'Otomax Token PLN', 'category' => 'PLN', 'brand' => 'PLN'],
            ['code' => 'OTX-FH', 'name' => 'Otomax Telkomsel Data', 'category' => 'PULSA & DATA', 'brand' => 'TELKOMSEL'],
            ['code' => 'OTX-GOJEK', 'name' => 'Otomax GoPay / GoJek', 'category' => 'E-MONEY', 'brand' => 'GOPAY'],
            ['code' => 'OTX-SEABANK', 'name' => 'Otomax SeaBank Transfer', 'category' => 'BANK TOPUP', 'brand' => 'SEABANK'],
            ['code' => 'OTX-F', 'name' => 'Otomax Telkomsel Paket', 'category' => 'PULSA & DATA', 'brand' => 'TELKOMSEL'],
            ['code' => 'OTX-BRI', 'name' => 'Otomax Bank BRI Transfer', 'category' => 'BANK TOPUP', 'brand' => 'BRI'],
            ['code' => 'OTX-FI', 'name' => 'Otomax Indosat Paket', 'category' => 'PULSA & DATA', 'brand' => 'INDOSAT'],
            ['code' => 'OTX-BCA', 'name' => 'Otomax Bank BCA Transfer', 'category' => 'BANK TOPUP', 'brand' => 'BCA'],
            ['code' => 'OTX-AD', 'name' => 'Otomax Tri Paket Data', 'category' => 'PULSA & DATA', 'brand' => 'TRI'],
            ['code' => 'OTX-AX', 'name' => 'Otomax Axis Paket Data', 'category' => 'PULSA & DATA', 'brand' => 'AXIS'],
            ['code' => 'OTX-BGOPAY', 'name' => 'Otomax GoPay Transfer', 'category' => 'E-MONEY', 'brand' => 'GOPAY'],
            ['code' => 'OTX-S', 'name' => 'Otomax Smartfren Paket', 'category' => 'PULSA & DATA', 'brand' => 'SMARTFREN'],
            ['code' => 'OTX-MDR', 'name' => 'Otomax Bank Mandiri', 'category' => 'BANK TOPUP', 'brand' => 'MANDIRI'],
            ['code' => 'OTX-PNI', 'name' => 'Otomax Indosat Data', 'category' => 'PULSA & DATA', 'brand' => 'INDOSAT'],
            ['code' => 'OTX-HP', 'name' => 'Otomax HP Combo', 'category' => 'PULSA & DATA', 'brand' => 'TELKOMSEL'],
            ['code' => 'OTX-OVO', 'name' => 'Otomax OVO TopUp', 'category' => 'E-MONEY', 'brand' => 'OVO'],
            ['code' => 'OTX-BYRPLN', 'name' => 'Otomax Tagihan PLN', 'category' => 'PPOB', 'brand' => 'PLN'],
            ['code' => 'OTX-CLAMAXIS', 'name' => 'Otomax Klaim Axis', 'category' => 'PULSA & DATA', 'brand' => 'AXIS'],
            ['code' => 'OTX-TRI', 'name' => 'Otomax Tri Regular', 'category' => 'PULSA & DATA', 'brand' => 'TRI'],
            ['code' => 'OTX-BNI', 'name' => 'Otomax Bank BNI', 'category' => 'BANK TOPUP', 'brand' => 'BNI'],
            ['code' => 'OTX-SHOPEE', 'name' => 'Otomax ShopeePay', 'category' => 'E-MONEY', 'brand' => 'SHOPEEPAY'],
            ['code' => 'OTX-FIRE', 'name' => 'Otomax Diamond FreeFire', 'category' => 'GAMES', 'brand' => 'FREEFIRE'],
            ['code' => 'OTX-TRD', 'name' => 'Otomax Tri Data', 'category' => 'PULSA & DATA', 'brand' => 'TRI'],
            ['code' => 'OTX-X', 'name' => 'Otomax XL Paket', 'category' => 'PULSA & DATA', 'brand' => 'XL'],
            ['code' => 'OTX-DXH', 'name' => 'Otomax XL Combo', 'category' => 'PULSA & DATA', 'brand' => 'XL'],
            ['code' => 'OTX-BYRPDAM', 'name' => 'Otomax Tagihan PDAM', 'category' => 'PPOB', 'brand' => 'PDAM'],
            ['code' => 'OTX-CXF', 'name' => 'Otomax Indosat Freedom', 'category' => 'PULSA & DATA', 'brand' => 'INDOSAT'],
            ['code' => 'OTX-SMD', 'name' => 'Otomax Smartfren Data', 'category' => 'PULSA & DATA', 'brand' => 'SMARTFREN'],
            ['code' => 'OTX-FU', 'name' => 'Otomax Telkomsel Unlimited', 'category' => 'PULSA & DATA', 'brand' => 'TELKOMSEL'],
            ['code' => 'OTX-SPFI', 'name' => 'Otomax Indosat Special', 'category' => 'PULSA & DATA', 'brand' => 'INDOSAT'],
            ['code' => 'OTX-MAXIM', 'name' => 'Otomax Maxim Driver', 'category' => 'E-MONEY', 'brand' => 'MAXIM'],
            ['code' => 'OTX-BSI', 'name' => 'Otomax Bank BSI', 'category' => 'BANK TOPUP', 'brand' => 'BSI'],
            ['code' => 'OTX-BJB', 'name' => 'Otomax Bank BJB', 'category' => 'BANK TOPUP', 'brand' => 'BJB'],
            ['code' => 'OTX-JAGO', 'name' => 'Otomax Bank Jago', 'category' => 'BANK TOPUP', 'brand' => 'JAGO'],
            ['code' => 'OTX-BYRTELKOM', 'name' => 'Otomax Tagihan Telkom', 'category' => 'PPOB', 'brand' => 'TELKOM'],
            ['code' => 'OTX-BYRBPJS', 'name' => 'Otomax Tagihan BPJS', 'category' => 'PPOB', 'brand' => 'BPJS'],
            ['code' => 'OTX-BTN', 'name' => 'Otomax Bank BTN', 'category' => 'BANK TOPUP', 'brand' => 'BTN'],
            ['code' => 'OTX-LINK', 'name' => 'Otomax LinkAja', 'category' => 'E-MONEY', 'brand' => 'LINKAJA'],
            ['code' => 'OTX-DGRAB', 'name' => 'Otomax Grab Driver', 'category' => 'E-MONEY', 'brand' => 'GRAB'],
            ['code' => 'OTX-PERMATA', 'name' => 'Otomax Bank Permata', 'category' => 'BANK TOPUP', 'brand' => 'PERMATA'],
            ['code' => 'OTX-ML', 'name' => 'Otomax Mobile Legends', 'category' => 'GAMES', 'brand' => 'MOBILE LEGENDS'],
            ['code' => 'OTX-PLN', 'name' => 'Otomax PLN Pascabayar', 'category' => 'PLN', 'brand' => 'PLN'],
            ['code' => 'OTX-BYRINHOME', 'name' => 'Otomax Tagihan Indihome', 'category' => 'PPOB', 'brand' => 'INDIHOME'],
            ['code' => 'OTX-BYRADIRA', 'name' => 'Otomax Tagihan Adira', 'category' => 'FINANCE', 'brand' => 'ADIRA'],
            ['code' => 'OTX-DANAMON', 'name' => 'Otomax Bank Danamon', 'category' => 'BANK TOPUP', 'brand' => 'DANAMON'],
            ['code' => 'OTX-BYRBAF', 'name' => 'Otomax Tagihan BAF', 'category' => 'FINANCE', 'brand' => 'BAF'],
        ];

        foreach ($brands as $b) {
            DB::table('product_catalogs')->updateOrInsert(
                ['item_code' => $b['code']],
                [
                    'item_name'   => $b['name'],
                    'category'    => $b['category'],
                    'brand'       => $b['brand'],
                    'source_type' => 'otomax',
                    'updated_at'  => $now,
                    'created_at'  => $now,
                ]
            );
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        DB::table('product_catalogs')->where('source_type', 'otomax')->delete();
    }
};
