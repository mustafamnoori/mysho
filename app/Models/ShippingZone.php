<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ShippingZone extends Model
{
    protected $fillable = ['city', 'cost', 'is_active'];

    protected $casts = [
        'cost'      => 'float',
        'is_active' => 'boolean',
    ];
}
