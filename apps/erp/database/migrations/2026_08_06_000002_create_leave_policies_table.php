<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('leave_policies', function (Blueprint $table) {
            $table->id();
            $table->string('key', 100)->unique();
            $table->text('value');
            $table->string('label', 200);
            $table->text('description')->nullable();
            $table->enum('input_type', ['number', 'boolean', 'json', 'text', 'select'])->default('text');
            $table->json('options')->nullable()->comment('Pilihan untuk tipe select');
            $table->string('group', 100)->default('general');
            $table->boolean('is_editable')->default(true);
            $table->timestamps();
        });

        $policies = [
            // Grup: general
            ['key' => 'probation_months',                      'value' => '3',                       'label' => 'Masa Probation (Bulan)',                          'description' => 'Jumlah bulan masa percobaan sebelum karyawan mendapat hak cuti.',                                  'input_type' => 'number',  'options' => null,                                                   'group' => 'general'],
            ['key' => 'allow_urgent_request',                  'value' => 'true',                    'label' => 'Izinkan Pengajuan Cuti Mendadak',                 'description' => 'Jika aktif, karyawan boleh mengajukan cuti tanpa batas minimum H sebelumnya.',                  'input_type' => 'boolean', 'options' => null,                                                   'group' => 'general'],
            ['key' => 'min_request_days_before',               'value' => '3',                       'label' => 'Minimum Hari Pengajuan Sebelum Cuti (H-)',        'description' => 'Standar minimum hari sebelum tanggal cuti dimulai saat mengajukan.',                             'input_type' => 'number',  'options' => null,                                                   'group' => 'general'],

            // Grup: accrual (perolehan)
            ['key' => 'hk_conversion_mode',                    'value' => 'semi_auto',               'label' => 'Mode Konversi Kelebihan HK',                      'description' => 'auto = langsung masuk saldo; semi_auto = Owner approve dulu; manual = HRD input sendiri.',       'input_type' => 'select',  'options' => json_encode(['auto','semi_auto','manual']),              'group' => 'accrual'],
            ['key' => 'hk_conversion_ratio',                   'value' => '1',                       'label' => 'Rasio Konversi HK ke Hari Cuti',                  'description' => '1 = 1 hari lebih HK menghasilkan 1 hari cuti. Ubah jika ada rasio khusus.',                     'input_type' => 'number',  'options' => null,                                                   'group' => 'accrual'],

            // Grup: expiry (kadaluarsa)
            ['key' => 'annual_reset_day',                      'value' => '1',                       'label' => 'Tanggal Reset Saldo Tahunan',                     'description' => 'Tanggal dalam sebulan untuk reset saldo cuti tahunan (Pool 1).',                                  'input_type' => 'number',  'options' => null,                                                   'group' => 'expiry'],
            ['key' => 'annual_reset_month',                    'value' => '1',                       'label' => 'Bulan Reset Saldo Tahunan',                       'description' => 'Bulan untuk reset saldo cuti tahunan (1=Januari, 12=Desember).',                                  'input_type' => 'number',  'options' => null,                                                   'group' => 'expiry'],
            ['key' => 'auto_annual_reset',                     'value' => 'true',                    'label' => 'Reset Tahunan Otomatis',                          'description' => 'Jika aktif, sistem otomatis hanguskan sisa saldo Pool 1 setiap tanggal reset.',                  'input_type' => 'boolean', 'options' => null,                                                   'group' => 'expiry'],
            ['key' => 'max_carry_forward_days',                'value' => '0',                       'label' => 'Maks Hari yang Dibawa ke Tahun Berikutnya',       'description' => '0 = semua saldo sisa hangus. Isi angka jika ingin ada carry forward.',                          'input_type' => 'number',  'options' => null,                                                   'group' => 'expiry'],

            // Grup: approval
            ['key' => 'approval_levels',                       'value' => '["manager","owner"]',     'label' => 'Tingkat Approval Cuti',                          'description' => 'JSON array urutan approval. Contoh: ["manager","owner"] atau ["owner"] saja.',                  'input_type' => 'json',    'options' => null,                                                   'group' => 'approval'],

            // Grup: payout (UPMK)
            ['key' => 'payout_basis',                          'value' => 'basic_salary',            'label' => 'Dasar Hitung Nilai Cuti (UPMK)',                  'description' => 'basic_salary = Gaji Pokok ÷ HK Kerja. total_salary = termasuk tunjangan tetap.',                'input_type' => 'select',  'options' => json_encode(['basic_salary','total_salary']),            'group' => 'payout'],

            // Grup: calculation (perhitungan hari)
            ['key' => 'exclude_weekend_in_leave_count',        'value' => 'true',                    'label' => 'Kecualikan Weekend dari Hitung Hari Cuti',        'description' => 'Jika aktif, Sabtu & Minggu tidak dihitung sebagai hari cuti.',                                   'input_type' => 'boolean', 'options' => null,                                                   'group' => 'calculation'],
            ['key' => 'exclude_national_holiday_in_leave_count','value' => 'true',                   'label' => 'Kecualikan Hari Libur Nasional dari Hitung Cuti', 'description' => 'Jika aktif, hari libur nasional tidak dihitung sebagai hari cuti.',                              'input_type' => 'boolean', 'options' => null,                                                   'group' => 'calculation'],
        ];

        foreach ($policies as &$p) {
            $p['is_editable'] = true;
            $p['created_at'] = now();
            $p['updated_at'] = now();
        }

        DB::table('leave_policies')->insert($policies);
    }

    public function down(): void
    {
        Schema::dropIfExists('leave_policies');
    }
};
