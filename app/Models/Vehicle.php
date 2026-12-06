<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Vehicle extends Model
{
    public const NUMBER_PATTERN = '/^[A-Z]{2}-[0-9]{2}-[A-Z]{1,2}-[0-9]{4}$/';

    protected $fillable = ['range_id', 'vehicle_model_name', 'vehicle_no', 'holding_officer', 'is_active'];

    public function range(): BelongsTo
    {
        return $this->belongsTo(User::class, 'range_id');
    }
}
