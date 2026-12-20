<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class ProductVariant extends Model
{
    use HasFactory;

    protected $fillable = [
        'product_id',
        'size',
        'color',
        'stock',
    ];

    protected $casts = [
        'stock' => 'integer',
    ];

    public function product()
    {
        return $this->belongsTo(Product::class);
    }

    /**
     * وصف عربي للمتغير يظهر في السلة والطلبات، مثل: المقاس: M — اللون: أحمر
     */
    public function getLabelAttribute(): string
    {
        $parts = [];

        if ($this->size !== null && $this->size !== '') {
            $parts[] = 'المقاس: ' . $this->size;
        }

        if ($this->color !== null && $this->color !== '') {
            $parts[] = 'اللون: ' . $this->color;
        }

        return $parts ? implode(' — ', $parts) : 'قياسي';
    }
}
