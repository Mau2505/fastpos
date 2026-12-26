<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class OrderItemModifier extends Model
{
    protected $fillable = [
        'order_item_id',
        'type',
        'original_ingredient_id',
        'replacement_ingredient_id',
        'quantity',
        'extra_price',
    ];

    protected $casts = [
        'quantity' => 'decimal:2',
        'extra_price' => 'decimal:2',
    ];

    public function orderItem(): BelongsTo
    {
        return $this->belongsTo(OrderItem::class);
    }

    public function originalIngredient(): BelongsTo
    {
        return $this->belongsTo(Ingredient::class, 'original_ingredient_id')->withTrashed();
    }

    public function replacementIngredient(): BelongsTo
    {
        return $this->belongsTo(Ingredient::class, 'replacement_ingredient_id')->withTrashed();
    }
}
