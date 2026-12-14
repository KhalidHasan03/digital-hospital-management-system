<?php

namespace App\Support;

use App\Models\Setting;
use Illuminate\Support\Facades\Cache;

class SettingsService
{
    public function get(string $key, mixed $default = null, ?int $branchId = null): mixed
    {
        $cacheKey = $this->cacheKey($key, $branchId);

        return Cache::remember($cacheKey, 300, function () use ($key, $default, $branchId) {
            $query = Setting::query()->where('key', $key);

            if ($branchId === null) {
                $query->whereNull('branch_id');
            } else {
                $query->where('branch_id', $branchId);
            }

            $setting = $query->first();

            return $setting?->value ?? $default;
        });
    }

    public function set(string $key, mixed $value, string $group = 'general', ?int $branchId = null): Setting
    {
        $setting = Setting::query()->updateOrCreate(
            ['branch_id' => $branchId, 'key' => $key],
            ['group' => $group, 'value' => is_scalar($value) || $value === null ? (string) $value : json_encode($value)]
        );

        Cache::forget($this->cacheKey($key, $branchId));

        return $setting;
    }

    private function cacheKey(string $key, ?int $branchId): string
    {
        return 'settings:'.($branchId ?? 'global').':'.$key;
    }
}
