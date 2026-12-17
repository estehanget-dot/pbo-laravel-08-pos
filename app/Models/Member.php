<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Member extends Model
{
    use HasFactory;
    protected $fillable = ['name', 'phone', 'email', 'points'];

    protected function casts(): array
    {
        return [
            'points' => 'integer',
        ];
    }

    public function sales(): HasMany
    {
        return $this->hasMany(Sale::class);
    }

    public function getTierAttribute(): string
    {
        return match (true) {
            $this->points >= 1000 => 'Platinum',
            $this->points >= 500 => 'Gold',
            $this->points >= 100 => 'Silver',
            default => 'Regular',
        };
    }

    public function nextTierProgress(): array
    {
        return match (true) {
            $this->points >= 1000 => ['next_tier' => null, 'points_needed' => 0],
            $this->points >= 500 => ['next_tier' => 'Platinum', 'points_needed' => 1000 - $this->points],
            $this->points >= 100 => ['next_tier' => 'Gold', 'points_needed' => 500 - $this->points],
            default => ['next_tier' => 'Silver', 'points_needed' => 100 - $this->points],
        };
    }
}
