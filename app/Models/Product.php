<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class Product extends Model
{
    use HasFactory, SoftDeletes;

    protected $fillable = [
        'name', 'slug', 'description', 'price', 'sale_price',
        'stock', 'category_id', 'images', 'attributes', 'rating', 'is_featured'
    ];

    // تحويل الحقول تلقائياً
    protected $casts = [
        'images'      => 'array',
        'attributes'  => 'array',
        'is_featured' => 'boolean',
    ];

    public function category()
    {
        return $this->belongsTo(Category::class);
    }

    public function wishlists()
    {
        return $this->hasMany(Wishlist::class);
    }

    public function orderItems()
    {
        return $this->hasMany(OrderItem::class);
    }

    // رابط أول صورة للمنتج (أو null إذا لا توجد صور)
    public function getImageUrlAttribute(): ?string
    {
        $first = is_array($this->images) ? ($this->images[0] ?? null) : null;

        return $first ? asset('storage/' . $first) : null;
    }

    // هل يوجد خصم حقيقي؟ (سعر الخصم موجود وأقل من السعر الأساسي)
    public function getOnSaleAttribute(): bool
    {
        return $this->sale_price !== null
            && $this->price > 0
            && (float) $this->sale_price < (float) $this->price;
    }

    public function getDiscountPercentAttribute(): int
    {
        return $this->on_sale
            ? (int) round((($this->price - $this->sale_price) / $this->price) * 100)
            : 0;
    }

    // السعر الفعلي (سعر الخصم إن وجد)
    public function getFinalPriceAttribute()
    {
        return $this->on_sale ? $this->sale_price : $this->price;
    }
}
