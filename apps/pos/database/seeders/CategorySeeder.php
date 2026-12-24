<?php

require __DIR__ . '/../../vendor/autoload.php';
$app = require_once __DIR__ . '/../../bootstrap/app.php';
$kernel = $app->make(Illuminate\Contracts\Console\Kernel::class);
$kernel->bootstrap();

use Illuminate\Support\Facades\DB;
use App\Services\DatabaseUlidHelper;

echo "=== MEMULAI SEEDER KATEGORI PRODUK POS KONTER HP ===\n";

$categories = [
    [
        'code' => 'CAT-ACC',
        'name' => 'Aksesoris & Charger Handphone',
        'type' => 'PHYSICAL',
        'is_active' => 1,
        'custom_fields_schema' => []
    ],
    [
        'code' => 'CAT-AUDIO',
        'name' => 'Headset & Bluetooth TWS Audio',
        'type' => 'PHYSICAL',
        'is_active' => 1,
        'custom_fields_schema' => []
    ],
    [
        'code' => 'CAT-CASE',
        'name' => 'Casing & Tempered Glass Protection',
        'type' => 'PHYSICAL',
        'is_active' => 1,
        'custom_fields_schema' => []
    ],
    [
        'code' => 'CAT-GADGET',
        'name' => 'Handphone & Gadget Unit (IMEI)',
        'type' => 'PHYSICAL',
        'is_active' => 1,
        'custom_fields_schema' => [
            ['key' => 'imei', 'label' => 'Nomor IMEI Unit Handphone', 'type' => 'text', 'required' => true, 'placeholder' => '15 Digit IMEI / Barcode Dus']
        ]
    ],
    [
        'code' => 'CAT-SPAREPART',
        'name' => 'Sparepart LCD & Baterai Servis',
        'type' => 'PHYSICAL',
        'is_active' => 1,
        'custom_fields_schema' => [
            ['key' => 'device_model', 'label' => 'Tipe / Model HP Pelanggan', 'type' => 'text', 'required' => false, 'placeholder' => 'Misal: Redmi Note 10 / iPhone 11']
        ]
    ],
    [
        'code' => 'CAT-PULSA',
        'name' => 'Pulsa & Paket Data All Operator',
        'type' => 'DIGITAL_PPOB',
        'is_active' => 1,
        'custom_fields_schema' => [
            ['key' => 'target_phone', 'label' => 'Nomor HP Tujuan Pelanggan', 'type' => 'tel', 'required' => true, 'placeholder' => 'Contoh: 081234567890']
        ]
    ],
    [
        'code' => 'CAT-PLN',
        'name' => 'Token Listrik PLN Prabayar',
        'type' => 'DIGITAL_PPOB',
        'is_active' => 1,
        'custom_fields_schema' => [
            ['key' => 'meter_number', 'label' => 'Nomor Meteran / ID Pelanggan PLN', 'type' => 'text', 'required' => true, 'placeholder' => '11-12 Digit Nomor Meteran PLN'],
            ['key' => 'subscriber_name', 'label' => 'Nama Pemilik Meteran (Opsional)', 'type' => 'text', 'required' => false, 'placeholder' => 'Nama Pelanggan Terdaftar']
        ]
    ],
    [
        'code' => 'CAT-EMONEY',
        'name' => 'Topup E-Money (DANA, OVO, GoPay, Shopee)',
        'type' => 'DIGITAL_PPOB',
        'is_active' => 1,
        'custom_fields_schema' => [
            ['key' => 'target_account', 'label' => 'Nomor HP Akun E-Wallet', 'type' => 'tel', 'required' => true, 'placeholder' => 'Nomor Terdaftar di DANA/OVO/GoPay'],
            ['key' => 'account_holder', 'label' => 'Nama Pemilik Akun E-Wallet', 'type' => 'text', 'required' => true, 'placeholder' => 'Nama Lengkap Akun']
        ]
    ],
    [
        'code' => 'CAT-VOUCHER',
        'name' => 'Voucher Game Online & Streaming',
        'type' => 'DIGITAL_PPOB',
        'is_active' => 1,
        'custom_fields_schema' => [
            ['key' => 'user_id', 'label' => 'User ID / Zone ID Game', 'type' => 'text', 'required' => true, 'placeholder' => 'Misal: 12345678 (2045) MLBB']
        ]
    ],
    [
        'code' => 'CAT-TARIK',
        'name' => 'Layanan Tarik Tunai Agen Bank',
        'type' => 'FINANCIAL_SERVICE',
        'is_active' => 1,
        'custom_fields_schema' => [
            ['key' => 'customer_phone', 'label' => 'Nomor HP Pelanggan', 'type' => 'tel', 'required' => true, 'placeholder' => '08xxxxxxxxxx'],
            ['key' => 'customer_name', 'label' => 'Nama Penarik Tunai', 'type' => 'text', 'required' => true, 'placeholder' => 'Nama Sesuai KTP / Rekening'],
            ['key' => 'bank_source', 'label' => 'Metode / Bank Asal Penarikan', 'type' => 'select', 'options' => ['BCA', 'BRI', 'MANDIRI', 'BNI', 'BSI', 'DANA', 'QRIS TRANSFER'], 'required' => true]
        ]
    ],
    [
        'code' => 'CAT-TRANSFER',
        'name' => 'Layanan Transfer Uang Antar Bank',
        'type' => 'FINANCIAL_SERVICE',
        'is_active' => 1,
        'custom_fields_schema' => [
            ['key' => 'bank_name', 'label' => 'Bank / Dompet Digital Tujuan', 'type' => 'select', 'options' => ['BCA', 'BRI', 'MANDIRI', 'BNI', 'BSI', 'CIMB', 'DANA', 'OVO', 'GOPAY', 'SHOPEEPAY'], 'required' => true],
            ['key' => 'account_number', 'label' => 'Nomor Rekening Tujuan', 'type' => 'text', 'required' => true, 'placeholder' => 'Nomor Rekening Penerima'],
            ['key' => 'recipient_name', 'label' => 'Nama Pemilik Rekening Penerima', 'type' => 'text', 'required' => true, 'placeholder' => 'Nama Sesuai Buku Tabungan / Akun'],
            ['key' => 'sender_name', 'label' => 'Nama Pengirim (Pelanggan Konter)', 'type' => 'text', 'required' => true, 'placeholder' => 'Nama Pengirim di Toko']
        ]
    ],
];

