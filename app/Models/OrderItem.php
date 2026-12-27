<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class OrderItem extends Model
{
    protected $fillable = [
        'order_id',
        'product_id',
        'quantity',
        'unit_price',
        'modifiers_price',
        'line_total',
        'notes',
        'sent_to_kitchen',
        'status',
        'kitchen_status',
        'sent_to_kitchen_at',
        'kitchen_ready_at',
        'inventory_deducted',
        'unit_cost_snapshot',
        'cancellation_reason',
    ];

    protected $casts = [
        'quantity' => 'integer',
        'unit_price' => 'decimal:2',
        'modifiers_price' => 'decimal:2',
        'line_total' => 'decimal:2',
        'sent_to_kitchen' => 'boolean',
        'sent_to_kitchen_at' => 'datetime',
        'kitchen_ready_at' => 'datetime',
        'inventory_deducted' => 'boolean',
        'unit_cost_snapshot' => 'decimal:2',
    ];

    public function order(): BelongsTo
    {
        return $this->belongsTo(Order::class);
    }

    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class)->withTrashed();
    }

    public function modifiers(): HasMany
    {
        return $this->hasMany(OrderItemModifier::class);
    }

    public function inventoryMovements(): HasMany
    {
        return $this->hasMany(InventoryMovement::class);
    }
}
