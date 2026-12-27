<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class Product extends Model
{
    use SoftDeletes;
    protected $fillable = [
        'category_id',
        'name',
        'description',
        'price',
        'is_active',
        'requires_kitchen',
    ];

    protected $casts = [
        'price' => 'decimal:2',
        'is_active' => 'boolean',
        'requires_kitchen' => 'boolean',
    ];

    public function category(): BelongsTo
    {
        return $this->belongsTo(Category::class)->withTrashed();
    }

    public function recipes(): HasMany
    {
        return $this->hasMany(ProductRecipe::class);
    }

    public function orderItems(): HasMany
    {
        return $this->hasMany(OrderItem::class);
    }

    public function recipeCost(): float
    {
        $recipes = $this->relationLoaded('recipes')
            ? $this->recipes
            : $this->recipes()->with('ingredient')->get();

        return round($recipes->sum(function (ProductRecipe $recipe): float {
            return (float) $recipe->quantity * (float) ($recipe->ingredient?->unit_cost ?? 0);
        }), 2);
    }

    public function hasModifiableRecipe(): bool
    {
        $recipes = $this->relationLoaded('recipes') ? $this->recipes : $this->recipes()->with('ingredient')->get();

        return $recipes->contains(function (ProductRecipe $recipe): bool {
            return $recipe->is_removable || filled($recipe->ingredient?->substitution_group);
        });
    }
}