$inserted = 0;
$updated = 0;

foreach ($categories as $cat) {
    $existing = DB::selectOne("SELECT id, name FROM categories WHERE code = ? LIMIT 1", [$cat['code']]);
    $schemaJson = json_encode($cat['custom_fields_schema']);
    
    if ($existing) {
        DB::update("
            UPDATE categories 
            SET name = ?, type = ?, is_active = ?, custom_fields_schema = ?
            WHERE code = ?
        ", [$cat['name'], $cat['type'], $cat['is_active'], $schemaJson, $cat['code']]);
        $updated++;
    } else {
        $idBin = DatabaseUlidHelper::formatToBin(uuid_create());
        DB::insert("
            INSERT INTO categories (id, code, name, type, custom_fields_schema, is_active, created_at)
            VALUES (?, ?, ?, ?, ?, ?, NOW())
        ", [
            $idBin,
            $cat['code'],
            $cat['name'],
            $cat['type'],
            $schemaJson,
            $cat['is_active']
        ]);
        $inserted++;
    }
}

echo "Seeder Kategori Selesai:\n";
echo "- Ditambahkan baru: {$inserted} kategori\n";
echo "- Diperbarui dengan custom_fields_schema: {$updated} kategori\n";
echo "- Total Kategori Terdaftar: " . DB::table('categories')->count() . " kategori\n";
