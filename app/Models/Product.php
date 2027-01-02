<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Collection;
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

    /**
     * Devuelve únicamente los ingredientes activos marcados como extra vinculados a la categoría de este producto.
     *
     * @return Collection<int, Ingredient>
     */
    public function availableModifiers(): Collection
    {
        if (! $this->category_id) {
            return new Collection();
        }

        if ($this->relationLoaded('category') && $this->category && $this->category->relationLoaded('extraIngredients')) {
            return $this->category->extraIngredients
                ->where('allow_as_extra', true)
                ->values();
        }

        return Ingredient::query()
            ->where('allow_as_extra', true)
            ->whereHas('extraCategories', fn ($q) => $q->where('categories.id', $this->category_id))
            ->orderBy('name')
            ->get();
    }

    public function hasModifiers(): bool
    {
        return $this->availableModifiers()->isNotEmpty();
    }

    /**
     * Determina si el botón de personalización (engranaje) debe mostrarse en el POS
     * para un producto cuya receta base no abre automáticamente el modal.
     */
    public function canShowCustomizeGear(): bool
    {
        if ($this->hasModifiableRecipe()) {
            return false;
        }

        return $this->hasModifiers() || (bool) $this->requires_kitchen;
    }
}
