<?php

namespace App\Models;

use App\Traits\FormatsCurrency;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Promo extends Model
{
    use HasFactory;
    use FormatsCurrency;

    protected $fillable = [
        'code',
        'name',
        'discount_percent',
        'max_discount',
        'min_purchase',
        'is_active',
        'starts_at',
        'ends_at',
    ];

    protected function casts(): array
    {
        return [
            'discount_percent' => 'decimal:2',
            'max_discount' => 'decimal:2',
            'min_purchase' => 'decimal:2',
            'is_active' => 'boolean',
            'starts_at' => 'date',
            'ends_at' => 'date',
        ];
    }

    public function sales(): HasMany
    {
        return $this->hasMany(Sale::class);
    }

    public function scopeActive(Builder $query): Builder
    {
        $today = now()->toDateString();

        return $query->where('is_active', true)
            ->where(fn(Builder $q) => $q->whereNull('starts_at')->orWhere('starts_at', '<=', $today))
            ->where(fn(Builder $q) => $q->whereNull('ends_at')->orWhere('ends_at', '>=', $today));
    }

    public function isValidForSubtotal(float $subtotal): bool
    {
        if (!$this->is_active) {
            return false;
        }

        $today = now()->startOfDay();
        if ($this->starts_at && $today->lt($this->starts_at->startOfDay())) {
            return false;
        }
        if ($this->ends_at && $today->gt($this->ends_at->startOfDay())) {
            return false;
        }

        return $subtotal >= (float) $this->min_purchase;
    }

    public function getStatusLabelAttribute(): string
    {
        if (!$this->is_active) {
            return 'Nonaktif';
        }

        $today = now()->startOfDay();
        if ($this->starts_at && $today->lt($this->starts_at->startOfDay())) {
            return 'Terjadwal';
        }

        if ($this->ends_at && $today->gt($this->ends_at->startOfDay())) {
            return 'Kedaluwarsa';
        }

        return 'Aktif';
    }
}
