<?php

namespace App\Models;

use App\Traits\FormatsCurrency;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Product extends Model
{
    use HasFactory;
    use FormatsCurrency;

    protected $fillable = [
        'category_id',
        'sku',
        'name',
        'description',
        'cost_price',
        'price',
        'stock',
        'is_active',
    ];

    protected function casts(): array
    {
        return [
            'cost_price' => 'decimal:2',
            'price' => 'decimal:2',
            'stock' => 'integer',
            'is_active' => 'boolean',
        ];
    }

    public function category(): BelongsTo
    {
        return $this->belongsTo(Category::class);
    }

    public function saleItems(): HasMany
    {
        return $this->hasMany(SaleItem::class);
    }

    public function stockMovements(): HasMany
    {
        return $this->hasMany(StockMovement::class);
    }

    public function isLowStock(?int $threshold = null): bool
    {
        $limit = $threshold ?? (int) config('pos.low_stock_threshold', 5);

        return $this->stock <= $limit;
    }

    public function estimatedMargin(): float
    {
        return max(0.0, round((float) $this->price - (float) $this->cost_price, 2));
    }
}
