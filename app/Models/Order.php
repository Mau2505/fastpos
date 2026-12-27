<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Order extends Model
{
    public const LOCK_TTL_MINUTES = 3;

    protected $fillable = [
        'table_name',
        'status',
        'subtotal',
        'total',
        'payment_method',
        'reference',
        'payment_details',
        'inventory_deducted',
        'user_id',
        'cash_shift_id',
        'locked_by_user_id',
        'locked_at',
        'paid_at',
        'table_released_at',
    ];

    protected $casts = [
        'subtotal' => 'decimal:2',
        'total' => 'decimal:2',
        'payment_details' => 'array',
        'inventory_deducted' => 'boolean',
        'locked_at' => 'datetime',
        'paid_at' => 'datetime',
        'table_released_at' => 'datetime',
    ];

    public function items(): HasMany
    {
        return $this->hasMany(OrderItem::class);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function cashShift(): BelongsTo
    {
        return $this->belongsTo(CashShift::class);
    }

    public function lockedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'locked_by_user_id');
    }

    public function inventoryMovements(): HasMany
    {
        return $this->hasMany(InventoryMovement::class);
    }

    public function isTakeaway(): bool
    {
        return str_starts_with((string) $this->table_name, 'Para Llevar');
    }

    public function isSplitSubAccount(): bool
    {
        return str_contains((string) $this->table_name, '(Cuenta ');
    }

    public function baseTableName(): string
    {
        return trim((string) preg_replace('/\s*\(Cuenta\s+\d+\)\s*$/i', '', (string) $this->table_name));
    }

    /**
     * Indica si la orden está bloqueada activamente por otro usuario (TTL de 3 minutos).
     */
    public function isLockedFor(?int $userId): bool
    {
        if (! $this->locked_by_user_id || ! $this->locked_at) {
            return false;
        }

        // Si el bloqueo ya expiró (3 minutos o más), se considera libre
        if ($this->locked_at->lte(now()->subMinutes(self::LOCK_TTL_MINUTES))) {
            return false;
        }

        if ($userId !== null && (int) $this->locked_by_user_id === $userId) {
            return false;
        }

        return true;
    }

    /**
     * Intenta adquirir o renovar el bloqueo de la mesa para el usuario indicado.
     */
    public function acquireLock(int $userId): bool
    {
        $this->refresh();

        if ($this->isLockedFor($userId)) {
            return false;
        }

        $this->forceFill([
            'locked_by_user_id' => $userId,
            'locked_at' => now(),
        ])->save();

        return true;
    }

    /**
     * Libera el bloqueo de la orden. Si se pasa $userId, solo libera si le pertenece.
     */
    public function releaseLock(?int $userId = null): void
    {
        $this->refresh();

        if ($userId !== null && $this->locked_by_user_id !== null && (int) $this->locked_by_user_id !== $userId) {
            return;
        }

        $this->forceFill([
            'locked_by_user_id' => null,
            'locked_at' => null,
        ])->save();
    }

    /**
     * Recalcula subtotal y total excluyendo ítems cancelados (devueltos o merma).
     */
    public function recalculateTotals(): void
    {
        $subtotal = (float) $this->items()
            ->whereNotIn('status', ['cancelled_restocked', 'cancelled_wasted'])
            ->sum('line_total');

        $this->forceFill([
            'subtotal' => $subtotal,
            'total' => $subtotal,
        ])->save();
    }
}
