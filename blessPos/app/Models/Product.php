<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Product extends Model
{
    protected $fillable = [
        'tenant_id', 'category_id', 'name', 'sku', 'barcode',
        'cost_price', 'selling_price', 'stock', 'minimum_stock', 'is_active',
        'image_path',
    ];

    protected function casts(): array
    {
        return [
            'cost_price' => 'decimal:2',
            'selling_price' => 'decimal:2',
            'is_active' => 'boolean',
            'stock' => 'integer',
            'minimum_stock' => 'integer',
        ];
    }

    /**
     * Scope to products that are currently available in the catalog.
     */
    public function scopeActive(Builder $query): Builder
    {
        return $query->where('is_active', true);
    }

    /**
     * Products with a positive reorder threshold whose stock is at or below it.
     * Zero-stock products are exposed separately as out of stock.
     */
    public function scopeLowStock(Builder $query): Builder
    {
        return $query
            ->where('minimum_stock', '>', 0)
            ->where('stock', '>', 0)
            ->whereColumn('stock', '<=', 'minimum_stock');
    }

    public function scopeOutOfStock(Builder $query): Builder
    {
        return $query->where('stock', '<=', 0);
    }

    public function tenant(): BelongsTo
    {
        return $this->belongsTo(Tenant::class);
    }

    public function category(): BelongsTo
    {
        return $this->belongsTo(Category::class);
    }
}
