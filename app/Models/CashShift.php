<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class CashShift extends Model
{
    protected $fillable = [
        'opened_by_user_id',
        'closed_by_user_id',
        'status',
        'opening_amount',
        'sales_cash',
        'sales_nequi',
        'sales_daviplata',
        'sales_card',
        'total_inflows',
        'total_outflows',
        'expected_cash',
        'declared_cash',
        'difference',
        'opening_notes',
        'closing_notes',
        'opened_at',
        'closed_at',
    ];

    protected $casts = [
        'opening_amount' => 'decimal:2',
        'sales_cash' => 'decimal:2',
        'sales_nequi' => 'decimal:2',
        'sales_daviplata' => 'decimal:2',
        'sales_card' => 'decimal:2',
        'total_inflows' => 'decimal:2',
        'total_outflows' => 'decimal:2',
        'expected_cash' => 'decimal:2',
        'declared_cash' => 'decimal:2',
        'difference' => 'decimal:2',
        'opened_at' => 'datetime',
        'closed_at' => 'datetime',
    ];

    public function openedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'opened_by_user_id');
    }

    public function closedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'closed_by_user_id');
    }

    public function movements(): HasMany
    {
        return $this->hasMany(CashMovement::class);
    }

    public function orders(): HasMany
    {
        return $this->hasMany(Order::class);
    }

    public function totalSales(): float
    {
        return round(
            (float) $this->sales_cash
            + (float) $this->sales_nequi
            + (float) $this->sales_daviplata
            + (float) $this->sales_card,
            2
        );
    }
}
