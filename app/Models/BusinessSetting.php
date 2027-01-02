<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Storage;

class BusinessSetting extends Model
{
    public const CACHE_KEY = 'business_settings.current';

    protected $fillable = [
        'business_name',
        'logo_path',
        'address',
        'phone',
        'tax_id',
        'ticket_footer',
        'ticket_width',
        'currency_symbol',
        'currency_code',
        'total_tables',
    ];

    protected $casts = [
        'total_tables' => 'integer',
    ];

    protected static function booted(): void
    {
        static::saved(fn () => static::clearCache());
        static::deleted(fn () => static::clearCache());
    }

    public static function clearCache(): void
    {
        Cache::forget(self::CACHE_KEY);
    }

    public static function current(): self
    {
        $cached = Cache::get(self::CACHE_KEY);
        if ($cached instanceof self) {
            return $cached;
        }

        $record = static::query()->first();
        if ($record) {
            Cache::forever(self::CACHE_KEY, $record);

            return $record;
        }

        return new static([
            'business_name' => 'La Estiba Fast Food',
            'currency_symbol' => '$',
            'currency_code' => 'COP',
            'total_tables' => 10,
            'ticket_footer' => '¡Gracias por su compra!',
            'ticket_width' => '80mm',
        ]);
    }

    public function hasCustomLogo(): bool
    {
        return ! empty($this->logo_path) && Storage::disk('public')->exists($this->logo_path);
    }

    public function logoUrl(): string
    {
        if ($this->hasCustomLogo()) {
            return Storage::disk('public')->url($this->logo_path);
        }

        return asset('images/logo-estiba.png');
    }

    public function formatMoney(float|int|string $amount): string
    {
        $value = (float) $amount;

        return $this->currency_symbol . number_format($value, 0, ',', '.');
    }
}
