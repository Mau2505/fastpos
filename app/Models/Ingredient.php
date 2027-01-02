<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class Ingredient extends Model
{
    use SoftDeletes;
    protected $fillable = [
        'name',
        'unit',
        'current_stock',
        'min_stock',
        'unit_cost',
        'substitution_group',
        'allow_as_extra',
        'extra_price',
        'extra_quantity',
    ];

    protected $casts = [
        'current_stock' => 'decimal:2',
        'min_stock' => 'decimal:2',
        'unit_cost' => 'decimal:2',
        'allow_as_extra' => 'boolean',
        'extra_price' => 'decimal:2',
        'extra_quantity' => 'decimal:2',
    ];

    protected $appends = ['stock_status'];

    protected function stockStatus(): Attribute
    {
        return Attribute::get(function (): string {
            $current = (float) $this->current_stock;
            $min = (float) $this->min_stock;

            if ($current <= $min) {
                return 'critical';
            }

            if ($current <= $min * 1.3) {
                return 'warning';
            }

            return 'ok';
        });
    }

    public function canSwapWith(self $replacement): bool
    {
        return filled($this->substitution_group)
            && $this->substitution_group === $replacement->substitution_group
            && $this->id !== $replacement->id;
    }

    public function recipes(): HasMany
    {
        return $this->hasMany(ProductRecipe::class);
    }

    public function inventoryMovements(): HasMany
    {
        return $this->hasMany(InventoryMovement::class);
    }

    public function extraCategories(): BelongsToMany
    {
        return $this->belongsToMany(Category::class, 'category_ingredient_extra', 'ingredient_id', 'category_id')
            ->withTimestamps()
            ->orderBy('categories.sort_order')
            ->orderBy('categories.name');
    }
}
