<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Storage;

class BusinessSetting extends Model
{
    protected $fillable = [
        'business_name',
        'logo_path',
        'currency_symbol',
        'currency_code',
        'total_tables',
    ];

    protected $casts = [
        'total_tables' => 'integer',
    ];

    public static function current(): self
    {
        return static::first() ?? new static([
            'business_name' => 'Mi Local POS',
            'currency_symbol' => '$',
            'currency_code' => 'COP',
            'total_tables' => 12,
        ]);
    }

    public function logoUrl(): ?string
    {
        if (! $this->logo_path) {
            return null;
        }

        return Storage::disk('public')->url($this->logo_path);
    }

    public function formatMoney(float|int|string $amount): string
    {
        $value = (float) $amount;

        return $this->currency_symbol . number_format($value, 0, ',', '.');
    }
}
