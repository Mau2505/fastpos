<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class Category extends Model
{
    use SoftDeletes;
    protected $fillable = [
        'name',
        'sort_order',
        'is_active',
    ];

    protected $casts = [
        'sort_order' => 'integer',
        'is_active' => 'boolean',
    ];

    public function products(): HasMany
    {
        return $this->hasMany(Product::class);
    }

    public function extraIngredients(): BelongsToMany
    {
        return $this->belongsToMany(Ingredient::class, 'category_ingredient_extra', 'category_id', 'ingredient_id')
            ->withTimestamps()
            ->where('ingredients.allow_as_extra', true)
            ->orderBy('ingredients.name');
    }
}
