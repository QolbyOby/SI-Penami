<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Cache;

class SpkSetting extends Model
{
    protected $fillable = [
        'excellent_cutoff',
        'recommended_cutoff',
    ];

    protected function casts(): array
    {
        return [
            'excellent_cutoff' => 'float',
            'recommended_cutoff' => 'float',
        ];
    }

    public static function current(): self
    {
        $data = Cache::get('spk:settings:v1');

        if (! is_array($data)) {
            $record = self::query()->first() ?? self::create([
                'excellent_cutoff' => 0.800,
                'recommended_cutoff' => 0.650,
            ]);

            $data = [
                'id' => $record->id,
                'excellent_cutoff' => (float) $record->excellent_cutoff,
                'recommended_cutoff' => (float) $record->recommended_cutoff,
            ];

            Cache::put('spk:settings:v1', $data, 1800);
        }

        $setting = new self;
        $setting->forceFill($data);
        $setting->exists = true;

        return $setting;
    }

    public static function cacheVersion(): int
    {
        return (int) Cache::get('spk:data_version', 1);
    }

    public static function bumpCacheVersion(): void
    {
        Cache::forget('spk:settings:v1');
        Cache::forget('spk:settings');
        Cache::put('spk:data_version', self::cacheVersion() + 1, now()->addDays(30));
    }
}
