<?php

namespace App\Services;

use App\Models\Asset;
use App\Models\AssetCategory;
use App\Models\AssetHistory;
use App\Models\AssetPermission;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Storage;
use Carbon\Carbon;

class AssetService
{
    public function generateAssetCode(): string
    {
        $last = Asset::withTrashed()->orderByDesc('id')->first();
        $next = $last ? ($last->id + 1) : 1;
        return 'MS-AST-' . str_pad($next, 4, '0', STR_PAD_LEFT);
    }

    public function generateQrCode(Asset $asset): ?string
    {
        try {
            $qrContent = url('/assets?code=' . $asset->asset_code);
            $path = 'qrcodes/' . $asset->asset_code . '.svg';
            $svg = \SimpleSoftwareIO\QrCode\Facades\QrCode::format('svg')
                ->size(200)
                ->generate($qrContent);
            Storage::disk('public')->put($path, $svg);
            $asset->updateQuietly(['qr_code_path' => $path]);
            return $path;
        } catch (\Throwable $e) {
            return null;
        }
    }

    public function logEvent(Asset $asset, string $event, string $description, array $old = [], array $new = []): void
    {
        AssetHistory::create([
            'asset_id' => $asset->id,
            'user_id' => Auth::id() ?? 1,
            'event' => $event,
            'description' => $description,
            'old_value' => !empty($old) ? $old : null,
            'new_value' => !empty($new) ? $new : null,
            'created_at' => now(),
        ]);
    }

    public function validateDynamicFields(array $values, array $schema): array
    {
        $errors = [];
        foreach ($schema as $field) {
            $key = $field['key'];
            $required = $field['required'] ?? false;
            $value = $values[$key] ?? null;

            if ($required && ($value === null || $value === '')) {
                $errors[$key] = "Field \"{$field['label']}\" wajib diisi.";
                continue;
            }

            if (!empty($value) && in_array($field['type'], ['number', 'currency'])) {
                if (!is_numeric(str_replace(['.', ','], '', $value))) {
                    $errors[$key] = "Field \"{$field['label']}\" harus berupa angka.";
                }
            }
        }
        return $errors;
    }

    public function getDashboardStats(?int $employeeId = null): array
    {
        $query = Asset::query();
        if ($employeeId) {
            $query->whereHas('assignments', fn($q) => $q->active()->where('employee_id', $employeeId));
        }

        return [
            'total' => (clone $query)->count(),
            'available' => (clone $query)->where('status', 'available')->count(),
            'in_use' => (clone $query)->where('status', 'in_use')->count(),
            'maintenance' => (clone $query)->where('status', 'maintenance')->count(),
            'retired' => (clone $query)->where('status', 'retired')->count(),
            'lost' => (clone $query)->where('status', 'lost')->count(),
            'poor_condition' => (clone $query)->where('condition', 'poor')->count(),
        ];
    }

    public function checkExpiringAssets(): array
    {
        $expiring = [];
        $categories = AssetCategory::whereNotNull('custom_schema')->where('is_active', true)->get();

        foreach ($categories as $category) {
            $dateFields = array_filter($category->custom_schema ?? [], fn($f) => $f['type'] === 'date' && !empty($f['notify_before_days']));
            if (empty($dateFields)) continue;

            $assets = Asset::where('category_id', $category->id)
                ->whereNotIn('status', ['retired', 'lost'])
                ->get();

            foreach ($assets as $asset) {
                $specs = $asset->specifications ?? [];
                foreach ($dateFields as $field) {
                    $key = $field['key'];
                    $val = $specs[$key] ?? null;
                    if (!$val) continue;

                    $date = Carbon::parse($val);
                    $daysLeft = now()->startOfDay()->diffInDays($date->startOfDay(), false);

                    if ($daysLeft >= 0 && $daysLeft <= $field['notify_before_days']) {
                        $expiring[] = [
                            'asset' => $asset,
                            'field_label' => $field['label'],
                            'date' => $date->format('d M Y'),
                            'days_left' => $daysLeft,
                        ];
                    }
                }
            }
        }

        return $expiring;
    }
}
