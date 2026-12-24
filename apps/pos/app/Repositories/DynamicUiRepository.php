<?php

namespace App\Repositories;

use Illuminate\Support\Facades\DB;
use App\Services\DatabaseUlidHelper;

class DynamicUiRepository
{
    /**
     * Memanggil Stored Procedure sp_get_user_dynamic_ui_schema
     */
    public function getUserUiSchema(string $userId, ?string $outletId, string $pageRoute, string $locale): array
    {
        $userIdBin = DatabaseUlidHelper::formatToBin($userId);
        $outletIdBin = $outletId ? DatabaseUlidHelper::formatToBin($outletId) : null;

        $results = DB::select('CALL sp_get_user_dynamic_ui_schema(?, ?, ?, ?)', [
            $userIdBin,
            $outletIdBin,
            $pageRoute,
            $locale
        ]);

        return $results;
    }
}
