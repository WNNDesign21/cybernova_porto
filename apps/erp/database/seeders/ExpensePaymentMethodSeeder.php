<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use App\Models\ExpensePaymentMethod;

class ExpensePaymentMethodSeeder extends Seeder
{
    public function run(): void
    {
        $methods = [
            ['name' => 'TF BCA',          'type' => 'bank',  'sort_order' => 1],
            ['name' => 'TF BRI',          'type' => 'bank',  'sort_order' => 2],
            ['name' => 'TF Mandiri',      'type' => 'bank',  'sort_order' => 3],
            ['name' => 'TF KARTU KREDIT', 'type' => 'bank',  'sort_order' => 4],
            ['name' => 'GUDANG',          'type' => 'other', 'sort_order' => 5],
            ['name' => 'PIUTANGSALES',    'type' => 'other', 'sort_order' => 6],
            ['name' => 'Lain-Lain',       'type' => 'other', 'sort_order' => 7],
        ];

        foreach ($methods as $m) {
            ExpensePaymentMethod::updateOrCreate(
                ['name' => $m['name']],
                ['type' => $m['type'], 'is_active' => true, 'sort_order' => $m['sort_order']]
            );
        }
    }
}
