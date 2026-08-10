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
        $coords = [
            'TKCAB02' => ['lat' => -6.100944, 'long' => 107.366861],
            'TKCAB03' => ['lat' => -6.157500, 'long' => 107.288389],
            'TKCAB05' => ['lat' => -6.172694, 'long' => 107.431639],
            'TKCAB06' => ['lat' => -6.087472, 'long' => 107.257694],
            'TKCAB07' => ['lat' => -6.057806, 'long' => 107.412278],
            'TKCAB08' => ['lat' => -6.257306, 'long' => 107.279167],
            'TKCAB09' => ['lat' => -6.323194, 'long' => 107.343528],
            'TKCAB10' => ['lat' => -6.191806, 'long' => 107.453111],
            'TKCAB11' => ['lat' => -6.214444, 'long' => 107.285000],
            'TKCAB12' => ['lat' => -6.277667, 'long' => 107.331528],
            'TKCAB13' => ['lat' => -6.137306, 'long' => 107.306778],
            'TKCAB15' => ['lat' => -6.094528, 'long' => 107.210861],
            'TKCAB17' => ['lat' => -6.192972, 'long' => 107.482083],
            'TKCAB18' => ['lat' => -6.209556, 'long' => 107.512861],
            'TKCAB19' => ['lat' => -6.042444, 'long' => 107.250778],
            'TKCAB20' => ['lat' => -6.264417, 'long' => 107.272833],
            'TKCAB21' => ['lat' => -6.067444, 'long' => 107.165472],
            'TKCAB22' => ['lat' => -6.176667, 'long' => 107.283528],
            'TKCAB23' => ['lat' => -6.214056, 'long' => 107.271806],
            'TKCAB24' => ['lat' => -6.258667, 'long' => 107.278389],
            'TKCAB25' => ['lat' => -6.240667, 'long' => 107.323778],
            'TKCAB26' => ['lat' => -6.193667, 'long' => 107.473556],
            'TKCAB27' => ['lat' => -6.144278, 'long' => 107.336222],
            'TKCAB28' => ['lat' => -6.267472, 'long' => 107.333250],
            'TKCAB29' => ['lat' => -6.239667, 'long' => 107.361778],
            'TKCAB30' => ['lat' => -6.149639, 'long' => 107.301694],
            'TKCAB32' => ['lat' => -6.180889, 'long' => 107.344694],
            'TKCAB33' => ['lat' => -6.246444, 'long' => 107.358861],
            'TKCAB34' => ['lat' => -6.051639, 'long' => 107.354028],
            'TKCAB35' => ['lat' => -6.077472, 'long' => 107.178083],
            'TKCAB36' => ['lat' => -6.159306, 'long' => 107.317361],
            'TKCAB37' => ['lat' => -6.076000, 'long' => 107.189556],
            'TKCAB38' => ['lat' => -6.164861, 'long' => 107.322833],
            'TKCAB51' => ['lat' => -6.333861, 'long' => 107.346694],
            'TKCAB52' => ['lat' => -6.331250, 'long' => 107.357250],
            'TKCAB53' => ['lat' => -6.349861, 'long' => 107.349750],
            'TKCAB55' => ['lat' => -6.339889, 'long' => 107.380889],
            'TKCAB56' => ['lat' => -6.357528, 'long' => 107.379694],
            'TKCAB57' => ['lat' => -6.372306, 'long' => 107.385861],
            'TKCAB60' => ['lat' => -6.332306, 'long' => 107.382083],
        ];

        // 1. Update outlets that have coordinates from Excel
        foreach ($coords as $code => $data) {
            DB::table('outlets')->where('code', $code)->update([
                'coord_lat'    => $data['lat'],
                'coord_long'   => $data['long'],
                'radius_check' => 100, // Enforce 100 meters tolerance
                'updated_at'   => now(),
            ]);
        }

        // 2. Set coordinates to null for outlets that don't have coordinates in Excel (or aren't in Excel)
        // so that they default to global (bebas) absensi.
        DB::table('outlets')->whereNotIn('code', array_keys($coords))->update([
            'coord_lat'    => null,
            'coord_long'   => null,
            'radius_check' => 100,
            'updated_at'   => now(),
        ]);
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        // Revert all coordinates to null or default
        DB::table('outlets')->update([
            'coord_lat'    => null,
            'coord_long'   => null,
            'radius_check' => 50,
            'updated_at'   => now(),
        ]);
    }
};
