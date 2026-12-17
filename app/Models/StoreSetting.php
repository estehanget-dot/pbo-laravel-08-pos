<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class StoreSetting extends Model
{
    protected $fillable = [
        'key',
        'value',
    ];

    public static function getMap(): array
    {
        return self::query()->pluck('value', 'key')->all();
    }

    public static function setMany(array $pairs): void
    {
        foreach ($pairs as $key => $value) {
            self::updateOrCreate(
                ['key' => (string) $key],
                ['value' => $value !== null ? (string) $value : '']
            );
        }
    }
}
