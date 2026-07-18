<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ImpactStat extends Model
{
    protected $fillable = [
        'year', 'month', 'families_count', 'total_earnings', 'orders_completed', 'products_sold',
    ];

    protected function casts(): array
    {
        return ['total_earnings' => 'decimal:2'];
    }

    public static function totals(): array
    {
        return [
            'families' => static::sum('families_count'),
            'earnings' => static::sum('total_earnings'),
            'orders'   => static::sum('orders_completed'),
        ];
    }
}
