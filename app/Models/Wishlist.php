<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Wishlist extends Model
{
    use HasFactory;

    protected $fillable = ['user_id', 'product_id'];

    // علاقة المفضلة بالمنتج
    public function product()
    {
        return $this->belongsTo(Product::class);
    }

    // علاقة المفضلة بالمستخدم
    public function user()
    {
        return $this->belongsTo(User::class);
    }
}