<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class HarvestCalendar extends Model
{
    protected $table = 'harvest_calendar';

    protected $fillable = ['product_id', 'month', 'availability', 'note'];

    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class);
    }
}
