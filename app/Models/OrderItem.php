<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class OrderItem extends Model
{
    use HasFactory;

    protected $fillable = [
        'order_id',
        'product_id',
        'quantity',
        'price',
    ];

    // withTrashed: لكي يبقى اسم وصورة المنتج ظاهرين في الطلبات القديمة حتى لو حُذف المنتج
    public function product()
    {
        return $this->belongsTo(Product::class)->withTrashed();
    }
}
