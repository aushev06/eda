<?php

namespace App\Models;

use Database\Factories\LunchComboFactory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;

class LunchCombo extends Model
{
    /** @use HasFactory<LunchComboFactory> */
    use HasFactory;

    protected $fillable = [
        'weekday',
        'name',
        'price',
        'is_active',
        'sort_order',
    ];

    protected function casts(): array
    {
        return [
            'weekday' => 'integer',
            'price' => 'decimal:2',
            'is_active' => 'boolean',
            'sort_order' => 'integer',
        ];
    }

    public function products(): BelongsToMany
    {
        return $this->belongsToMany(Product::class);
    }

    public function scopeActive(Builder $query): Builder
    {
        return $query->where('is_active', true);
    }

    public function scopeOrdered(Builder $query): Builder
    {
        return $query->orderBy('weekday')->orderBy('sort_order')->orderBy('id');
    }

    /**
     * Whether every dish of the combo can be cooked right now.
     */
    public function isInStock(): bool
    {
        return $this->products->isNotEmpty()
            && $this->products->every(fn (Product $product) => $product->is_active && ! $product->in_stop_list);
    }
}
