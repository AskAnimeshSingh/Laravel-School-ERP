<?php

namespace App\Services;

use App\Models\Setting;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Crypt;

class SettingsService
{
    private const CACHE_VERSION_KEY = 'settings:version';

    public function get(string $group, string $key, mixed $default = null): mixed
    {
        $all = $this->allGrouped();

        return $all[$group][$key] ?? $default;
    }

    public function getGroup(string $group): array
    {
        return $this->allGrouped()[$group] ?? [];
    }

    /**
     * @return array<string, array<string, mixed>>
     */
    public function allGrouped(): array
    {
        $version = Cache::get(self::CACHE_VERSION_KEY, 1);

        return Cache::remember("settings:all:v{$version}", now()->addDay(), function (): array {
            $grouped = [];

            Setting::query()->orderBy('group')->orderBy('key')->get()->each(function (Setting $setting) use (&$grouped): void {
                $value = $setting->value['data'] ?? null;

                if ($setting->is_sensitive && is_string($value) && $value !== '') {
                    try {
                        $value = Crypt::decryptString($value);
                    } catch (\Throwable) {
                        $value = null;
                    }
                }

                $grouped[$setting->group][$setting->key] = $value;
            });

            return $grouped;
        });
    }

    public function set(string $group, string $key, mixed $value, bool $sensitive = false): Setting
    {
        $stored = $value;

        if ($sensitive && is_string($value) && $value !== '') {
            $stored = Crypt::encryptString($value);
        }

        $setting = Setting::query()->updateOrCreate(
            ['group' => $group, 'key' => $key],
            [
                'value' => ['data' => $stored],
                'is_sensitive' => $sensitive,
            ],
        );

        $this->bumpCache();

        return $setting;
    }

    /**
     * @param  array<string, mixed>  $pairs
     */
    public function setMany(string $group, array $pairs, array $sensitiveKeys = []): void
    {
        foreach ($pairs as $key => $value) {
            $this->set($group, $key, $value, in_array($key, $sensitiveKeys, true));
        }
    }

    public function schoolName(): string
    {
        return (string) $this->get('identity', 'name_en', config('app.name', 'School ERP'));
    }

    public function schoolNameHi(): ?string
    {
        return $this->get('identity', 'name_hi');
    }

    public function logoUrl(): ?string
    {
        $path = $this->get('identity', 'logo_path');

        return $path ? asset($path) : null;
    }

    public function bumpCache(): void
    {
        $version = (int) Cache::get(self::CACHE_VERSION_KEY, 1);
        Cache::forever(self::CACHE_VERSION_KEY, $version + 1);
        Cache::forget("settings:all:v{$version}");
    }
}
