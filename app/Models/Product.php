<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Facades\Cache;

class Product extends Model
{
    use HasFactory, SoftDeletes;

    protected static function booted(): void
    {
        static::saved(fn () => Cache::forget('sitemap.xml'));
        static::deleted(fn () => Cache::forget('sitemap.xml'));
    }

    protected $fillable = [
        'name', 'slug', 'description', 'price', 'sale_price',
        'flash_sale_price', 'flash_sale_ends_at',
        'stock', 'category_id', 'images', 'attributes', 'rating', 'is_featured',
        'low_stock_notified_at',
        'meta_title', 'meta_description', 'meta_keywords',
    ];

    // تحويل الحقول تلقائياً
    protected $casts = [
        'images'      => 'array',
        'attributes'  => 'array',
        'is_featured' => 'boolean',
        'low_stock_notified_at' => 'datetime',
        'flash_sale_ends_at'    => 'datetime',
    ];

    public function category()
    {
        return $this->belongsTo(Category::class);
    }

    public function variants()
    {
        return $this->hasMany(ProductVariant::class);
    }

    public function reviews()
    {
        return $this->hasMany(Review::class);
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

    // هل يوجد خصم دائم حقيقي؟ (سعر الخصم موجود وأقل من السعر الأساسي)
    public function getHasRegularDiscountAttribute(): bool
    {
        return $this->sale_price !== null
            && $this->price > 0
            && (float) $this->sale_price < (float) $this->price;
    }

    // السعر قبل العرض المحدود (سعر الخصم الدائم إن وجد وإلا السعر الأساسي)
    public function getRegularPriceAttribute()
    {
        return $this->has_regular_discount ? $this->sale_price : $this->price;
    }

    // هل العرض المحدود نشط الآن؟ (له سعر وتاريخ انتهاء مستقبلي وأقل من السعر الحالي)
    public function getFlashSaleActiveAttribute(): bool
    {
        return $this->flash_sale_price !== null
            && $this->flash_sale_ends_at !== null
            && $this->flash_sale_ends_at->isFuture()
            && (float) $this->price > 0
            && (float) $this->flash_sale_price < (float) $this->regular_price;
    }

    // هل يوجد خصم حقيقي معروض الآن؟ (عرض محدود نشط أو خصم دائم)
    public function getOnSaleAttribute(): bool
    {
        return $this->flash_sale_active || $this->has_regular_discount;
    }

    public function getDiscountPercentAttribute(): int
    {
        if (! $this->on_sale || (float) $this->price <= 0) {
            return 0;
        }

        return (int) round((((float) $this->price - (float) $this->final_price) / (float) $this->price) * 100);
    }

    // السعر الفعلي (سعر العرض المحدود إن كان نشطاً، وإلا سعر الخصم الدائم، وإلا السعر الأساسي)
    public function getFinalPriceAttribute()
    {
        return $this->flash_sale_active ? $this->flash_sale_price : $this->regular_price;
    }

    // نهاية العرض المحدود بصيغة ISO بتوقيت UTC للعدّاد التنازلي في الواجهة
    public function flashSaleEndsAtIso(): ?string
    {
        return $this->flash_sale_ends_at
            ? $this->flash_sale_ends_at->copy()->utc()->format('Y-m-d\TH:i:s\Z')
            : null;
    }

    // المنتجات التي عليها عرض محدود نشط الآن
    public function scopeWithActiveFlashSale($query)
    {
        return $query
            ->whereNotNull('flash_sale_price')
            ->whereNotNull('flash_sale_ends_at')
            ->where('flash_sale_ends_at', '>', now())
            ->whereRaw('flash_sale_price + 0 < price + 0')
            ->where(function ($q) {
                $q->whereNull('sale_price')
                    ->orWhereRaw('sale_price + 0 >= price + 0')
                    ->orWhereRaw('flash_sale_price + 0 < sale_price + 0');
            });
    }

    /**
     * المخزون المتاح: مجموع مخزون المتغيرات إن وُجدت، وإلا مخزون المنتج نفسه.
     */
    public function getAvailableStockAttribute(): int
    {
        if ($this->relationLoaded('variants')) {
            return $this->variants->isNotEmpty()
                ? (int) $this->variants->sum('stock')
                : (int) $this->stock;
        }

        if ($this->variants()->exists()) {
            return (int) $this->variants()->sum('stock');
        }

        return (int) $this->stock;
    }

    /**
     * متوسط التقييم من المراجعات (يُحسب مسبقاً عبر withAvg عند توفره).
     */
    public function getAverageRatingAttribute(): float
    {
        if (array_key_exists('reviews_avg_rating', $this->attributes)) {
            return round((float) ($this->attributes['reviews_avg_rating'] ?? 0), 1);
        }

        if ($this->relationLoaded('reviews')) {
            return round((float) ($this->reviews->avg('rating') ?? 0), 1);
        }

        return round((float) ($this->reviews()->avg('rating') ?? 0), 1);
    }

    /**
     * عدد المراجعات (يُحسب مسبقاً عبر withCount('reviews as reviews_count')).
     */
    public function getRatingCountAttribute(): int
    {
        if (array_key_exists('reviews_count', $this->attributes)) {
            return (int) $this->attributes['reviews_count'];
        }

        if ($this->relationLoaded('reviews')) {
            return $this->reviews->count();
        }

        return (int) $this->reviews()->count();
    }
}
