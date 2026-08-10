<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class PageSetting extends Model
{
    protected $fillable = [
        'page_key',
        'role',
        'allowed_actions',
        'custom_settings'
    ];

    protected $casts = [
        'allowed_actions' => 'array',
        'custom_settings' => 'array'
    ];

    /**
     * Helper static untuk mengecek apakah role tertentu memiliki akses aksi pada halaman tertentu
     */
    public static function hasActionAccess(string $pageKey, string $role, string $action): bool
    {
        // Owner selalu memiliki akses penuh secara default
        if (strtolower($role) === 'owner') {
            return true;
        }

        $setting = self::where('page_key', $pageKey)->where('role', $role)->first();
        if (!$setting) {
            // Default permission jika setting belum terbuat di database
            return in_array($action, ['view']);
        }

        $actions = $setting->allowed_actions ?: [];
        return in_array($action, $actions);
    }
}
